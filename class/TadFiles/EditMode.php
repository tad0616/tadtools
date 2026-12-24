<?php

namespace XoopsModules\Tadtools\TadFiles;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 既有檔案編輯清單的樣式。
 */
enum EditMode: string
{
    case Full  = 'full';
    case List  = 'list';
    case Thumb = 'thumb';
    case None  = 'none';

    public static function parse(self|string $mode): self
    {
        return is_string($mode) ? self::from($mode) : $mode;
    }
}
