<?php

namespace XoopsModules\Tadtools\TadFiles;

use XoopsModules\Tadtools\TadFiles;
use XoopsModules\Tadtools\Utility;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 一個附件：資料列內容，加上實體路徑與網址。
 *
 * 文字屬性（檔名、說明）都是使用者輸入的原始值，輸出到 HTML 時要跳脫。
 */
final class FileRecord
{
    /** 視為圖片並製作縮圖的副檔名 */
    public const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    /** 可在燈箱內播放的影音 */
    private const MEDIA_EXTENSIONS = ['mp4', 'flv', '3gp', 'mp3', 'm4a'];

    /** @var array<string, array{subdir: string, name: string, exists: bool}> */
    private array $located = [];

    private function __construct(
        private readonly TadFiles $files,
        public readonly int $id,
        public readonly string $itemName,
        public readonly string $itemSn,
        public readonly int $sort,
        public readonly string $kind,
        public readonly string $fileName,
        public readonly string $mimeType,
        public readonly int $size,
        public readonly string $description,
        public readonly int $counter,
        public readonly string $originalName,
        public readonly string $hashName,
        public readonly string $subdir,
        public readonly string $uploadedAt,
        public readonly int $uid,
        public readonly string $tag,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row, TadFiles $files): self
    {
        return new self(
            $files,
            (int) $row['files_sn'],
            (string) $row['col_name'],
            (string) $row['col_sn'],
            (int) $row['sort'],
            (string) $row['kind'],
            (string) $row['file_name'],
            (string) $row['file_type'],
            (int) $row['file_size'],
            (string) $row['description'],
            (int) $row['counter'],
            (string) ($row['original_filename'] ?? ''),
            (string) ($row['hash_filename'] ?? ''),
            (string) ($row['sub_dir'] ?? ''),
            (string) ($row['upload_date'] ?? ''),
            (int) ($row['uid'] ?? 0),
            (string) ($row['tag'] ?? ''),
        );
    }

    // ---------------------------------------------------------------- 基本資訊

    public function isImage(): bool
    {
        return $this->kind === 'img';
    }

    /** 是否為 360 度全景照片 */
    public function is360(): bool
    {
        return $this->tag === '360';
    }

    /** 小寫副檔名（依原始檔名，沒有時依儲存檔名） */
    public function extension(): string
    {
        return Storage::extension($this->originalName !== '' ? $this->originalName : $this->fileName);
    }

    /** 顯示用名稱；$preferDescription 為 true 時優先使用說明 */
    public function displayName(bool $preferDescription = false): string
    {
        if ($preferDescription && $this->description !== '') {
            return $this->description;
        }

        return $this->originalName !== '' ? $this->originalName : $this->fileName;
    }

    /** 易讀的檔案大小，例如 1.5 MB */
    public function sizeText(): string
    {
        $size  = (float) $this->size;
        $units = ['B', 'KB', 'MB', 'GB'];
        $unit  = 0;
        while ($size >= 1024 && $unit < count($units) - 1) {
            $size /= 1024;
            $unit++;
        }

        return ($unit === 0 ? (string) $this->size : rtrim(rtrim(number_format($size, 1), '0'), '.')) . ' ' . $units[$unit];
    }

    /** 上傳者姓名，沒有姓名時為帳號 */
    public function uploaderName(): string
    {
        static $names = [];

        return $names[$this->uid] ??= self::resolveUserName($this->uid);
    }

