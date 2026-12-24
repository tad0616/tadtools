<?php

namespace XoopsModules\Tadtools\TadFiles;

use XoopsModules\Tadtools\Utility;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 附件的實體檔位置：組出路徑與網址、尋找檔案、刪除檔案。
 */
final class Storage
{
    public function __construct(private readonly Config $config)
    {
    }

    /**
     * 相對於 uploads 的目錄。
     */
    private function relativeDir(Area $area, ?string $subdir = null): string
    {
        $dir = match ($area) {
            Area::File  => $this->config->fileDir,
            Area::Image => $this->config->imageDir,
            Area::Thumb => $this->config->thumbDir,
        };

        return $this->config->dirname . ($subdir ?? $this->config->subdir) . $dir;
    }

    /**
     * 實體目錄，或目錄內的檔案路徑。
     */
    public function path(Area $area, ?string $subdir = null, string $name = ''): string
    {
        $dir = XOOPS_ROOT_PATH . '/uploads/' . $this->relativeDir($area, $subdir);

        return $name === '' ? $dir : $dir . '/' . $name;
    }

    /**
     * 目錄網址，或目錄內的檔案網址。各段都會編碼，可直接放進 HTML 屬性。
     */
    public function url(Area $area, ?string $subdir = null, string $name = ''): string
    {
        $path = $this->relativeDir($area, $subdir) . ($name === '' ? '' : '/' . $name);

        return XOOPS_URL . '/uploads/' . implode('/', array_map('rawurlencode', explode('/', $path)));
    }

    /**
     * 是否有獨立的縮圖目錄。與圖片目錄相同時不可製作縮圖，否則會蓋掉原圖。
     */
    public function hasThumbs(): bool
    {
        return $this->config->thumbDir !== $this->config->imageDir;
    }

    /**
     * 找出一筆附件的實體檔。
     *
     * 依序嘗試資料列記錄的子目錄與目前設定的子目錄、資料表檔名與加密檔名；
     * 舊版上傳時副檔名一律存成小寫，但資料表保留原本大小寫，所以也要試小寫副檔名。
     *
     * @param bool $ownOnly 只找資料列記錄的子目錄，沒有記錄時才使用目前設定的子目錄
     * @return array{subdir: string, name: string, exists: bool} 找不到時回傳依設定推算的位置
     */
    public function locate(Area $area, string $rowSubdir, string $fileName, string $hashName, bool $ownOnly = false): array
    {
        $names = $this->config->hashed ? [$hashName, $fileName] : [$fileName, $hashName];
        $names = array_values(array_filter($names, self::isPlainName(...)));
        if ($names === []) {
            return ['subdir' => $rowSubdir, 'name' => '', 'exists' => false];
        }

        $subdirs = $ownOnly && $rowSubdir !== '' ? [$rowSubdir] : array_unique([$rowSubdir, $this->config->subdir]);
        foreach ($subdirs as $subdir) {
            foreach ($names as $name) {
                foreach (array_unique([$name, self::lowerExtension($name)]) as $candidate) {
                    if (is_file($this->path($area, $subdir, $candidate))) {
                        return ['subdir' => $subdir, 'name' => $candidate, 'exists' => true];
                    }
                }
            }
        }

        return ['subdir' => $rowSubdir !== '' ? $rowSubdir : $this->config->subdir, 'name' => $names[0], 'exists' => false];
    }

    /**
     * 一筆附件自己的實體檔路徑，不到其他目錄尋找。
     *
     * 判斷實體檔是否還有其他紀錄使用時採用：實體檔已遺失的紀錄若也算在內，別筆的同名檔案會刪不掉。
     *
     * @param array<string, mixed> $row 資料列
     */
    public function ownPath(array $row): string
    {
        $area  = ($row['kind'] ?? '') === 'img' ? Area::Image : Area::File;
        $found = $this->locate($area, (string) ($row['sub_dir'] ?? ''), (string) ($row['file_name'] ?? ''), (string) ($row['hash_filename'] ?? ''), true);

        return $this->path($area, $found['subdir'], $found['name']);
    }

    /**
     * 刪除一筆附件的實體檔、縮圖、原始檔名說明檔，以及舊版下載時留在公開目錄的副本。
     *
     * @param array<string, mixed> $row        資料列
     * @param bool                 $keepShared 實體檔仍有其他資料列使用，只清除此筆專屬的副本
     */
    public function remove(array $row, bool $keepShared = false): void
    {
        $subdir   = (string) ($row['sub_dir'] ?? '');
        $fileName = (string) ($row['file_name'] ?? '');
        $hashName = (string) ($row['hash_filename'] ?? '');

        if (!$keepShared) {
            $areas = ($row['kind'] ?? '') === 'img' ? [Area::Image, Area::Thumb] : [Area::File];
            foreach ($areas as $area) {
                $found = $this->locate($area, $subdir, $fileName, $hashName);
                if ($found['exists']) {
                    $this->unlink($this->path($area, $found['subdir'], $found['name']));
                }
            }

            $note = pathinfo($hashName, PATHINFO_FILENAME);
            if (self::isPlainName($note)) {
                foreach (array_unique([$subdir, $this->config->subdir]) as $dir) {
                    $this->unlink($this->path(Area::File, $dir, "{$note}_info.txt"));
                    $this->unlink($this->path(Area::Image, $dir, "{$note}_info.txt"));
                }
            }
        }

        Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/{$this->config->dirname}/tmp/" . (int) $row['files_sn']);
    }

    /**
     * 刪除 uploads 內的單一檔案。檢查所在目錄而不是檔案本身，因為匯入時可能建立軟連結。
     */
    public function unlink(string $path): bool
    {
        $root = realpath(XOOPS_ROOT_PATH . '/uploads');
        $dir  = realpath(dirname($path));
        if ($root === false || $dir === false || !str_starts_with($dir . DIRECTORY_SEPARATOR, $root . DIRECTORY_SEPARATOR)) {
            return false;
        }

        return (is_file($path) || is_link($path)) && unlink($path);
    }

    /**
     * 建立目錄並回傳路徑。
     */
    public function ensureDir(Area $area): string
    {
        $dir = $this->path($area);
        Utility::mk_dir($dir);

        return $dir;
    }

    /**
     * 檔名不可為空，也不可帶有路徑。
     */
    public static function isPlainName(?string $name): bool
    {
        return $name !== null && $name !== '' && $name !== '.' && $name !== '..' && !preg_match('#[\x00-\x1f/\\\\]#', $name);
    }

    public static function lowerExtension(string $name): string
    {
        $dot = strrpos($name, '.');

        return $dot === false ? $name : substr($name, 0, $dot) . strtolower(substr($name, $dot));
    }

    public static function extension(string $name): string
    {
        return strtolower(pathinfo($name, PATHINFO_EXTENSION));
    }
}
