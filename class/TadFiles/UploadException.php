<?php

namespace XoopsModules\Tadtools\TadFiles;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 表單上傳時有檔案未通過檢查。其他檔案仍會處理完，已儲存的檔案在 $result->files。
 */
final class UploadException extends TadFilesException
{
    public function __construct(public readonly SaveResult $result)
    {
        parent::__construct(implode('；', $result->errors), self::INVALID);
    }
}
