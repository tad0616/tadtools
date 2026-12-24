<?php

namespace XoopsModules\Tadtools\TadFiles;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 匯入主機上既有檔案的方式。
 */
enum ImportMode: string
{
    /** 複製一份到附件目錄 */
    case Copy = 'copy';

    /** 建立軟連結，不複製檔案 */
    case Link = 'link';

    /** 檔案已在附件目錄，只新增資料庫紀錄 */
    case Record = 'record';
}
