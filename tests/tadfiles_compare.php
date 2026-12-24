<?php

/**
 * 比對 TadUpFiles 與 TadFiles 讀取同一筆附件的結果，並找出各模組的目錄配置。
 *
 * 只讀取，不會修改資料庫與檔案。模組改用 TadFiles 之前先執行，確認舊檔案都找得到：
 *
 *     php tests/tadfiles_compare.php                    比對所有附件資料表
 *     php tests/tadfiles_compare.php tadnews tad_form   只比對指定的資料表前綴
 *     php tests/tadfiles_compare.php --host=example.edu.tw --verbose
 *
 * --host 供一份程式服務多個網址的網站使用；--verbose 會列出找不到實體檔的附件。
 * 有任何一筆結果不同時，結束代碼為 1。
 */

use XoopsModules\Tadtools\TadFiles;
use XoopsModules\Tadtools\TadFiles\Area;
use XoopsModules\Tadtools\TadUpFiles;
use XoopsModules\Tadtools\Utility;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$options = getopt('', ['host:', 'verbose'], $rest);
$only    = array_slice($argv, $rest);
$root    = dirname(__DIR__, 3);

// mainfile.php 與模組程式會用到的請求資訊
$_SERVER['HTTP_HOST']       = $_SERVER['SERVER_NAME'] = $options['host'] ?? 'localhost';
$_SERVER['REQUEST_METHOD']  = 'GET';
$_SERVER['REMOTE_ADDR']     = '127.0.0.1';
$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
$_SERVER['DOCUMENT_ROOT']   = $root;
$_SERVER['SCRIPT_FILENAME'] = "{$root}/index.php";
$_SERVER['SCRIPT_NAME']     = $_SERVER['PHP_SELF'] = $_SERVER['REQUEST_URI'] = '/index.php';
chdir($root);
require $root . '/mainfile.php';
$GLOBALS['xoopsLogger']->activated = false;
while (ob_get_level() > 0) {
    ob_end_clean();
}
set_exception_handler(static function (Throwable $e): void {
    fwrite(STDERR, "{$e->getMessage()}\n{$e->getTraceAsString()}\n");
    exit(2);
});
// 清除快取後第一次執行時核心不會載入模組的 autoloader，由入口檔載入
require_once dirname(__DIR__) . '/tadtools_header.php';

// 既有模組使用過的目錄配置：[file, image, thumb, 是否加密檔名]
$layouts = [];
foreach ([false, true] as $hashed) {
    foreach ([
        ['/file', '/image', '/image/.thumbs'],
        ['', '', '/thumbs'],
        ['', '', '/image/.thumbs'],
        ['/file', '/img', '/img/.thumbs'],
        ['', '', ''],
    ] as $dirs) {
        $layouts[] = [...$dirs, $hashed];
    }
}

/**
 * 舊類別算出的實體路徑、縮圖路徑與下載網址。
 *
 * 縮圖不存在時 get_file() 會製作縮圖並寫入 uploads，因此改用 get_path() 推算。
 */
$readOld = static function (string $dirname, array $row, array $layout): array {
    [$fileDir, $imageDir, $thumbDir, $hashed] = $layout;
    $old = new TadUpFiles($dirname, $row['sub_dir'], $fileDir, $imageDir, $thumbDir);
    $old->set_hash($hashed);
    $old->set_col($row['col_name'], $row['col_sn']);
    $isImage = $row['kind'] === 'img';
    $stored  = $hashed ? $row['hash_filename'] : $row['file_name'];
    $thumb   = $isImage ? $old->get_path('thumb', 'dir') . "/{$stored}" : '';
    if ($isImage && !is_file($thumb)) {
        $area = $old->get_path('image');

        return ['path' => "{$area['dir']}/{$stored}", 'url' => "{$area['url']}/{$stored}", 'thumb' => $thumb, 'thumb_url' => '', 'download' => null];
    }
    $file = $old->get_file($row['files_sn'])[$row['files_sn']];

    return [
        'path'      => $file['physical_file_path'],
        'url'       => $file['original_file_path'],
        'thumb'     => $thumb,
        'thumb_url' => $isImage ? $file['tb_path'] : '',
        'download'  => $file['full_dl_url'],
    ];
};

$query = static function (string $url): array {
    parse_str((string) parse_url($url, PHP_URL_QUERY), $values);
    $values['fn'] = urldecode((string) ($values['fn'] ?? ''));

    return $values;
};

$db     = $GLOBALS['xoopsDB'];
$prefix = $db->prefix() . '_';
$tables = Utility::query(
    'SELECT `table_name` FROM `information_schema`.`tables` WHERE `table_schema` = DATABASE() AND `table_name` LIKE ? ORDER BY `table_name`',
    's',
    [addcslashes($prefix, '_%') . '%\_files\_center']
)->fetch_all(MYSQLI_NUM);
$totals = ['rows' => 0, 'same' => 0, 'found' => 0, 'missing' => 0, 'diff' => 0];
$notes  = [];

