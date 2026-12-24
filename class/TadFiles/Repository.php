<?php

namespace XoopsModules\Tadtools\TadFiles;

use XoopsModules\Tadtools\Utility;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * {前綴}_files_center 資料表的存取。
 *
 * 不用 XoopsPersistableObjectHandler：資料表名稱隨模組而變，部分模組還要連外部資料庫。
 * col_sn 一律以字串綁定，因為有些模組使用 "3-9-4" 這類複合編號。
 */
final class Repository
{
    /** 可寫入的欄位與綁定型別 */
    private const COLUMNS = [
        'col_name'          => 's',
        'col_sn'            => 's',
        'sort'              => 'i',
        'kind'              => 's',
        'file_name'         => 's',
        'file_type'         => 's',
        'file_size'         => 'i',
        'description'       => 's',
        'counter'           => 'i',
        'original_filename' => 's',
        'hash_filename'     => 's',
        'sub_dir'           => 's',
        'upload_date'       => 's',
        'uid'               => 'i',
        'tag'               => 's',
    ];

    private const GROUP_PERMISSION = 'dl_group';

    /** 含前綴的完整資料表名稱 */
    public readonly string $table;

    public function __construct(private readonly Config $config)
    {
        $this->table = $this->prefix($config->tablePrefix . '_files_center');
    }

