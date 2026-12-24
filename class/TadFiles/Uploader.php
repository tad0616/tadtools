<?php

namespace XoopsModules\Tadtools\TadFiles;

use XoopsModules\Tadtools\TadFiles;
use XoopsModules\Tadtools\TadUpFilesMime;
use XoopsModules\Tadtools\Utility;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 儲存一個檔案：檢查、命名、縮圖、寫入資料表。
 */
final class Uploader
{
    /**
     * 內容格式與副檔名常見的對應差異：伺服器會把這些檔案辨識成容器或通用格式，不應因此拒收。
     */
    private const EQUIVALENT_MIMES = [
        'docx' => ['application/zip', 'application/octet-stream'],
        'xlsx' => ['application/zip', 'application/octet-stream'],
        'pptx' => ['application/zip', 'application/octet-stream'],
        'odt'  => ['application/zip', 'application/octet-stream'],
        'ods'  => ['application/zip', 'application/octet-stream'],
        'odp'  => ['application/zip', 'application/octet-stream'],
        'odg'  => ['application/zip', 'application/octet-stream'],
        'epub' => ['application/zip', 'application/octet-stream'],
        'doc'  => ['application/vnd.ms-office', 'application/x-ole-storage', 'application/CDFV2', 'application/octet-stream'],
        'xls'  => ['application/vnd.ms-office', 'application/x-ole-storage', 'application/CDFV2', 'application/octet-stream'],
        'ppt'  => ['application/vnd.ms-office', 'application/x-ole-storage', 'application/CDFV2', 'application/octet-stream'],
        'csv'  => ['text/plain', 'application/csv', 'application/vnd.ms-excel'],
        'zip'  => ['application/zip'],
        'rar'  => ['application/x-rar', 'application/vnd.rar'],
        '7z'   => ['application/x-7z-compressed'],
        'mp3'  => ['audio/mpeg', 'application/octet-stream'],
        'm4a'  => ['audio/mp4', 'audio/x-m4a', 'video/mp4'],
        'mp4'  => ['video/mp4', 'application/octet-stream'],
        'm4v'  => ['video/mp4', 'video/x-m4v'],
        'wav'  => ['audio/x-wav', 'audio/wav', 'audio/vnd.wave'],
        'avi'  => ['video/x-msvideo'],
        'ttf'  => ['font/sfnt', 'font/ttf', 'application/font-sfnt', 'application/octet-stream'],
        'otf'  => ['font/sfnt', 'font/otf', 'application/vnd.ms-opentype', 'application/octet-stream'],
        'ttc'  => ['font/sfnt', 'font/collection', 'application/octet-stream'],
    ];

    public function __construct(private readonly TadFiles $files)
    {
    }

    /**
     * 儲存一個由表單上傳的檔案。
     *
     * @param array<string, mixed> $file $_FILES 的單一檔案
     */
    public function store(Item $item, array $file, StoreOptions $options): FileRecord
    {
        $this->assertWritable($item);
        $original = self::cleanName((string) ($file['name'] ?? ''));
        self::assertUploaded($file, $original);
        self::assertAllowedName($original, $options->allow, $options->deny);

        $ext  = Storage::extension($original);
        $kind = self::kindOf($ext);
        $old  = $this->replacedRow($item, $options->replace);
        $name = $this->names($item, $original, $ext, $kind, $options, $old);

        set_time_limit(0);
        ImageTool::raiseMemoryLimit();
        require_once XOOPS_ROOT_PATH . '/modules/tadtools/upload/class.upload.php';

        $handle = new \Verot\Upload\Upload($file, str_starts_with(strtolower(_LANGCODE), 'zh') ? 'zh_TW' : 'en_GB');
        if (!$handle->uploaded) {
            throw self::rejected($original, (string) $handle->error);
        }
        $source = (string) $handle->file_src_pathname;
        if ($kind === 'img' && @getimagesize($source) === false) {
            throw self::rejected($original, _TADFILES_ERR_NOT_IMAGE);
        }
        $is360 = $kind === 'img' && ImageTool::is360($source, $ext);
        $rules = self::mimeRules($ext, $options);

        $main = $this->files->storage->ensureDir($kind === 'img' ? Area::Image : Area::File) . '/' . $name['physical'];
        // 全景照片縮小會失去細節，維持原尺寸並製作較大的縮圖
        if (!$this->process($handle, $main, $is360 ? 0 : $options->maxWidth, $rules)) {
            $error = (string) $handle->error;
            $this->files->storage->unlink($main);
            throw self::rejected($original, $error);
        }

        $thumb = '';
        if ($kind === 'img' && $this->files->storage->hasThumbs()) {
            $thumb = $this->files->storage->ensureDir(Area::Thumb) . '/' . $name['physical'];
            $width = $options->thumbWidth > 0 ? $options->thumbWidth : ImageTool::DEFAULT_THUMB_WIDTH;
            if (!$this->process($handle, $thumb, $is360 ? $width * 2 : $width, $rules)) {
                ImageTool::makeThumb($main, $thumb, $width);
            }
        }
        $handle->clean();

        return $this->commit($item, $original, $ext, $kind, $name, $options, $old, [$main, $thumb], $is360);
    }

