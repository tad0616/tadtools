<?php

namespace XoopsModules\Tadtools\TadFiles;

use XoopsModules\Tadtools\TadUpFilesMime;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 儲存一個檔案時的選項，由 Item 的各方法組成，模組不必自行建立。
 */
final readonly class StoreOptions
{
    /**
     * @param int         $maxWidth    圖片寬度上限，超過時等比縮小；0 為不縮小
     * @param int         $thumbWidth  縮圖寬度
     * @param string|null $description 說明；null 代表使用原始檔名，空字串代表不填
     * @param bool        $keepName    以原始檔名存放；預設改用 {欄位}_{編號}_{排序}_{亂數} 的安全檔名
     * @param string      $fileName    指定存放的主檔名（不含副檔名），同名檔案會被覆蓋；可用 {sort} 代表排序
     * @param int|null    $replace     要取代的 files_sn
     * @param string      $allow       允許的副檔名，以分號隔開；空字串代表只看禁止清單
     * @param string      $deny        禁止的副檔名，以分號隔開
     */
    public function __construct(
        public int $maxWidth = ImageTool::DEFAULT_WIDTH,
        public int $thumbWidth = ImageTool::DEFAULT_THUMB_WIDTH,
        public ?string $description = null,
        public bool $keepName = false,
        public string $fileName = '',
        public ?int $replace = null,
        public string $allow = TadUpFilesMime::DEFAULT_ALLOW_EXTS,
        public string $deny = TadUpFilesMime::DEFAULT_DENY_EXTS,
    ) {
    }

    /**
     * 同一次表單的下一個檔案：取代只適用於第一個檔案，指定檔名則補上排序，避免互相覆蓋。
     */
    public function forNextFile(): self
    {
        $fileName = $this->fileName !== '' && !str_contains($this->fileName, '{sort}') ? $this->fileName . '-{sort}' : $this->fileName;

        return new self(...['replace' => null, 'fileName' => $fileName] + get_object_vars($this));
    }
}
