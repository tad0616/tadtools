<?php

namespace XoopsModules\Tadtools\TadFiles;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 刪除附件的結果。
 */
final readonly class DeleteResult
{
    /**
     * @param list<int> $deleted 已刪除的 files_sn
     * @param list<int> $denied  沒有權限刪除的 files_sn
     * @param string    $message 沒有全部刪除時的原因，可直接顯示給使用者
     */
    public function __construct(
        public array $deleted = [],
        public array $denied = [],
        public string $message = '',
    ) {
    }

    public function count(): int
    {
        return count($this->deleted);
    }

    /**
     * 是否有刪除檔案，而且沒有因權限不足而略過的檔案。
     */
    public function ok(): bool
    {
        return $this->deleted !== [] && $this->denied === [];
    }
}