    private static function resolveUserName(int $uid): string
    {
        // getUnameFromId() 回傳的是已跳脫的文字，還原成原始值，與其他屬性一致
        $name = (string) (\XoopsUser::getUnameFromId($uid, 1) ?: \XoopsUser::getUnameFromId($uid, 0));

        return html_entity_decode($name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    // ---------------------------------------------------------------- 實體檔

    private function mainArea(): Area
    {
        return $this->isImage() ? Area::Image : Area::File;
    }

    /** @return array{subdir: string, name: string, exists: bool} */
    private function locate(Area $area): array
    {
        return $this->located[$area->value] ??= $this->files->storage->locate($area, $this->subdir, $this->fileName, $this->hashName);
    }

    /** 實體檔是否存在 */
    public function exists(): bool
    {
        return $this->locate($this->mainArea())['exists'];
    }

    /** 實體路徑 */
    public function path(): string
    {
        $found = $this->locate($this->mainArea());

        return $this->files->storage->path($this->mainArea(), $found['subdir'], $found['name']);
    }

    /** 實體檔網址。加密檔名的模組不應公開此網址，請改用 downloadUrl() */
    public function url(): string
    {
        $found = $this->locate($this->mainArea());

        return $this->files->storage->url($this->mainArea(), $found['subdir'], $found['name']);
    }

    /** 縮圖路徑，只有圖片才有；沒有縮圖而原圖存在時會重新製作 */
    public function thumbPath(): string
    {
        if (!$this->isImage()) {
            return '';
        }
        $found = $this->thumb();

        return $this->files->storage->path(Area::Thumb, $found['subdir'], $found['name']);
    }

    /** 縮圖網址；非圖片時為檔案類型圖示 */
    public function thumbUrl(): string
    {
        if (!$this->isImage()) {
            return $this->iconUrl();
        }
        $found = $this->thumb();

        // 縮圖無法製作（例如格式不支援）時改用原圖
        return !$found['exists'] && $this->exists() ? $this->url() : $this->files->storage->url(Area::Thumb, $found['subdir'], $found['name']);
    }

    /** @return array{subdir: string, name: string, exists: bool} */
    private function thumb(): array
    {
        $found = $this->locate(Area::Thumb);
        if (!$found['exists'] && $this->exists()) {
            $main   = $this->locate(Area::Image);
            $target = $this->files->storage->path(Area::Thumb, $main['subdir'], $main['name']);
            if (ImageTool::makeThumb($this->path(), $target)) {
                $found = $this->located[Area::Thumb->value] = ['subdir' => $main['subdir'], 'name' => $main['name'], 'exists' => true];
            }
        }

        return $found;
    }

    /** 檔案類型圖示網址 */
    public function iconUrl(): string
    {
        $ext = $this->extension() === 'jpeg' ? 'jpg' : $this->extension();
        if (!preg_match('/^[a-z0-9]+$/', $ext) || !is_file(XOOPS_ROOT_PATH . "/modules/tadtools/images/mimetype/{$ext}.png")) {
            $ext = 'none';
        }

        return XOOPS_URL . "/modules/tadtools/images/mimetype/{$ext}.png";
    }

    // ---------------------------------------------------------------- 連結

    /**
     * 下載網址。$force 為 true 時要求一律下載，不在瀏覽器開啟。
     *
     * fn 編碼兩次：$_GET 會解一次，舊類別的 add_file_counter() 會再解一次，兩種處理程式都能使用同一個網址。
     */
    public function downloadUrl(bool $force = false): string
    {
        $page  = $this->downloadPage();
        $query = 'files_sn=' . $this->id . '&fn=' . rawurlencode(rawurlencode($this->originalName));
        if (!preg_match('/[?&]op=/', $page)) {
            $query = 'op=tufdl&' . $query;
        }

        return $page . (str_contains($page, '?') ? '&' : '?') . $query . ($force ? '&dl=1' : '');
    }

    /**
     * 處理下載的頁面：設定值、目前頁面；目前頁面不屬於此模組時（例如首頁區塊）改用模組首頁。
     */
    private function downloadPage(): string
    {
        $config = $this->files->config;
        if ($config->downloadPage !== '') {
            return $config->downloadPage;
        }
        $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '');

        return str_contains($script, "/modules/{$config->dirname}/") ? $script : XOOPS_URL . "/modules/{$config->dirname}/index.php";
    }

    /**
     * 在燈箱內開啟的方式：image（圖片）、iframe（全景照片、影音、PDF），空字串代表只能下載。
     */
    public function lightboxType(): string
    {
        if ($this->isImage()) {
            return $this->is360() ? 'iframe' : 'image';
        }
        if (in_array($this->extension(), self::MEDIA_EXTENSIONS, true)) {
            return 'iframe';
        }

        return $this->extension() === 'pdf' && !$this->files->config->forceDownload && !TadFiles::setting('pdf_force_dl') ? 'iframe' : '';
    }

    /**
     * 直接觀看的網址，只能下載的檔案為空字串。
     */
    public function viewUrl(): string
    {
        if ($this->lightboxType() === '') {
            return '';
        }
        if ($this->is360()) {
            return XOOPS_URL . '/modules/tadtools/360.php?photo=' . rawurlencode($this->url());
        }
        if ($this->isImage()) {
            return $this->url();
        }

        return $this->extension() === 'pdf' ? $this->downloadUrl() : XOOPS_URL . '/modules/tadtools/video.php?file_name=' . rawurlencode($this->url());
    }

    // ---------------------------------------------------------------- 轉成陣列

    /**
     * 給樣板或 JSON 使用的陣列。文字為原始值，樣板輸出時要加 |escape。
     *
     * @return array<string, int|string|bool>
     */
    public function toArray(bool $preferDescription = false): array
    {
        return [
            'files_sn'          => $this->id,
            'name'              => $this->displayName($preferDescription),
            'kind'              => $this->kind,
            'ext'               => $this->extension(),
            'description'       => $this->description,
            'original_filename' => $this->originalName,
            'file_name'         => $this->fileName,
            'file_type'         => $this->mimeType,
            'file_size'         => $this->size,
            'size_text'         => $this->sizeText(),
            'sort'              => $this->sort,
            'counter'           => $this->counter,
            'upload_date'       => $this->uploadedAt,
            'uid'               => $this->uid,
            'uid_name'          => $this->uploaderName(),
            'tag'               => $this->tag,
            'exists'            => $this->exists(),
            'url'               => $this->url(),
            'thumb_url'         => $this->thumbUrl(),
            'icon_url'          => $this->iconUrl(),
            'download_url'      => $this->downloadUrl(),
            'view_url'          => $this->viewUrl(),
            'lightbox'          => $this->lightboxType(),
        ];
    }
}
