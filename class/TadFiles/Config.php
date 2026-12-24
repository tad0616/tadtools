<?php

namespace XoopsModules\Tadtools\TadFiles;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 一個模組的附件設定。內容不可變更，要調整時用 with() 取得新的設定。
 *
 * 實體路徑為 uploads/{dirname}{subdir}{fileDir}/檔名，各段直接相接，不會自動補斜線
 * （既有模組有些子目錄沒有開頭斜線，補了會找不到舊檔）。
 */
final readonly class Config
{
    public string $tablePrefix;

    /**
     * @param string      $dirname          模組目錄名稱
     * @param string      $subdir           子目錄，例如 "/12"
     * @param string      $fileDir          一般檔案的目錄
     * @param string      $imageDir         圖片的目錄
     * @param string      $thumbDir         縮圖的目錄
     * @param string|null $tablePrefix      附件表前綴（{前綴}_files_center），預設同模組目錄
     * @param bool        $hashed           實體檔是否以 hash_filename 存放
     * @param bool        $guests           是否允許訪客上傳，以及刪除訪客上傳的檔案
     * @param bool        $groupPermission  是否啟用逐檔的下載群組權限
     * @param string      $tag              註記；讀取時只取此註記，新增時寫入此註記
     * @param string      $downloadPage     處理下載的頁面，預設為目前頁面
     * @param bool        $forceDownload    一律以附件下載，PDF 不在瀏覽器或燈箱內開啟
     * @param \mysqli|null $connection      外部資料庫連線
     * @param string      $connectionPrefix 外部資料庫的資料表前綴
     */
    public function __construct(
        public string $dirname,
        public string $subdir = '',
        public string $fileDir = '/file',
        public string $imageDir = '/image',
        public string $thumbDir = '/image/.thumbs',
        ?string $tablePrefix = null,
        public bool $hashed = false,
        public bool $guests = false,
        public bool $groupPermission = false,
        public string $tag = '',
        public string $downloadPage = '',
        public bool $forceDownload = false,
        public ?\mysqli $connection = null,
        public string $connectionPrefix = 'xx',
    ) {
        $this->tablePrefix = $tablePrefix ?? $dirname;

        foreach ([$this->dirname, $this->tablePrefix, $this->connectionPrefix] as $name) {
            if (!preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $name)) {
                throw new \InvalidArgumentException('Invalid module directory or table prefix: ' . $name);
            }
        }
        foreach ([$this->fileDir, $this->imageDir, $this->thumbDir] as $dir) {
            self::assertInsideUploads($this->dirname . $this->subdir . $dir);
        }
    }

    /**
     * 取得變更部分設定後的新設定。
     *
     * @param array<string, mixed> $changes
     */
    public function with(array $changes): self
    {
        return new self(...array_merge(get_object_vars($this), $changes));
    }

    /**
     * 可存入 session 的設定（不含資料庫連線）。
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $values = get_object_vars($this);
        unset($values['connection']);

        return $values;
    }

    /**
     * 整段路徑不可離開 uploads。既有模組的縮圖目錄可能含有 ".."（例如 schnews），因此依層數判斷，不直接禁止。
     */
    private static function assertInsideUploads(string $path): void
    {
        $depth = 0;
        foreach (explode('/', $path) as $part) {
            $depth += match ($part) {
                '..'    => -1,
                '', '.' => 0,
                default => 1,
            };
            if ($depth < 1 || preg_match('/[\x00-\x1f\\\\]/', $part)) {
                throw new \InvalidArgumentException('Invalid upload path');
            }
        }
    }
}
