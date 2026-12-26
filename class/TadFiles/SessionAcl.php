<?php

namespace XoopsModules\Tadtools\TadFiles;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 記錄使用者曾被允許編輯哪些附件，供 tad_files.php 驗證刪除、排序與旋轉。
 *
 * 目錄與資料表名稱都留在伺服器端，頁面只拿到代碼，無法竄改要操作的檔案。
 * 登入資料最多只能存 64 KB，存滿後使用者會突然被登出，因此只存必要的內容，並只保留最新的清單。
 */
final class SessionAcl
{
    private const KEY = 'tadfiles_acl';

    /** 所有清單合計的大小上限（位元組），約可保留 45 份 */
    private const MAX_BYTES = 10000;

    /** @var array<string, true> 這一頁登記過的清單 */
    private static array $current = [];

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
        $ids    = array_unique([...(self::find($key)['ids'] ?? []), ...$ids]);

        // 和預設值相同的設定不必存，建立 Config 時會補上
        $default = (new Config($config['dirname']))->toArray();
        $config  = array_filter($config, static fn (mixed $value, string $name): bool => $name === 'dirname' || $value !== $default[$name], ARRAY_FILTER_USE_BOTH);

        unset($all[$key]);
        $all[$key]           = ['config' => $config, 'name' => $item->name, 'sn' => $item->sn, 'ids' => implode(',', $ids)];
        self::$current[$key] = true;

        // 太大時從最舊的開始移除；這一頁登記的都要保留，否則頁面上的按鈕會沒有作用
        while (count($all) > count(self::$current) && strlen(serialize($all)) > self::MAX_BYTES) {
            array_shift($all);
        }
        $_SESSION[self::KEY] = $all;

        return $key;
    }

    /**
     * @return array{config: array<string, mixed>, name: string, sn: string, ids: list<int>}|null
     */
    public static function find(string $key): ?array
    {
        $entry = $_SESSION[self::KEY][$key] ?? null;
        if (!is_array($entry)) {
            return null;
        }
        // 2026-12-25 以前的版本，登記的檔案編號是陣列
        if (is_string($entry['ids'])) {
            $entry['ids'] = $entry['ids'] === '' ? [] : array_map('intval', explode(',', $entry['ids']));
        }

        return $entry;
    }
}
