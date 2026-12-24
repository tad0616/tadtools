<?php

namespace XoopsModules\Tadtools\TadFiles;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 附件的顯示樣式。
 */
enum DisplayMode: string
{
    case Thumb    = 'thumb';
    case Filename = 'filename';
    case Small    = 'small';
    case Url      = 'url';
    case Text     = 'text';

    public static function parse(self|string $mode): self
    {
        return is_string($mode) ? self::from($mode) : $mode;
    }
}
