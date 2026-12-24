<?php

namespace XoopsModules\Tadtools\TadFiles;

use XoopsModules\Tadtools\Utility;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 圖片處理：縮圖、旋轉、全景照片判斷。
 */
final class ImageTool
{
    public const DEFAULT_WIDTH       = 1920;
    public const DEFAULT_THUMB_WIDTH = 240;

    /** 會自動標記為 360 度全景的相機型號 */
    private const MODELS_360 = ['LG-R105', 'RICOH THETA S'];

    public static function makeThumb(string $from, string $to, int $width = self::DEFAULT_THUMB_WIDTH): bool
    {
        self::raiseMemoryLimit();

        try {
            return Utility::generateThumbnail($from, $to, $width) === true && is_file($to);
        } catch (\Throwable $e) {
            // 縮圖只是輔助，做不出來時由呼叫端改用原圖
            trigger_error("Thumbnail failed: {$to}: {$e->getMessage()}", E_USER_WARNING);

            return false;
        }
    }

    /**
     * 依 EXIF 相機型號判斷是否為 360 度全景照片。
     */
    public static function is360(string $path, string $extension): bool
    {
        if (!in_array($extension, ['jpg', 'jpeg'], true) || !function_exists('exif_read_data')) {
            return false;
        }
        $exif = @exif_read_data($path, 'IFD0', true);

        return in_array(trim((string) ($exif['IFD0']['Model'] ?? '')), self::MODELS_360, true);
    }

    /**
     * 旋轉 90 度並存回原檔。
     */
    public static function rotate(string $path, bool $clockwise): bool
    {
        $type = is_file($path) ? (getimagesize($path)[2] ?? 0) : 0;
        [$load, $save] = match ($type) {
            IMAGETYPE_JPEG => ['imagecreatefromjpeg', static fn (\GdImage $image): bool => imagejpeg($image, $path, 90)],
            IMAGETYPE_PNG  => ['imagecreatefrompng', static fn (\GdImage $image): bool => imagepng($image, $path)],
            IMAGETYPE_GIF  => ['imagecreatefromgif', static fn (\GdImage $image): bool => imagegif($image, $path)],
            IMAGETYPE_WEBP => ['imagecreatefromwebp', static fn (\GdImage $image): bool => imagewebp($image, $path, 90)],
            default        => ['', null],
        };
        if ($load === '' || !function_exists($load)) {
            return false;
        }

        self::raiseMemoryLimit();
        $image = @$load($path);
        if (!$image instanceof \GdImage) {
            return false;
        }

        // 重新存檔後 EXIF 方向資訊會消失，先把它換算進旋轉角度，否則照片會多轉或少轉
        $orientation = $type === IMAGETYPE_JPEG && function_exists('exif_read_data') ? (int) (@exif_read_data($path)['Orientation'] ?? 1) : 1;
        $degrees     = match ($orientation) {
            3       => 180,
            6       => 270,
            8       => 90,
            default => 0,
        };
        $degrees = ($degrees + ($clockwise ? 270 : 90)) % 360;
        if ($degrees === 0) {
            return $save($image);
        }

        if (!imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }
        $rotated = imagerotate($image, $degrees, imagecolorallocatealpha($image, 0, 0, 0, 127));
        if (!$rotated instanceof \GdImage) {
            return false;
        }
        imagealphablending($rotated, false);
        imagesavealpha($rotated, true);

        return $save($rotated);
    }

    /**
     * 處理大圖需要較多記憶體；目前上限較低時才提高，不會調低主機原本的設定。
     */
    public static function raiseMemoryLimit(int $megabytes = 512): void
    {
        $limit = trim((string) ini_get('memory_limit'));
        if ($limit === '-1' || $limit === '') {
            return;
        }
        if (ini_parse_quantity($limit) < $megabytes * 1048576) {
            ini_set('memory_limit', $megabytes . 'M');
        }
    }
}
