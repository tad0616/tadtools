<?php

namespace XoopsModules\Tadtools\TadFiles;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 記錄使用者曾被允許編輯哪些附件，供 tad_files.php 驗證刪除、排序與旋轉。
 *
 * 目錄與資料表名稱都留在伺服器端，頁面只拿到代碼，無法竄改要操作的檔案。
 */
final class SessionAcl
{
    private const KEY = 'tadfiles_acl';

    /** 最多保留的清單數，避免 session 持續變大 */
    private const LIMIT = 200;

    /**
     * 登記一份編輯清單，回傳代碼。相同項目重複登記時會合併檔案編號，先開啟的頁面仍可繼續操作。
     *
     * @param list<int> $ids
     */
    public static function grant(Item $item, array $ids): string
    {
        $config = $item->files->config->toArray();
        $key    = substr(hash('sha256', serialize([$config, $item->name, $item->sn])), 0, 24);
        $all    = is_array($_SESSION[self::KEY] ?? null) ? $_SESSION[self::KEY] : [];
        $ids    = array_values(array_unique([...($all[$key]['ids'] ?? []), ...$ids]));
        unset($all[$key]);
        $all[$key]           = ['config' => $config, 'name' => $item->name, 'sn' => $item->sn, 'ids' => $ids];
        $_SESSION[self::KEY] = array_slice($all, -self::LIMIT, null, true);

        return $key;
    }

    /**
     * @return array{config: array<string, mixed>, name: string, sn: string, ids: list<int>}|null
     */
    public static function find(string $key): ?array
    {
        $entry = $_SESSION[self::KEY][$key] ?? null;

        return is_array($entry) ? $entry : null;
    }
}
