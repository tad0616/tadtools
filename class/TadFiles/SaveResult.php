<?php

namespace XoopsModules\Tadtools\TadFiles;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * saveForm() 的結果。
 */
final readonly class SaveResult
{
    /**
     * @param array<int, FileRecord> $files   本次儲存的檔案，鍵為 files_sn
     * @param DeleteResult           $deleted 表單勾選刪除的結果
     * @param list<string>           $errors  未儲存的檔案與原因
     */
    public function __construct(
        public array $files,
        public DeleteResult $deleted,
        public array $errors = [],
    ) {
    }

    /** @return list<int> */
    public function ids(): array
    {
        return array_keys($this->files);
    }

    public function isEmpty(): bool
    {
        return $this->files === [];
    }

    /**
     * 最後儲存的檔案；沒有上傳檔案時為 null。
     */
    public function last(): ?FileRecord
    {
        return $this->files === [] ? null : $this->files[array_key_last($this->files)];
    }

    /**
     * 最後儲存的檔名（資料表的 file_name），沒有上傳檔案時為空字串。
     */
    public function lastFileName(): string
    {
        return $this->last()?->fileName ?? '';
    }

    /** @return array<int, string> files_sn => 原始檔名 */
    public function originalNames(): array
    {
        return array_map(static fn (FileRecord $file): string => $file->originalName, $this->files);
    }
}
