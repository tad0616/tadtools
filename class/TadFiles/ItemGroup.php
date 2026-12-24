<?php

namespace XoopsModules\Tadtools\TadFiles;

use XoopsModules\Tadtools\TadFiles;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 多個項目的附件，用一次查詢取得。由 TadFiles::items() 取得。
 *
 * 各方法的回傳值都以項目編號（col_sn）為鍵；沒有附件的項目不會出現，取用時請加上預設值。
 */
final class ItemGroup
{
    /** @var array<int|string, array<int, FileRecord>>|null */
    private ?array $grouped = null;

    /** @param list<string> $sns */
    public function __construct(
        private readonly TadFiles $files,
        public readonly string $name,
        public readonly array $sns,
    ) {
    }

    /** @return array<int|string, array<int, FileRecord>> */
    public function files(): array
    {
        if ($this->grouped === null) {
            $this->grouped = [];
            foreach ($this->files->records($this->files->repository->forItems($this->name, $this->sns)) as $id => $file) {
                $this->grouped[$file->itemSn][$id] = $file;
            }
        }

        return $this->grouped;
    }

    /**
     * 各項目的附件資料陣列，欄位見 FileRecord::toArray()。
     *
     * @return array<int|string, list<array<string, int|string|bool>>>
     */
    public function list(bool $descriptionAsName = false): array
    {
        return array_map(
            static fn (array $files): array => array_values(array_map(static fn (FileRecord $file): array => $file->toArray($descriptionAsName), $files)),
            $this->files()
        );
    }

    /**
     * 各項目的第一個檔案，常用來取列表頁的封面圖。
     *
     * @param string|null $kind img、file，或 null 不限種類
     * @return array<int|string, FileRecord>
     */
    public function first(?string $kind = 'img', bool $mustExist = true): array
    {
        $first = [];
        foreach ($this->files() as $sn => $files) {
            foreach ($files as $file) {
                if ($kind === null || $file->kind === $kind) {
                    if (!$mustExist || $file->exists()) {
                        $first[$sn] = $file;
                    }
                    break;
                }
            }
        }

        return $first;
    }

    /**
     * 刪除這些項目的所有檔案，例如刪除整個分類時使用。編號為 0 的項目會略過，避免誤刪共用檔案。
     *
     * @param bool   $force 略過擁有者檢查，請先自行確認權限
     * @param string $trash 刪除前備份到此資料表
     */
    public function deleteAll(bool $force = false, string $trash = ''): DeleteResult
    {
        $ids = [];
        foreach ($this->files() as $sn => $files) {
            if ((string) $sn !== '0') {
                array_push($ids, ...array_keys($files));
            }
        }
        $this->grouped = null;

        return $this->files->delete($ids, $force, $trash);
    }

    /** @return array<int|string, int> 各項目的檔案數 */
    public function counts(): array
    {
        return $this->files->repository->countItems($this->name, $this->sns);
    }
}