    /**
     * 匯入主機上的檔案。
     */
    public function import(Item $item, string $path, string $name, StoreOptions $options, ImportMode $mode): FileRecord
    {
        $this->assertWritable($item);
        if (!is_file($path)) {
            throw new TadFilesException(_TUF_FILE_DOES_NOT_EXIST, TadFilesException::NOT_FOUND);
        }

        $original = self::cleanName($name !== '' ? $name : $path);
        if (Storage::extension($original) === '' && Storage::extension($path) !== '') {
            $original .= '.' . Storage::extension($path);
        }
        self::assertAllowedName($original, $options->allow, $options->deny);

        $ext  = Storage::extension($original);
        $kind = self::kindOf($ext);
        $old  = $this->replacedRow($item, $options->replace);

        set_time_limit(0);
        $is360 = $kind === 'img' && ImageTool::is360($path, $ext);
        $area  = $kind === 'img' ? Area::Image : Area::File;
        if ($mode === ImportMode::Record) {
            // 檔案已在附件目錄，直接使用現有檔名
            $current = Utility::get_basename($path);
            $names   = ['physical' => $current, 'stored' => $current, 'hash' => '', 'sort' => $this->sortFor($item, $old)];
            $main    = $this->files->storage->path($area, null, $current);
            $created = [];
        } else {
            $names   = $this->names($item, $original, $ext, $kind, $options, $old);
            $main    = $this->files->storage->ensureDir($area) . '/' . $names['physical'];
            $created = [$main];
            if (!$this->transfer($path, $main, $mode, $kind === 'img' && !$is360 ? $options->maxWidth : 0)) {
                throw self::rejected($original, _TADFILES_ERR_SAVE);
            }
        }

        if ($kind === 'img' && $this->files->storage->hasThumbs()) {
            $thumb = $this->files->storage->ensureDir(Area::Thumb) . '/' . $names['physical'];
            $width = $options->thumbWidth > 0 ? $options->thumbWidth : ImageTool::DEFAULT_THUMB_WIDTH;
            if ($mode !== ImportMode::Record || !is_file($thumb)) {
                ImageTool::makeThumb($path, $thumb, $is360 ? $width * 2 : $width);
                $created[] = $thumb;
            }
        }

        return $this->commit($item, $original, $ext, $kind, $names, $options, $old, $created, $is360, is_file($main) ? $main : $path);
    }

    // ---------------------------------------------------------------- 檢查

    private function assertWritable(Item $item): void
    {
        if (!Access::isLoggedIn() && !$this->files->config->guests) {
            throw new TadFilesException(_TADFILES_ERR_LOGIN, TadFilesException::NEED_LOGIN);
        }
        if ($item->name === '' || $item->sn === '') {
            throw new \InvalidArgumentException('TadFiles: item name and number are required before saving files');
        }
    }

