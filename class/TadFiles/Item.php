<?php

namespace XoopsModules\Tadtools\TadFiles;

use XoopsModules\Tadtools\TadFiles;
use XoopsModules\Tadtools\TadUpFilesMime;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 一個項目（例如某篇公告、某筆填報資料）的附件。由 TadFiles::item() 取得。
 */
final class Item
{
    public function __construct(
        public readonly TadFiles $files,
        public readonly string $name,
        public readonly string $sn,
        public readonly ?int $sort = null,
    ) {
    }

    // ---------------------------------------------------------------- 讀取

    /**
     * 依排序取得附件物件。
     *
     * @param int|null    $limit 最多幾筆
     * @param string|null $kind  只取 img（圖片）或 file（其他檔案）
     * @param array<int|string>|null $only 只取這些 files_sn，null 為不限；空陣列不會取得任何檔案
     * @return array<int, FileRecord> 鍵為 files_sn
     */
    public function files(?int $limit = null, ?string $kind = null, ?array $only = null): array
    {
        if ($this->name === '' || $this->sn === '') {
            return [];
        }
        if ($only === null) {
            return $this->files->records($this->files->repository->forItem($this->name, $this->sn, $this->sort, $limit, $kind));
        }
        $files = array_intersect_key($this->files(null, $kind), array_flip(array_map('intval', $only)));

        return $limit !== null && $limit > 0 ? array_slice($files, 0, $limit, true) : $files;
    }

    /**
     * 依排序取得附件資料陣列，可直接指定給樣板。欄位見 FileRecord::toArray()。
     *
     * @param array<int|string>|null $only 只取這些 files_sn，null 為不限；空陣列不會取得任何檔案
     * @return list<array<string, int|string|bool>>
     */
    public function list(?int $limit = null, ?string $kind = null, bool $descriptionAsName = false, ?array $only = null): array
    {
        return array_values(array_map(
            static fn (FileRecord $file): array => $file->toArray($descriptionAsName),
            $this->files($limit, $kind, $only)
        ));
    }

    /**
     * 第一個檔案，常用來取封面圖：$item->first()?->thumbUrl() ?? ''。
     *
     * @param string|null $kind      img、file，或 null 不限種類
     * @param bool        $mustExist 實體檔不存在時視為沒有檔案
     */
    public function first(?string $kind = 'img', bool $mustExist = true): ?FileRecord
    {
        $files = $this->files(1, $kind);
        $file  = $files === [] ? null : $files[array_key_first($files)];

        return $file !== null && $mustExist && !$file->exists() ? null : $file;
    }

    public function count(): int
    {
        return $this->name === '' || $this->sn === '' ? 0 : $this->files->repository->countItem($this->name, $this->sn, $this->sort);
    }

    // ---------------------------------------------------------------- 顯示

    /**
     * 上傳欄位，以及既有檔案的編輯清單。放在 multipart/form-data 的表單內。
     *
     * @param string   $field     欄位名稱，送出後交給 saveForm() 的同名參數
     * @param EditMode|string $edit 既有檔案的清單樣式：full（縮圖、檔名與說明）、list（檔名）、thumb（縮圖）、none（不顯示）
     * @param int      $maxFiles  一次最多選幾個檔案；0 為不限，1 為單選
     * @param string   $accept    選檔視窗的副檔名篩選，例如 ".pdf,.jpg"；伺服器端仍要在 saveForm() 設定 allow
     * @param bool     $required  沒有既有檔案時必須選檔（搭配 FormValidator）
     * @param float    $maxSize   單一檔案上限（MB），0 為不檢查
     * @param bool     $thumbs    清單是否顯示縮圖
     * @param bool     $names     清單是否顯示檔名
     * @param bool     $hint      是否顯示排序說明
     * @param bool     $reload    刪除後重新整理頁面
     * @param string   $id        欄位 id，預設同 $field
     */
    public function form(
        string $field = 'upfile',
        EditMode|string $edit = EditMode::Full,
        int $maxFiles = 0,
        string $accept = '',
        bool $required = false,
        float $maxSize = 0,
        bool $thumbs = true,
        bool $names = true,
        bool $hint = true,
        bool $reload = false,
        string $id = '',
    ): string {
        return (new FormRenderer($this))->form(
            $field,
            EditMode::parse($edit),
            $maxFiles,
            $accept,
            $required,
            $maxSize,
            $thumbs,
            $names,
            $hint,
            $reload,
            $id !== '' ? $id : $field
        );
    }

