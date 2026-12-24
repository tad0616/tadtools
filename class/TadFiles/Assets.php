<?php

namespace XoopsModules\Tadtools\TadFiles;

use XoopsModules\Tadtools\GLightbox;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 載入附件元件的樣式、腳本與樣板。
 */
final class Assets
{
    private const DIR = 'modules/tadtools/';

    /**
     * 載入元件樣式與腳本。有佈景物件時加入頁首並回傳空字串；AJAX 等沒有佈景的情況回傳標籤。
     *
     * @param bool $editable 是否有可刪除的清單，需要確認視窗
     */
    public static function load(bool $editable = false): string
    {
        $styles = $editable ? ['sweet-alert/sweetalert2.min.css', 'tad_files/tad_files.css'] : ['tad_files/tad_files.css'];
        $script = $editable ? ['sweet-alert/sweetalert2.all.min.js', 'tad_files/tad_files.js'] : ['tad_files/tad_files.js'];
        $theme  = self::theme();
        $html   = '';
        foreach ($styles as $file) {
            if ($theme) {
                $theme->addStylesheet(self::versioned($file));
            } else {
                $html .= self::once($file, '<link rel="stylesheet" href="' . XOOPS_URL . '/' . self::versioned($file) . '">');
            }
        }
        foreach ($script as $file) {
            if ($theme) {
                $theme->addScript(self::versioned($file));
            } else {
                $html .= self::once($file, '<script src="' . XOOPS_URL . '/' . self::versioned($file) . '"></script>');
            }
        }

        return $html;
    }

    /**
     * 讓符合選擇器的連結以燈箱開啟。
     */
    public static function lightbox(string $selector, int $slideshow = 0, string $width = '1920', string $height = '1080'): string
    {
        static $bound = [];
        if (isset($bound[$selector]) && self::theme()) {
            return '';
        }
        $bound[$selector] = true;

        return (string) (new GLightbox($selector, $width, $height))->render(false, false, $slideshow > 0, $slideshow);
    }

    /**
     * 是否可以載入腳本到頁首。
     */
    public static function hasTheme(): bool
    {
        return self::theme() !== null;
    }

    /**
     * 套用元件樣板。使用獨立的樣板物件，不影響頁面既有的樣板變數。
     *
     * @param array<string, mixed> $values
     */
    public static function template(string $name, array $values): string
    {
        require_once XOOPS_ROOT_PATH . '/class/template.php';
        $tpl = new \XoopsTpl();
        $dir = 'file:' . XOOPS_ROOT_PATH . '/' . self::DIR . 'tad_files/templates/';
        $tpl->assign($values + ['tools_tpl' => $dir . 'tools.tpl']);

        return trim($tpl->fetch($dir . $name));
    }

    private static function theme(): ?object
    {
        $theme = $GLOBALS['xoTheme'] ?? null;

        return is_object($theme) ? $theme : null;
    }

    private static function versioned(string $file): string
    {
        return self::DIR . $file . '?v=' . (int) @filemtime(XOOPS_ROOT_PATH . '/' . self::DIR . $file);
    }

    private static function once(string $file, string $html): string
    {
        static $printed = [];
        if (isset($printed[$file])) {
            return '';
        }
        $printed[$file] = true;

        return $html . "\n";
    }
}
