<?php

namespace XoopsModules\Tadtools\TadFiles;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 附件操作失敗。訊息可直接顯示給使用者（輸出時仍要跳脫），getCode() 為對應的 HTTP 狀態碼。
 */
class TadFilesException extends \RuntimeException
{
    public const INVALID    = 400;
    public const NEED_LOGIN = 401;
    public const DENIED     = 403;
    public const NOT_FOUND  = 404;
    public const FAILED     = 500;

    public function __construct(string $message, int $status = self::INVALID, ?\Throwable $previous = null)
    {
        parent::__construct($message, $status, $previous);
    }
}