    /**
     * 只輸出既有檔案的編輯清單（可刪除、排序、旋轉），沒有檔案時為空字串。
     *
     * @param string     $field 說明欄位的名稱前綴，須與 saveForm() 相同
     * @param array<int|string>|null $only 只列出這些 files_sn，null 為不限；空陣列不會列出任何檔案
     * @param string     $nameBy 檔名欄顯示 original_filename（原始檔名）或 description（說明）
     */
    public function editList(
        EditMode|string $edit = EditMode::Full,
        string $field = 'upfile',
        bool $thumbs = true,
        bool $names = true,
        bool $hint = true,
        bool $reload = false,
        ?array $only = null,
        string $nameBy = 'original_filename',
    ): string {
        return (new FormRenderer($this))->editList($field, EditMode::parse($edit), $thumbs, $names, $hint, $reload, $only, $nameBy);
    }

    /**
     * 顯示附件給一般使用者觀看或下載，沒有檔案時為空字串。
     *
     * @param DisplayMode|string $mode thumb（縮圖）、filename（編號檔名清單）、small（小圖示）、url（檔名與網址）、text（純文字）
     * @param bool   $description       縮圖下方顯示說明
     * @param bool   $counter           顯示下載次數
     * @param int|null $limit           最多幾筆
     * @param bool   $descriptionAsName 以說明取代檔名
     * @param string $keyword           標示檔名中的關鍵字
     * @param bool   $onlyMatched       只列出檔名含關鍵字的檔案
     * @param bool   $lightbox          圖片、影音與 PDF 以燈箱開啟；檔名清單只有圖片使用燈箱
     * @param int    $slideshow         燈箱自動播放間隔（毫秒），0 為不自動播放
     * @param bool   $fullImage         縮圖模式直接顯示原圖
     * @param int    $width             縮圖寬度（px）
     * @param int    $height            縮圖高度（px）
     * @param string $fit               縮圖填滿方式：contain、cover 等 object-fit 值
     * @param bool   $numbered          以「圖1、圖2」取代說明
     * @param string $albumTitle        編號模式時，第一張圖附註的相簿名稱
     * @param string $itemTitle         編號模式時，每張圖名稱的前綴
     * @param string $describedBy       清單的 aria-describedby
     * @param string $target            連結開啟方式
     * @param string $class             清單外層的附加 class
     * @param string $itemStyle         每個項目的附加樣式
     * @param string $thumbStyle        縮圖框的附加樣式
     * @param string $fontSize          filename 模式的字級
     * @param bool   $showPath          滑鼠提示附上圖片網址
     * @param array<int|string>|null $only 只顯示這些 files_sn，null 為不限；空陣列不會顯示任何檔案
     */
    public function render(
        DisplayMode|string $mode = DisplayMode::Thumb,
        bool $description = false,
        bool $counter = false,
        ?int $limit = null,
        bool $descriptionAsName = false,
        string $keyword = '',
        bool $onlyMatched = false,
        bool $lightbox = true,
        int $slideshow = 0,
        bool $fullImage = false,
        int $width = 120,
        int $height = 120,
        string $fit = 'contain',
        bool $numbered = false,
        string $albumTitle = '',
        string $itemTitle = '',
        string $describedBy = '',
        string $target = '_self',
        string $class = '',
        string $itemStyle = '',
        string $thumbStyle = '',
        string $fontSize = '1em',
        bool $showPath = false,
        ?array $only = null,
    ): string {
        $options = get_defined_vars();
        unset($options['mode'], $options['limit'], $options['only']);

        return (new DisplayRenderer($this))->render(DisplayMode::parse($mode), $this->files($limit, only: $only), $options);
    }

