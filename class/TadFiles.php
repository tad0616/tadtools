<?php

namespace XoopsModules\Tadtools;

use Xmf\Request;
use XoopsModules\Tadtools\TadFiles\Access;
use XoopsModules\Tadtools\TadFiles\Area;
use XoopsModules\Tadtools\TadFiles\Config;
use XoopsModules\Tadtools\TadFiles\DeleteResult;
use XoopsModules\Tadtools\TadFiles\Downloader;
use XoopsModules\Tadtools\TadFiles\FileRecord;
use XoopsModules\Tadtools\TadFiles\FormHandler;
use XoopsModules\Tadtools\TadFiles\Item;
use XoopsModules\Tadtools\TadFiles\ItemGroup;
use XoopsModules\Tadtools\TadFiles\Repository;
use XoopsModules\Tadtools\TadFiles\Storage;
use XoopsModules\Tadtools\TadFiles\TadFilesException;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 模組附件管理，用來取代 TadUpFiles。
 *
 * 沿用 {模組}_files_center 資料表與 uploads/{模組} 目錄，兩個類別可以讀寫同一批檔案。
 * 用法與舊方法對照見 docs/TadFiles.md。
 *
 *     $attach = TadFiles::module('tadnews')->item('nsn', $nsn);
 *     $xoopsTpl->assign('upform', $attach->form('upfile'));
 *     $attach->saveFormOrRedirect('upfile');
 *     $xoopsTpl->assign('files', $attach->render(mode: 'filename'));
 */
final class TadFiles
{
    public readonly Repository $repository;
    public readonly Storage $storage;

    public function __construct(public readonly Config $config)
    {
        xoops_loadLanguage('main', 'tadtools');
        $this->repository = new Repository($config);
        $this->storage    = new Storage($config);
    }

    /**
     * 指定模組與附件設定。各參數的說明見 Config。
     */
    public static function module(
        string $dirname,
        string $subdir = '',
        ?string $fileDir = '/file',
        ?string $imageDir = '/image',
        ?string $thumbDir = '/image/.thumbs',
        ?string $tablePrefix = null,
        bool $hashed = false,
        bool $guests = false,
        bool $groupPermission = false,
        string $tag = '',
        string $downloadPage = '',
        bool $forceDownload = false,
        ?\mysqli $connection = null,
        string $connectionPrefix = 'xx',
    ): self {
        return new self(new Config(
            $dirname,
            $subdir,
            (string) $fileDir,
            (string) $imageDir,
            (string) $thumbDir,
            $tablePrefix,
            $hashed,
            $guests,
            $groupPermission,
            $tag,
            $downloadPage,
            $forceDownload,
            $connection,
            $connectionPrefix,
        ));
    }

    /**
     * 變更部分設定，例如 $files->with(subdir: "/{$sn}")。原物件不變。
     */
    public function with(mixed ...$changes): self
    {
        return new self($this->config->with($changes));
    }

    /**
     * 讀取 tadtools 的偏好設定，同一次請求只查一次。
     */
    public static function setting(string $name): mixed
    {
        static $settings = null;
        $settings ??= Utility::getXoopsModuleConfig('tadtools') ?: [];

        return $settings[$name] ?? null;
    }

    /**
     * 將表單上傳的檔案整理成清單，每個元素可直接交給 Item::store()。每個檔案要分別存成不同項目時使用。
     *
     * @return list<array{name: string, tmp_name: string, type: string, size: int, error: int}>
     */
    public static function uploadedFiles(string $field = 'upfile'): array
    {
        return FormHandler::uploadedFiles($field);
    }

    // ---------------------------------------------------------------- 取得附件

    /**
     * 一個項目（例如某篇公告）的附件。
     *
     * @param string          $name 欄位名稱（col_name）
     * @param string|int|null $sn   項目編號（col_sn），新增資料時可為空，此時只能顯示空白的上傳表單
     * @param int|null        $sort 只處理指定排序的檔案，null 或 0 為不指定
     */
    public function item(string $name, string|int|null $sn, ?int $sort = null): Item
    {
        return new Item($this, Utility::check_string($name), Utility::check_string((string) $sn), $sort ?: null);
    }

