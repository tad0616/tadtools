<?php

namespace XoopsModules\Tadtools\TadFiles;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 實體檔的放置區域：一般檔案、圖片、縮圖。
 */
enum Area: string
{
    case File  = 'file';
    case Image = 'image';
    case Thumb = 'thumb';
}