    /**
     * 名稱與網址，給 App 或 API 使用。
     *
     * @return list<array{url: string, file_name: string, dl_url: string}>
     */
    public function links(?int $limit = null, bool $descriptionAsName = false): array
    {
        return array_values(array_map(static fn (FileRecord $file): array => [
            'url'       => $file->url(),
            'file_name' => $file->displayName($descriptionAsName),
            'dl_url'    => $file->downloadUrl(),
        ], $this->files($limit)));
    }

    // ---------------------------------------------------------------- 儲存

    /**
     * 處理 form() 送出的內容：更新說明與下載權限、刪除勾選的檔案、儲存上傳的檔案。
     *
     * 有檔案未通過檢查時，其他檔案仍會儲存，最後丟出 UploadException。
     * 表單 token 請由呼叫端驗證。各選項的說明見 StoreOptions。
     */
    public function saveForm(
        string $field = 'upfile',
        int $maxWidth = ImageTool::DEFAULT_WIDTH,
        int $thumbWidth = ImageTool::DEFAULT_THUMB_WIDTH,
        ?string $description = null,
        bool $keepName = false,
        string $fileName = '',
        ?int $replace = null,
        string $allow = TadUpFilesMime::DEFAULT_ALLOW_EXTS,
        string $deny = TadUpFilesMime::DEFAULT_DENY_EXTS,
    ): SaveResult {
        return (new FormHandler($this))->save($field, new StoreOptions($maxWidth, $thumbWidth, $description, $keepName, $fileName, $replace, $allow, $deny));
    }

    /**
     * 同 saveForm()，失敗時顯示訊息並返回上一頁。
     */
    public function saveFormOrRedirect(
        string $field = 'upfile',
        int $maxWidth = ImageTool::DEFAULT_WIDTH,
        int $thumbWidth = ImageTool::DEFAULT_THUMB_WIDTH,
        ?string $description = null,
        bool $keepName = false,
        string $fileName = '',
        ?int $replace = null,
        string $allow = TadUpFilesMime::DEFAULT_ALLOW_EXTS,
        string $deny = TadUpFilesMime::DEFAULT_DENY_EXTS,
    ): SaveResult {
        try {
            return $this->saveForm($field, $maxWidth, $thumbWidth, $description, $keepName, $fileName, $replace, $allow, $deny);
        } catch (TadFilesException $e) {
            redirect_header($_SERVER['HTTP_REFERER'] ?? $_SERVER['SCRIPT_NAME'], 5, TadFiles::escape($e->getMessage()));
            exit;
        }
    }

    /**
     * 儲存單一上傳檔案。
     *
     * @param array<string, mixed> $file $_FILES 的單一檔案，須含 name、tmp_name、type、size
     */
    public function store(
        array $file,
        int $maxWidth = ImageTool::DEFAULT_WIDTH,
        int $thumbWidth = ImageTool::DEFAULT_THUMB_WIDTH,
        ?string $description = null,
        bool $keepName = false,
        string $fileName = '',
        ?int $replace = null,
        string $allow = TadUpFilesMime::DEFAULT_ALLOW_EXTS,
        string $deny = TadUpFilesMime::DEFAULT_DENY_EXTS,
    ): FileRecord {
        return (new Uploader($this->files))->store($this, $file, new StoreOptions($maxWidth, $thumbWidth, $description, $keepName, $fileName, $replace, $allow, $deny));
    }