    /**
     * 一次取得多個項目的附件，列表頁使用可避免逐筆查詢。
     *
     * @param array<string|int> $sns
     */
    public function items(string $name, array $sns): ItemGroup
    {
        $sns = array_map(static fn (string|int $sn): string => Utility::check_string((string) $sn), $sns);

        return new ItemGroup($this, Utility::check_string($name), array_values(array_unique(array_filter($sns, static fn (string $sn): bool => $sn !== ''))));
    }

    public function find(int $id): ?FileRecord
    {
        $row = $this->repository->find($id);

        return $row === null ? null : FileRecord::fromRow($row, $this);
    }

    /**
     * 依指定順序取得多個檔案。
     *
     * @param array<int|string>|string $ids 陣列，或以逗號隔開的 files_sn
     * @return array<int, FileRecord>
     */
    public function findMany(array|string $ids): array
    {
        return $this->records($this->repository->findMany(is_array($ids) ? $ids : explode(',', $ids)));
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return array<int, FileRecord> 鍵為 files_sn
     */
    public function records(array $rows): array
    {
        $records = [];
        foreach ($rows as $row) {
            $records[(int) $row['files_sn']] = FileRecord::fromRow($row, $this);
        }

        return $records;
    }

    /** 附件目錄的實體路徑：file、image 或 thumb */
    public function dir(string|Area $area = 'file'): string
    {
        return $this->storage->path($area instanceof Area ? $area : Area::from($area));
    }

    /** 附件目錄的網址：file、image 或 thumb */
    public function url(string|Area $area = 'file'): string
    {
        return $this->storage->url($area instanceof Area ? $area : Area::from($area));
    }

    // ---------------------------------------------------------------- 修改

    /**
     * 依編號刪除檔案。只有模組管理員、上傳者可以刪除；$force 略過擁有者檢查，請先自行確認權限。
     *
     * @param int|array<int|string> $ids
     * @param string                $trash 刪除前備份到此資料表（不含站台前綴，結構須相同）
     */
    public function delete(int|array $ids, bool $force = false, string $trash = ''): DeleteResult
    {
        return $this->deleteRows($this->repository->findMany((array) $ids), $force, $trash);
    }

    /**
     * 更新資料表欄位，例如 update($files_sn, ['description' => $text])。不檢查權限，也不會搬動檔案。
     *
     * @param array<string, string|int> $values
     */
    public function update(int $id, array $values): void
    {
        $this->repository->update($id, $values);
    }

    /**
     * 變更實體檔名（含縮圖）與資料表檔名，下載時顯示的原始檔名不變。副檔名須與原檔相同。
     */
    public function rename(int $id, string $fileName): FileRecord
    {
        $file = $this->find($id);
        if ($file === null || !$file->exists()) {
            throw new TadFilesException(_TUF_FILE_DOES_NOT_EXIST, TadFilesException::NOT_FOUND);
        }
        $fileName = Storage::lowerExtension($fileName);
        if (!TadUpFilesMime::isAllowedUploadName($fileName) || Storage::extension($fileName) !== Storage::extension($file->path())) {
            throw new TadFilesException(_TADFILES_ERR_TYPE);
        }

        // 加密存放時實體檔以 hash_filename 命名，只需更新資料表
        $stored = Utility::get_basename($file->path());
        if ($stored !== $file->hashName && $stored !== $fileName) {
            $thumb = $file->thumbPath();
            foreach (array_unique(array_filter([$file->path(), $thumb], is_file(...))) as $path) {
                $target = dirname($path) . '/' . $fileName;
                // Windows 不分大小寫，只改大小寫時目的檔會被視為已存在
                if (file_exists($target) && strcasecmp($stored, $fileName) !== 0) {
                    throw new TadFilesException(sprintf(_TADFILES_ERR_EXISTS, $fileName));
                }
                rename($path, $target);
            }
        }
        $this->repository->update($id, ['file_name' => $fileName]);

        return $this->find($id);
    }

    /**
     * 目前使用者是否可以刪除此筆資料：模組管理員、上傳者，或允許訪客時沒有上傳者的檔案。
     *
     * @param array<string, mixed> $row
     */
    public function canDelete(array $row): bool
    {
        $owner = (int) ($row['uid'] ?? 0);
        if (!Access::isLoggedIn()) {
            return $this->config->guests && $owner === 0;
        }

        return ($owner > 0 && $owner === Access::uid())
            || ($this->config->guests && $owner === 0)
            || Access::isModuleAdmin($this->repository->moduleId());
    }

    /**
     * @internal 供 Item 使用
     * @param list<array<string, mixed>> $rows
     */
    public function deleteRows(array $rows, bool $force = false, string $trash = ''): DeleteResult
    {
        if (!Access::isLoggedIn() && !$this->config->guests) {
            return new DeleteResult([], array_map('intval', array_column($rows, 'files_sn')), _TUF_DEL_NEED_LOGIN);
        }
        if ($rows === []) {
            return new DeleteResult(message: _TUF_DEL_NOT_FOUND);
        }

        $removed = $denied = [];
        foreach ($rows as $row) {
            if (!$force && !$this->canDelete($row)) {
                $denied[] = $row;
                continue;
            }
            $id = (int) $row['files_sn'];
            $this->repository->remove($id, $trash);
            if ($this->config->groupPermission) {
                $this->repository->setGroups($id, []);
            }
            $removed[] = $row;
        }
        $this->purge($removed);

        $message = '';
        if ($denied !== []) {
            $uploader = FileRecord::fromRow($denied[0], $this)->uploaderName();
            $message  = (int) $denied[0]['uid'] > 0 ? sprintf(_TM_FILE_DEL_BY, $uploader, $uploader) : _TAD_PERMISSION_DENIED;
        }

        return new DeleteResult(
            array_map('intval', array_column($removed, 'files_sn')),
            array_map('intval', array_column($denied, 'files_sn')),
            $message
        );
    }

    /**
     * @internal 刪除資料列對應的實體檔；其他資料列仍在使用的檔案會保留
     * @param list<array<string, mixed>> $rows
     * @param list<string>               $keep 不可刪除的實體路徑
     */
    public function purge(array $rows, array $keep = []): void
    {
        if ($rows === []) {
            return;
        }
        // 比對實際位置而不是檔名：加密存放時檔名可能重複，不同子目錄也可能有同名檔案
        $others = $this->repository->withFileNames(array_map('strval', array_column($rows, 'file_name')));
        $inUse  = array_flip(array_map(mb_strtolower(...), [...array_map($this->storage->ownPath(...), $others), ...$keep]));
        foreach ($rows as $row) {
            $path = FileRecord::fromRow($row, $this)->path();
            $this->storage->remove($row, isset($inUse[mb_strtolower($path)]));
        }
    }

    // ---------------------------------------------------------------- 下載

    /**
     * 輸出檔案給瀏覽器並結束程式。失敗時丟出 TadFilesException。
     *
     * @param int         $id     files_sn
     * @param bool        $force  這次以附件下載；預設 PDF、影音與純文字檔可在瀏覽器內開啟。每次都要下載時改用 module() 的 forceDownload
     * @param array<int>  $groups 限制可下載的群組
     * @param array<int>  $uids   限制可下載的使用者（同時設定群組時，符合其中一項即可）
     * @param string      $prefix 下載檔名的前綴
     * @param string|null $fn     網址帶來的檔名，須與原始檔名相符，避免猜編號下載；沒有指定（null 或空字串）時讀取 fn 參數
     */
    public function download(int $id, bool $force = false, array $groups = [], array $uids = [], string $prefix = '', ?string $fn = null): never
    {
        $file = $this->find($id);
        if ($file === null) {
            throw new TadFilesException(_TUF_FILE_DOES_NOT_EXIST, TadFilesException::NOT_FOUND);
        }
        $this->assertDownloadable($file, $groups, $uids);

        $fn = trim((string) $fn) !== '' ? trim($fn) : trim(Request::getString('fn'));
        if (!in_array(trim($file->originalName), [$fn, trim(urldecode($fn)), trim(rawurldecode($fn))], true)) {
            throw new TadFilesException(_TADFILES_ERR_FILE_NAME);
        }
        if (!$file->exists()) {
            throw new TadFilesException(_TUF_FILE_DOES_NOT_EXIST, TadFilesException::NOT_FOUND);
        }

        if (Downloader::isFirstRequest()) {
            $this->repository->addDownload($id);
        }
        $inline = !$force && !$this->config->forceDownload && !$file->isImage() && !self::setting('pdf_force_dl') && !Request::getInt('dl');
        $name   = $file->originalName !== '' ? $file->originalName : ($file->description !== '' ? $file->description : $file->fileName);

        Downloader::send($file->path(), ($prefix === '' ? '' : "{$prefix}-") . $name, $this->mimeType($file), $inline);
    }

    /**
     * 同 download()，失敗時顯示訊息並返回上一頁。
     *
     * @param array<int> $groups
     * @param array<int> $uids
     */
    public function downloadOrRedirect(int $id, bool $force = false, array $groups = [], array $uids = [], string $prefix = '', ?string $fn = null): never
    {
        try {
            $this->download($id, $force, $groups, $uids, $prefix, $fn);
        } catch (TadFilesException $e) {
            redirect_header($e->getCode() === TadFilesException::DENIED ? XOOPS_URL : $_SERVER['SCRIPT_NAME'], 3, self::escape($e->getMessage()));
            exit;
        }
    }

    /**
     * 將檔案複製到指定目錄，回傳新檔案的路徑。預設使用原始檔名。
     */
    public function copyTo(int $id, string $dir, string $name = ''): string
    {
        $file = $this->find($id);
        if ($file === null || !$file->exists()) {
            throw new TadFilesException(_TUF_FILE_DOES_NOT_EXIST, TadFilesException::NOT_FOUND);
        }
        $name = $name !== '' ? $name : (string) preg_replace('/[\/|\\\\?"*:<>]/', '', $file->displayName());
        if (!Storage::isPlainName($name)) {
            throw new \InvalidArgumentException('TadFiles: invalid file name');
        }

        $dir = rtrim($dir, '/\\');
        if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
            throw new TadFilesException(_TADFILES_ERR_SAVE, TadFilesException::FAILED);
        }
        if (!copy($file->path(), "{$dir}/{$name}")) {
            throw new TadFilesException(_TADFILES_ERR_SAVE, TadFilesException::FAILED);
        }

        return "{$dir}/{$name}";
    }

    /**
     * @param array<int> $groups
     * @param array<int> $uids
     */
    private function assertDownloadable(FileRecord $file, array $groups, array $uids): void
    {
        if ($this->config->groupPermission) {
            $allowed = $this->repository->groupsOf($file->id);
            if ($allowed !== [] && !array_intersect(Access::groups(), $allowed)) {
                throw new TadFilesException(_TADFILES_ERR_DENIED, TadFilesException::DENIED);
            }
        }
        if ($groups === [] && $uids === []) {
            return;
        }
        $inGroup = $groups !== [] && array_intersect(Access::groups(), array_map('intval', $groups)) !== [];
        $isUser  = $uids !== [] && in_array(Access::uid(), array_map('intval', $uids), true);
        if (!$inGroup && !$isUser) {
            throw new TadFilesException(_TADFILES_ERR_DENIED, TadFilesException::DENIED);
        }
    }

    /**
     * 內容格式一律依副檔名判斷；舊資料的 file_type 是上傳者的瀏覽器提供的，不可信任。
     */
    private function mimeType(FileRecord $file): string
    {
        return TadUpFilesMime::ext2mime($file->extension())[0] ?? 'application/octet-stream';
    }

    public static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