    /** @param array<string, mixed> $file */
    private static function assertUploaded(array $file, string $name): void
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_OK);
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw self::rejected($name, sprintf(_TADFILES_ERR_SERVER_SIZE, (string) ini_get('upload_max_filesize')));
        }
        if ($error !== UPLOAD_ERR_OK) {
            throw self::rejected($name, sprintf(_TADFILES_ERR_UPLOAD, $error));
        }
    }

    private static function assertAllowedName(string $name, string $allow, string $deny): void
    {
        if (!TadUpFilesMime::isAllowedUploadName($name, $allow, $deny)) {
            throw self::rejected($name, _TADFILES_ERR_TYPE);
        }
    }

    private static function rejected(string $name, string $reason): TadFilesException
    {
        return new TadFilesException(sprintf(_TADFILES_ERR_FILE, $name, $reason !== '' ? $reason : _TADFILES_ERR_SAVE), TadFilesException::INVALID);
    }

    /**
     * 取代既有檔案時，該檔案必須屬於同一個項目，而且目前使用者可以刪除它。
     *
     * @return array<string, mixed>|null
     */
    private function replacedRow(Item $item, ?int $replace): ?array
    {
        if ($replace === null || $replace <= 0) {
            return null;
        }
        $row = $this->files->repository->find($replace);
        if ($row === null) {
            return null;
        }
        if ($row['col_name'] !== $item->name || (string) $row['col_sn'] !== $item->sn || !$this->files->canDelete($row)) {
            throw new TadFilesException(_TAD_PERMISSION_DENIED, TadFilesException::DENIED);
        }

        return $row;
    }

    // ---------------------------------------------------------------- 命名

    private static function kindOf(string $ext): string
    {
        return in_array($ext, FileRecord::IMAGE_EXTENSIONS, true) ? 'img' : 'file';
    }

    /**
     * 去除路徑，並限制長度以免寫入資料表時被截斷。
     */
    private static function cleanName(string $name): string
    {
        $name = trim(Utility::get_basename($name));
        if (mb_strlen($name) <= 200) {
            return $name;
        }
        $ext = pathinfo($name, PATHINFO_EXTENSION);

        return mb_substr($name, 0, 200 - mb_strlen($ext) - 1) . '.' . $ext;
    }

    /** @param array<string, mixed>|null $old */
    private function sortFor(Item $item, ?array $old): int
    {
        return $item->sort ?? (int) ($old['sort'] ?? 0) ?: $this->files->repository->nextSort($item->name, $item->sn);
    }

    /**
     * 決定實體檔名（physical）、資料表檔名（stored）與加密檔名（hash）。
     *
     * @param array<string, mixed>|null $old
     * @return array{physical: string, stored: string, hash: string, sort: int}
     */
    private function names(Item $item, string $original, string $ext, string $kind, StoreOptions $options, ?array $old): array
    {
        $area = $kind === 'img' ? Area::Image : Area::File;
        $sort = $this->sortFor($item, $old);

        if ($options->fileName !== '') {
            $base = str_replace('{sort}', (string) $sort, $options->fileName);
            if (!Storage::isPlainName($base)) {
                throw new \InvalidArgumentException('TadFiles: invalid fileName');
            }
            $stored = "{$base}.{$ext}";
        } elseif ($options->keepName) {
            $stored = $this->uniqueName($area, Storage::lowerExtension($original));
        } else {
            do {
                $stored = "{$item->name}_{$item->sn}_{$sort}_" . Utility::randStr(3) . ".{$ext}";
            } while (file_exists($this->files->storage->path($area, null, $stored)));
        }

        $hash = $this->files->config->hashed ? bin2hex(random_bytes(16)) . ".{$ext}" : '';

        return ['physical' => $hash !== '' ? $hash : $stored, 'stored' => $stored, 'hash' => $hash, 'sort' => $sort];
    }

    /**
     * 同名檔案已存在時加上編號，避免覆蓋其他附件的檔案。
     */
    private function uniqueName(Area $area, string $name): string
    {
        $ext  = pathinfo($name, PATHINFO_EXTENSION);
        $base = substr($name, 0, -strlen($ext) - 1);
        for ($i = 1, $unique = $name; file_exists($this->files->storage->path($area, null, $unique)); $i++) {
            $unique = "{$base}-{$i}.{$ext}";
        }

        return $unique;
    }

    // ---------------------------------------------------------------- 寫入

    /**
     * @return array{0: list<string>, 1: list<string>} 允許與禁止的 MIME
     */
    private static function mimeRules(string $ext, StoreOptions $options): array
    {
        [$allow, $deny] = TadUpFilesMime::buildMimeRules($options->allow, $options->deny);
        $equivalent     = self::EQUIVALENT_MIMES[$ext] ?? [];

        return [array_values(array_unique([...$allow, ...$equivalent])), array_values(array_diff($deny, $equivalent))];
    }

    /**
     * 將上傳的檔案寫到目的地，圖片超過寬度時等比縮小。
     *
     * @param array{0: list<string>, 1: list<string>} $rules
     */
    private function process(\Verot\Upload\Upload $handle, string $target, int $width, array $rules): bool
    {
        $handle->file_safe_name     = false;
        $handle->file_overwrite     = true;
        $handle->no_script          = false;
        $handle->mime_check         = true;
        $handle->allowed            = $rules[0];
        $handle->forbidden          = $rules[1];
        $handle->file_new_name_body = pathinfo($target, PATHINFO_FILENAME);
        $handle->file_new_name_ext  = pathinfo($target, PATHINFO_EXTENSION);
        if ($width > 0 && $handle->image_src_x > $width) {
            $handle->image_resize  = true;
            $handle->image_x       = $width;
            $handle->image_ratio_y = true;
        }
        $handle->process(dirname($target) . '/');

        return $handle->processed && is_file($target);
    }

    private function transfer(string $from, string $to, ImportMode $mode, int $maxWidth): bool
    {
        if ($mode === ImportMode::Link) {
            return symlink($from, $to);
        }
        if ($maxWidth > 0 && (getimagesize($from)[0] ?? 0) > $maxWidth && ImageTool::makeThumb($from, $to, $maxWidth)) {
            return true;
        }

        return copy($from, $to);
    }

    /**
     * 寫入資料表；失敗時清除剛建立的實體檔，取代舊檔時則在成功後才刪除舊檔。
     *
     * @param array{physical: string, stored: string, hash: string, sort: int} $name
     * @param array<string, mixed>|null $old
     * @param list<string>              $created 本次建立的實體檔
     */
    private function commit(Item $item, string $original, string $ext, string $kind, array $name, StoreOptions $options, ?array $old, array $created, bool $is360, string $main = ''): FileRecord
    {
        $config = $this->files->config;
        $main   = $main !== '' ? $main : $created[0];
        $mime   = TadUpFilesMime::ext2mime($ext)[0] ?? 'application/octet-stream';
        $data   = [
            'col_name'          => $item->name,
            'col_sn'            => $item->sn,
            'sort'              => $name['sort'],
            'kind'              => $kind,
            'file_name'         => $name['stored'],
            'file_type'         => $mime,
            'file_size'         => (int) @filesize($main),
            'description'       => $options->description ?? $original,
            'counter'           => 0,
            'original_filename' => $original,
            'hash_filename'     => $name['hash'],
            'sub_dir'           => $config->subdir,
            'upload_date'       => date('Y-m-d H:i:s'),
            'uid'               => Access::uid(),
            'tag'               => $is360 ? '360' : $config->tag,
        ];

        $replaced = [];
        try {
            if ($item->sort !== null) {
                [$id, $replaced] = $this->writeAt($item, $data, $old);
            } elseif ($old !== null) {
                $id = (int) $old['files_sn'];
                $this->files->repository->update($id, $data);
            } else {
                $id = $this->append($item, $data);
            }
        } catch (\Throwable $e) {
            foreach (array_filter($created) as $path) {
                $this->files->storage->unlink($path);
            }
            throw $e;
        }

        foreach (array_filter($created) as $path) {
            if (is_file($path) && !is_link($path)) {
                @chmod($path, 0644);
            }
        }
        $this->files->purge($old === null ? $replaced : [$old, ...$replaced], $created);

        return FileRecord::fromRow(['files_sn' => $id] + $data, $this->files);
    }

    /**
     * 新增在最後面。同時有人上傳到同一項目時可能取得相同的順序，附件表又限制不可重複的話，要重新取號再寫入。
     *
     * @param array<string, mixed> $data
     */
    private function append(Item $item, array &$data): int
    {
        $repository = $this->files->repository;
        for ($try = 1;; $try++) {
            try {
                return $repository->insert($data);
            } catch (\Throwable $e) {
                if ($try >= 20 || $repository->atSort($item->name, $item->sn, (int) $data['sort']) === []) {
                    throw $e;
                }
                // 錯開時間，避免又取得相同的號碼
                usleep(random_int(0, 5000));
                $data['sort'] = $repository->nextSort($item->name, $item->sn);
            }
        }
    }

    /**
     * 寫入指定的順序。附件表限制順序不可重複時，會取代該位置原本的紀錄（與 TadUpFiles 相同）。
     *
     * @param array<string, mixed>      $data
     * @param array<string, mixed>|null $old
     * @return array{0: int, 1: list<array<string, mixed>>} 新紀錄的 files_sn，以及被取代的紀錄
     */
    private function writeAt(Item $item, array $data, ?array $old): array
    {
        $repository = $this->files->repository;
        $before     = array_column($repository->atSort($item->name, $item->sn, (int) $item->sort), null, 'files_sn');
        $id         = $repository->replace($data, $old === null ? null : (int) $old['files_sn']);
        $replaced   = array_diff_key($before, array_column($repository->findMany(array_keys($before)), null, 'files_sn'));
        if ($this->files->config->groupPermission) {
            foreach (array_keys($replaced) as $gone) {
                $repository->setGroups($gone, []);
            }
        }

        return [$id, array_values($replaced)];
    }
}
