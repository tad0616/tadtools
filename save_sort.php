<?php
use Xmf\Request;
use XoopsModules\Tadtools\Utility;
require_once __DIR__ . '/tadtools_header.php';
if (!$xoopsUser) {
    http_response_code(401);
    exit;
}

// 關閉除錯訊息
header('HTTP/1.1 200 OK');
$xoopsLogger->activated = false;

// 僅允許登入者執行排序操作
if (empty($xoopsUser)) {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

// 只接受 POST 並驗證 token（不作廢，拖曳排序可連續執行）
if ('POST' !== ($_SERVER['REQUEST_METHOD'] ?? '') || !$GLOBALS['xoopsSecurity']->check(false)) {
    http_response_code(403);
    echo 'Invalid token';
    exit;
}

$db_prefix = Request::getString('db_prefix');
$col_name  = Request::getString('col_name');
$col_sn    = Request::getString('col_sn');
$fdtr      = Request::getArray('fdtr');

// 僅允許安全的 db_prefix（小寫英數與底線），避免注入資料表名稱
// col_sn 可能是 "5-16-4" 這類字串，不可轉成整數（會變成 5 而動到其他項目的排序）
try {
    $db_prefix = Utility::check_string(strtolower($db_prefix));
    $col_name  = Utility::check_string($col_name);
    $col_sn    = Utility::check_string($col_sn);
} catch (\InvalidArgumentException $e) {
    http_response_code(400);
    echo 'Invalid table';
    exit;
}

// 嚴格限制 db_prefix 僅能是合法的模組目錄名稱格式，避免組出非預期的資料表名稱
if (!preg_match('/^[a-z][a-z0-9_]{0,63}$/', $db_prefix)) {
    http_response_code(400);
    echo 'Invalid table';
    exit;
}

// 組出完整資料表名稱並確認存在
$filesTable = $xoopsDB->prefix($db_prefix . '_files_center');
$checkSql   = "SELECT 1 FROM `{$filesTable}` LIMIT 1";
if ($xoopsDB->queryF($checkSql) === false) {
    http_response_code(400);
    echo 'Invalid table';
    exit;
}

$hasPerm = $xoopsUser->isAdmin()
    || !empty($_SESSION['tadupfiles_sort_acl'][$filesTable]["{$col_name}:{$col_sn}"]);
if (!$hasPerm) {
    $ownerSql = 'SELECT COUNT(*) FROM `' . $filesTable . '` WHERE `col_name` = ? AND `col_sn` = ? AND `uid` = ?';
    $ownerRes = Utility::query($ownerSql, 'ssi', [$col_name, $col_sn, (int) $xoopsUser->uid()]);
    if ($ownerRes && ($ownerRow = $xoopsDB->fetchRow($ownerRes)) && (int) $ownerRow[0] > 0) {
        $hasPerm = true;
    }
}
if (!$hasPerm) {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

$sql = 'UPDATE `' . $filesTable . '` SET `sort`=`sort` + ? WHERE `col_name` = ? AND `col_sn` = ?';
Utility::query($sql, 'iss', [100, $col_name, $col_sn]) or die(_TAD_SORT_FAIL . ' (' . $sql . ')');

$sort = 1;
foreach ($fdtr as $files_sn) {
    $sql = 'UPDATE `' . $filesTable . '` SET `sort` = ? WHERE `files_sn` = ? AND `col_name` = ? AND `col_sn` = ?';
    Utility::query($sql, 'iiss', [$sort, (int) $files_sn, $col_name, $col_sn]) or die(_TAD_SORT_FAIL . ' (' . $sql . ')');
    $sort++;
}

echo _TAD_SORTED . ' (' . date('Y-m-d H:i:s') . ')';