    // ---------------------------------------------------------------- 讀取

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->select("SELECT * FROM `{$this->table}` WHERE `files_sn` = ?", 'i', [$id])[0] ?? null;
    }

    /**
     * 依指定順序取得多筆。
     *
     * @param array<int|string> $ids
     * @return list<array<string, mixed>>
     */
    public function findMany(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }

        $rows = array_column(
            $this->select("SELECT * FROM `{$this->table}` WHERE `files_sn` IN (" . self::marks($ids) . ')', str_repeat('i', count($ids)), $ids),
            null,
            'files_sn'
        );

        return array_values(array_filter(array_map(static fn (int $id): ?array => $rows[$id] ?? null, $ids)));
    }

    /**
     * 一個項目的附件，依排序取得。
     *
     * @return list<array<string, mixed>>
     */
    public function forItem(string $name, string $sn, ?int $sort = null, ?int $limit = null, ?string $kind = null): array
    {
        [$where, $types, $params] = $this->itemWhere($name, $sn, $sort);
        if ($kind !== null) {
            $where .= ' AND `kind` = ?';
            $types .= 's';
            $params[] = $kind;
        }
        $limitSql = $limit !== null && $limit > 0 ? ' LIMIT ' . $limit : '';

        return $this->select("SELECT * FROM `{$this->table}` WHERE {$where} ORDER BY `sort`, `files_sn`{$limitSql}", $types, $params);
    }

    /**
     * 一次取得多個項目的附件。
     *
     * @param list<string> $sns
     * @return list<array<string, mixed>>
     */
    public function forItems(string $name, array $sns): array
    {
        $rows = [];
        foreach (array_chunk($sns, 500) as $chunk) {
            [$where, $types, $params] = $this->itemsWhere($name, $chunk);
            array_push($rows, ...$this->select("SELECT * FROM `{$this->table}` WHERE {$where} ORDER BY `sort`, `files_sn`", $types, $params));
        }

        return $rows;
    }

    public function countItem(string $name, string $sn, ?int $sort = null): int
    {
        [$where, $types, $params] = $this->itemWhere($name, $sn, $sort);

        return (int) $this->select("SELECT COUNT(*) AS `total` FROM `{$this->table}` WHERE {$where}", $types, $params)[0]['total'];
    }

    /**
     * @param list<string> $sns
     * @return array<int|string, int> col_sn => 檔案數，沒有附件的項目不列入
     */
    public function countItems(string $name, array $sns): array
    {
        $counts = [];
        foreach (array_chunk($sns, 500) as $chunk) {
            [$where, $types, $params] = $this->itemsWhere($name, $chunk);
            foreach ($this->select("SELECT `col_sn`, COUNT(*) AS `total` FROM `{$this->table}` WHERE {$where} GROUP BY `col_sn`", $types, $params) as $row) {
                $counts[$row['col_sn']] = (int) $row['total'];
            }
        }

        return $counts;
    }

    public function nextSort(string $name, string $sn): int
    {
        $row = $this->select("SELECT MAX(`sort`) AS `last` FROM `{$this->table}` WHERE `col_name` = ? AND `col_sn` = ?", 'ss', [$name, $sn])[0];

        return (int) $row['last'] + 1;
    }

    /**
     * 使用指定順序的紀錄，不論註記。
     *
     * @return list<array<string, mixed>>
     */
    public function atSort(string $name, string $sn, int $sort): array
    {
        return $this->select("SELECT * FROM `{$this->table}` WHERE `col_name` = ? AND `col_sn` = ? AND `sort` = ?", 'ssi', [$name, $sn, $sort]);
    }

    /**
     * 使用這些檔名的所有附件，用來判斷實體檔是否還有其他紀錄使用。
     *
     * @param list<string> $fileNames
     * @return list<array<string, mixed>>
     */
    public function withFileNames(array $fileNames): array
    {
        $rows = [];
        foreach (array_chunk(array_values(array_unique($fileNames)), 500) as $chunk) {
            array_push($rows, ...$this->select("SELECT * FROM `{$this->table}` WHERE `file_name` IN (" . self::marks($chunk) . ')', str_repeat('s', count($chunk)), $chunk));
        }

        return $rows;
    }

    // ---------------------------------------------------------------- 寫入

    /**
     * 新增一筆紀錄，回傳 files_sn。
     *
     * @param array<string, mixed> $data
     */
    public function insert(array $data): int
    {
        return $this->write('INSERT', ...self::columns($data));
    }

    /**
     * 新增一筆紀錄，並取代唯一索引相同的紀錄，回傳 files_sn。
     *
     * 部分模組的附件表限制同一項目的順序不可重複，寫入指定的順序時，會取代該位置原本的紀錄。
     *
     * @param array<string, mixed> $data
     * @param int|null             $id   沿用的 files_sn，未指定時使用新編號
     */
    public function replace(array $data, ?int $id = null): int
    {
        [$columns, $types, $params] = self::columns($data);
        if ($id === null) {
            return $this->write('REPLACE', $columns, $types, $params);
        }
        $this->write('REPLACE', ['files_sn', ...$columns], "i{$types}", [$id, ...$params]);

        return $id;
    }

    /**
     * @param list<string> $columns
     * @param list<mixed>  $params
     */
    private function write(string $verb, array $columns, string $types, array $params): int
    {
        $this->execute("{$verb} INTO `{$this->table}` (`" . implode('`, `', $columns) . '`) VALUES (' . self::marks($columns) . ')', $types, $params);

        return (int) ($this->config->connection ? $this->config->connection->insert_id : $GLOBALS['xoopsDB']->getInsertId());
    }

    /** @param array<string, mixed> $data */
    public function update(int $id, array $data): void
    {
        [$columns, $types, $params] = self::columns($data);
        $set      = implode(', ', array_map(static fn (string $column): string => "`{$column}` = ?", $columns));
        $params[] = $id;
        $this->execute("UPDATE `{$this->table}` SET {$set} WHERE `files_sn` = ?", $types . 'i', $params);
    }

    public function addDownload(int $id): void
    {
        $this->execute("UPDATE `{$this->table}` SET `counter` = `counter` + 1 WHERE `files_sn` = ?", 'i', [$id]);
    }

    /**
     * 刪除一筆紀錄，可先備份到另一個相同結構的資料表。
     */
    public function remove(int $id, string $trashTable = ''): void
    {
        if ($trashTable !== '') {
            $trash = $this->prefix(Utility::check_string($trashTable));
            $this->execute("REPLACE INTO `{$trash}` SELECT * FROM `{$this->table}` WHERE `files_sn` = ?", 'i', [$id]);
        }
        $this->execute("DELETE FROM `{$this->table}` WHERE `files_sn` = ?", 'i', [$id]);
    }

    /**
     * 依指定順序重新編號。沒有列入的附件（例如其他註記的檔案）維持原本位置。
     *
     * @param array<int|string> $ids
     */
    public function reorder(string $name, string $sn, array $ids): void
    {
        $rows    = $this->select("SELECT `files_sn`, `sort` FROM `{$this->table}` WHERE `col_name` = ? AND `col_sn` = ? ORDER BY `sort`, `files_sn`", 'ss', [$name, $sn]);
        $current = array_column($rows, 'sort', 'files_sn');
        $queue   = array_values(array_filter(array_unique(array_map('intval', $ids)), static fn (int $id): bool => isset($current[$id])));
        $listed  = array_flip($queue);

        $sort    = 0;
        $changes = [];
        foreach (array_keys($current) as $id) {
            $target = isset($listed[$id]) ? array_shift($queue) : $id;
            $sort++;
            if ((int) $current[$target] !== $sort) {
                $changes[$target] = $sort;
            }
        }

        // 部分模組的附件表限制同一項目的順序不可重複，要先移到沒有使用的號碼，再填入新的順序
        $unused = max([$sort, ...array_map('intval', $current)]);
        foreach ([$unused, 0] as $offset) {
            foreach ($changes as $id => $new) {
                $this->execute("UPDATE `{$this->table}` SET `sort` = ? WHERE `files_sn` = ?", 'ii', [$offset + $new, $id]);
            }
        }
    }

    // ---------------------------------------------------------------- 下載群組權限

    /** @return array<int, string> 群組編號 => 名稱（不含訪客） */
    public function groups(): array
    {
        return array_column(
            $this->select('SELECT `groupid`, `name` FROM `' . $this->prefix('groups') . "` WHERE `group_type` != 'Anonymous' ORDER BY `groupid`"),
            'name',
            'groupid'
        );
    }

    /** @return list<int> 可下載此檔案的群組，空陣列代表不限制 */
    public function groupsOf(int $id): array
    {
        $rows = $this->select(
            'SELECT `gperm_groupid` FROM `' . $this->prefix('group_permission') . '` WHERE `gperm_name` = ? AND `gperm_itemid` = ? AND `gperm_modid` = ?',
            'sii',
            [self::GROUP_PERMISSION, $id, $this->moduleId()]
        );

        return array_map('intval', array_column($rows, 'gperm_groupid'));
    }

    /** @param array<int|string> $groups */
    public function setGroups(int $id, array $groups): void
    {
        $table = $this->prefix('group_permission');
        $mid   = $this->moduleId();
        $this->execute("DELETE FROM `{$table}` WHERE `gperm_name` = ? AND `gperm_itemid` = ? AND `gperm_modid` = ?", 'sii', [self::GROUP_PERMISSION, $id, $mid]);
        foreach (array_unique(array_map('intval', $groups)) as $group) {
            $this->execute(
                "INSERT INTO `{$table}` (`gperm_groupid`, `gperm_itemid`, `gperm_modid`, `gperm_name`) VALUES (?, ?, ?, ?)",
                'iiis',
                [$group, $id, $mid, self::GROUP_PERMISSION]
            );
        }
    }

    /**
     * 目前站台的模組編號，找不到模組時為 0。
     */
    public function moduleId(): int
    {
        $module = xoops_getHandler('module')->getByDirname($this->config->dirname);

        return is_object($module) ? (int) $module->getVar('mid') : 0;
    }

    // ---------------------------------------------------------------- 內部工具

    private function prefix(string $table): string
    {
        return $this->config->connection ? "{$this->config->connectionPrefix}_{$table}" : $GLOBALS['xoopsDB']->prefix($table);
    }

    /** @return array{0: string, 1: string, 2: list<mixed>} */
    private function itemWhere(string $name, string $sn, ?int $sort): array
    {
        $where  = '`col_name` = ? AND `col_sn` = ?';
        $types  = 'ss';
        $params = [$name, $sn];
        if ($sort !== null) {
            $where .= ' AND `sort` = ?';
            $types .= 'i';
            $params[] = $sort;
        }
        if ($this->config->tag !== '') {
            $where .= ' AND `tag` = ?';
            $types .= 's';
            $params[] = $this->config->tag;
        }

        return [$where, $types, $params];
    }

    /**
     * @param list<string> $sns
     * @return array{0: string, 1: string, 2: list<mixed>}
     */
    private function itemsWhere(string $name, array $sns): array
    {
        $where  = '`col_name` = ? AND `col_sn` IN (' . self::marks($sns) . ')';
        $types  = 's' . str_repeat('s', count($sns));
        $params = [$name, ...$sns];
        if ($this->config->tag !== '') {
            $where .= ' AND `tag` = ?';
            $types .= 's';
            $params[] = $this->config->tag;
        }

        return [$where, $types, $params];
    }

    /**
     * @param array<string, mixed> $data
     * @return array{0: list<string>, 1: string, 2: list<mixed>}
     */
    private static function columns(array $data): array
    {
        $unknown = array_diff_key($data, self::COLUMNS);
        if ($data === [] || $unknown !== []) {
            throw new \InvalidArgumentException('Invalid file columns: ' . implode(', ', array_keys($unknown)));
        }

        return [
            array_keys($data),
            implode('', array_map(static fn (string $column): string => self::COLUMNS[$column], array_keys($data))),
            array_values($data),
        ];
    }

    /** @param array<mixed> $values */
    private static function marks(array $values): string
    {
        return implode(', ', array_fill(0, count($values), '?'));
    }

    /**
     * @param list<mixed> $params
     * @return list<array<string, mixed>>
     */
    private function select(string $sql, string $types = '', array $params = []): array
    {
        return Utility::query($sql, $types, $params, true, false, $this->config->connection)->fetch_all(MYSQLI_ASSOC);
    }

    /** @param list<mixed> $params */
    private function execute(string $sql, string $types, array $params): void
    {
        Utility::query($sql, $types, $params, true, false, $this->config->connection);
    }
}
