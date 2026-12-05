<?php
use Xmf\Request;
use XoopsModules\Tadtools\Utility;

require_once __DIR__ . '/tadtools_header.php';

/*-----------執行動作判斷區----------*/
$op = Request::getString('op');

// 關閉除錯訊息
header('HTTP/1.1 200 OK');
$xoopsLogger->activated = false;
header("Content-Type: application/json; charset=utf-8");
switch ($op) {

    case 'web_info':
        die(json_encode(web_info(), 256));

    case 'web_modules':
        die(json_encode(web_modules(), 256));
}

//網站基本資料
function web_info()
{
    global $xoopsConfig, $xoopsDB, $xoopsUser;

    $web['sitename']  = $xoopsConfig['sitename'];
    $web['slogan']    = $xoopsConfig['slogan'];
    // 管理員信箱只提供給登入者；保留欄位避免既有 App 讀不到鍵值
    $web['adminmail'] = is_object($xoopsUser) ? $xoopsConfig['adminmail'] : '';

    $sql    = 'SELECT `conf_value` FROM `' . $xoopsDB->prefix('config') . '` WHERE `conf_name`=?';
    $result = Utility::query($sql, 's', ['meta_description']);

    $meta_description  = $xoopsDB->fetchRow($result)[0] ?? null;
    $web['meta_description'] = $meta_description;

    $sql    = 'SELECT `file_name`, `sub_dir` FROM `' . $xoopsDB->prefix('tad_themes_files_center') . '` WHERE `col_name` = ? AND `col_sn` != ? AND sub_dir LIKE ? ORDER BY `sort`';
    $result = Utility::query($sql, 'sis', ['slide', 0, '/' . $xoopsConfig['theme_set'] . '%']);

    while ($fetch_row = $xoopsDB->fetchRow($result)) {
        list($file_name, $sub_dir) = $fetch_row;
        $web['slide'][] = XOOPS_URL . '/uploads/tad_themes' . $sub_dir . '/' . $file_name;
    }

    return $web;
}

//網站有使用的模組
function web_modules()
{
    global $xoopsConfig, $xoopsDB;

    $sql    = 'SELECT `name`, `dirname` FROM `' . $xoopsDB->prefix('modules') . '` WHERE `isactive` = ? ORDER BY `weight`';
    $result  = Utility::query($sql, 's', [1]) or die($sql);
    $modules = [];
    while ($mod = $xoopsDB->fetchArray($result)) {
        $modules[] = $mod;
    }

    return $modules;
}