echo "筆數  相同  僅新類別找到  檔案不存在  不同  資料表前綴與配置\n";
foreach (array_column($tables, 0) as $table) {
    $dirname = substr($table, strlen($prefix), -strlen('_files_center'));
    if ($only !== [] && !in_array($dirname, $only, true)) {
        continue;
    }
    $rows = Utility::query("SELECT * FROM `{$table}` ORDER BY `files_sn`")->fetch_all(MYSQLI_ASSOC);
    if ($rows === []) {
        continue;
    }
    if (!isset($rows[0]['sub_dir'], $rows[0]['hash_filename'])) {
        $notes[] = "{$dirname}：資料表缺少 sub_dir 或 hash_filename 欄位，請先更新模組";
        continue;
    }

    $count = array_fill_keys(array_keys($totals), 0);
    $used  = [];
    foreach ($rows as $row) {
        $count['rows']++;

        // 找出實體檔存在的配置；都不存在時以預設配置比對路徑
        $match = null;
        foreach ($layouts as $layout) {
            $stored = $layout[3] ? $row['hash_filename'] : $row['file_name'];
            $dir    = $row['kind'] === 'img' ? $layout[1] : $layout[0];
            if ($stored !== '' && is_file(XOOPS_ROOT_PATH . "/uploads/{$dirname}{$row['sub_dir']}{$dir}/{$stored}")) {
                $match = $layout;
                break;
            }
        }
        $layout = $match ?? $layouts[0];
        $old    = $readOld($dirname, $row, $layout);
        $files  = TadFiles::module($dirname, $row['sub_dir'], $layout[0], $layout[1], $layout[2], hashed: $layout[3]);
        $new    = $files->find((int) $row['files_sn']);

        $differences = [];
        if (is_file($old['path']) || !$new->exists()) {
            if ($new->path() !== $old['path']) {
                $differences[] = "路徑 {$old['path']} → {$new->path()}";
            }
            if (rawurldecode($new->url()) !== rawurldecode($old['url'])) {
                $differences[] = "網址 {$old['url']} → {$new->url()}";
            }
        }
        if ($row['kind'] === 'img' && is_file($old['thumb'])) {
            // 直接查位置，避免讀取縮圖時製作檔案
            $thumb = $files->storage->locate(Area::Thumb, $row['sub_dir'], $row['file_name'], $row['hash_filename']);
            $path  = $files->storage->path(Area::Thumb, $thumb['subdir'], $thumb['name']);
            if ($path !== $old['thumb']) {
                $differences[] = "縮圖 {$old['thumb']} → {$path}";
            }
        }
        if ($old['download'] !== null && $query($old['download']) !== $query($new->downloadUrl())) {
            $differences[] = "下載網址 {$old['download']} → {$new->downloadUrl()}";
        }

        if ($differences !== []) {
            $count['diff']++;
            $notes[] = "{$dirname} files_sn={$row['files_sn']} 不同：" . implode('；', $differences);
        } elseif ($new->exists()) {
            $count[is_file($old['path']) ? 'same' : 'found']++;
        } else {
            $count['missing']++;
            if (isset($options['verbose'])) {
                $notes[] = "{$dirname} files_sn={$row['files_sn']} 找不到實體檔：{$new->path()}";
            }
        }
        if ($match !== null) {
            $key        = json_encode($match, JSON_UNESCAPED_SLASHES);
            $used[$key] = ($used[$key] ?? 0) + 1;
        }
    }

    // 換算成 TadFiles::module() 的參數，只列出與預設不同的部分
    $settings = [];
    foreach ($used as $key => $number) {
        $layout     = json_decode($key);
        $changes    = [];
        foreach (['fileDir', 'imageDir', 'thumbDir'] as $i => $name) {
            if ($layout[$i] !== $layouts[0][$i]) {
                $changes[] = "{$name}: '{$layout[$i]}'";
            }
        }
        if ($layout[3]) {
            $changes[] = 'hashed: true';
        }
        $settings[] = ($changes === [] ? '預設' : implode(', ', $changes)) . (count($used) > 1 ? "（{$number} 筆）" : '');
    }
    printf("%4d  %4d  %12d  %10d  %4d  %s　%s\n", $count['rows'], $count['same'], $count['found'], $count['missing'], $count['diff'], $dirname, implode('；', $settings));
    foreach ($totals as $key => $_) {
        $totals[$key] += $count[$key];
    }
}
printf("%4d  %4d  %12d  %10d  %4d  合計\n", ...array_values($totals));
if ($notes !== []) {
    echo "\n", implode("\n", $notes), "\n";
}
exit($totals['diff'] > 0 ? 1 : 0);