    /**
     * 匯入主機上的檔案。預設不縮小原圖，也不限制允許的副檔名（可執行檔一律禁止）。
     *
     * @param string            $path 來源檔案的實體路徑
     * @param string            $name 原始檔名，預設取自來源路徑；沒有副檔名時沿用來源的副檔名
     * @param ImportMode|string $mode copy（複製）、link（軟連結）、record（檔案已在附件目錄，只新增紀錄）
     */
    public function import(
        string $path,
        string $name = '',
        ImportMode|string $mode = ImportMode::Copy,
        int $maxWidth = 0,
        int $thumbWidth = ImageTool::DEFAULT_THUMB_WIDTH,
        ?string $description = null,
        bool $keepName = false,
        string $fileName = '',
        ?int $replace = null,
        string $allow = '',
        string $deny = TadUpFilesMime::DEFAULT_DENY_EXTS,
    ): FileRecord {
        return (new Uploader($this->files))->import(
            $this,
            $path,
            $name,
            new StoreOptions($maxWidth, $thumbWidth, $description, $keepName, $fileName, $replace, $allow, $deny),
            is_string($mode) ? ImportMode::from($mode) : $mode
        );
    }

    /**
     * 依指定順序重新排列，沒有列入的檔案維持原本位置。
     *
     * @param array<int|string> $ids files_sn
     */
    public function reorder(array $ids): void
    {
        $this->files->repository->reorder($this->name, $this->sn, $ids);
    }

    // ---------------------------------------------------------------- 刪除

    /**
     * 刪除此項目的指定檔案，不屬於此項目的編號會略過。
     *
     * @param int|array<int|string> $ids
     */
    public function delete(int|array $ids, bool $force = false, string $trash = ''): DeleteResult
    {
        $rows = array_filter($this->files->repository->findMany((array) $ids), $this->owns(...));

        return $this->files->deleteRows(array_values($rows), $force, $trash);
    }

    /**
     * 刪除此項目的所有檔案。編號為空或 0 時不執行，避免漏傳編號而誤刪共用檔案。
     *
     * @param bool   $force 略過擁有者檢查，請先自行確認權限
     * @param string $trash 刪除前備份到此資料表
     */
    public function deleteAll(bool $force = false, string $trash = ''): DeleteResult
    {
        if ($this->name === '' || $this->sn === '' || $this->sn === '0') {
            return new DeleteResult(message: _TUF_DEL_INVALID_PARAM);
        }

        return $this->files->deleteRows($this->files->repository->forItem($this->name, $this->sn, $this->sort), $force, $trash);
    }

    /**
     * 刪除表單勾選的檔案（自行製作的核取方塊，值為 files_sn），不屬於此項目的編號會略過。saveForm() 已包含此動作。
     */
    public function deleteChecked(string $field = 'del_file'): DeleteResult
    {
        return (new FormHandler($this))->deleteChecked($field);
    }

    // ---------------------------------------------------------------- 舊格式

    /**
     * 與 TadUpFiles::get_file() 相同鍵名的陣列，讓既有樣板不必修改。
     *
     * @param bool $keyById 以 files_sn 為鍵；false 時為連續數字
     * @return array<int, array<string, mixed>>
     */
    public function legacy(?int $limit = null, bool $descriptionAsName = false, string $keyword = '', bool $onlyMatched = false, string $target = '_self', bool $keyById = true, bool $showPath = false): array
    {
        return LegacyArray::fromFiles($this->files($limit), $descriptionAsName, $keyword, $onlyMatched, $target, $keyById, $showPath);
    }

    /**
     * 與 TadUpFiles::get_file_for_smarty() 相同鍵名的陣列。
     *
     * @return list<array<string, mixed>>
     */
    public function legacyForSmarty(?int $limit = null): array
    {
        return LegacyArray::forSmarty($this->files($limit));
    }

    // ---------------------------------------------------------------- 內部工具

    /** @param array<string, mixed> $row */
    public function owns(array $row): bool
    {
        return $row['col_name'] === $this->name && (string) $row['col_sn'] === $this->sn;
    }

    /**
     * @internal 燈箱的群組名稱，同一項目的圖片可以連續瀏覽
     */
    public function gallery(): string
    {
        return "tf-{$this->files->config->dirname}-{$this->name}-{$this->sn}";
    }

    /**
     * @internal 不指定排序的同一項目，一次上傳多個檔案時使用
     */
    public function withoutSort(): self
    {
        return $this->sort === null ? $this : new self($this->files, $this->name, $this->sn);
    }
}
