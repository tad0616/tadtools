<?php

$xoopsOrigin = '';
require_once __DIR__ . '/tadtools_header.php';

$originScheme = parse_url(XOOPS_URL, PHP_URL_SCHEME);
$originHost   = parse_url(XOOPS_URL, PHP_URL_HOST);
$originPort   = parse_url(XOOPS_URL, PHP_URL_PORT);
if ($originScheme && $originHost) {
    $xoopsOrigin = $originScheme . '://' . $originHost . ($originPort ? ':' . $originPort : '');
}
$httpOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';
// 導回網址只接受本站；比對時含結尾斜線，避免 http://localhost.evil 之類的網址被當成本站
$referer        = $_SERVER['HTTP_REFERER'] ?? '';
$isLocalReferer = ($referer === XOOPS_URL || strpos($referer, XOOPS_URL . '/') === 0);
if ($httpOrigin !== '' && $xoopsOrigin !== '' && strcasecmp($httpOrigin, $xoopsOrigin) === 0) {
    header("Access-Control-Allow-Origin: {$httpOrigin}");
    header('Vary: Origin');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Origin, Methods, Content-Type');
}

use Xmf\Request;
use XoopsModules\Tadtools\TadDataCenter;
use XoopsModules\Tadtools\TadUpFiles;
use XoopsModules\Tadtools\Utility;

$op          = Request::getString('op');
$mod_name    = Request::getString('mod_name');
$table       = Request::getString('table');
$sort_col    = Request::getString('sort_col');
$primary_key = Request::getString('primary_key');
$files_sn    = Request::getInt('files_sn');
$sort_arr    = Request::getArray('sort_arr');
$db_prefix   = Request::getString('db_prefix');
$thumbs_dir  = Request::getString('thumbs_dir');
$allow_guest = Request::getInt('allow_guest', 0);

// 關閉除錯訊息
header('HTTP/1.1 200 OK');
$xoopsLogger->activated = false;

switch ($op) {
    case 'remove_json':
        $back = $isLocalReferer ? $referer : XOOPS_URL;
        if ('POST' !== ($_SERVER['REQUEST_METHOD'] ?? '')) {
            redirect_header($back, 3, TADTOOLS_REMOVE_JSON_DENIED);
        }
        if (is_object($xoopsUser)) {
            // 登入者：驗證 token
            if (!$GLOBALS['xoopsSecurity']->check()) {
                redirect_header($back, 3, TADTOOLS_REMOVE_JSON_DENIED);
            }
        } else {
            // 訪客沒有 session 可存 token，改為檢查請求來自本站，並限制重建頻率
            $sameSite = ($httpOrigin !== '')
                ? ($xoopsOrigin !== '' && strcasecmp($httpOrigin, $xoopsOrigin) === 0)
                : $isLocalReferer;
            if (!$sameSite) {
                redirect_header($back, 3, TADTOOLS_REMOVE_JSON_DENIED);
            }
            $theme_json_file = XOOPS_VAR_PATH . "/data/{$xoopsConfig['theme_set']}_setup.json";
            if (file_exists($theme_json_file) && filemtime($theme_json_file) > time() - 60) {
                redirect_header($back, 3, TADTOOLS_REMOVE_JSON_TOO_SOON);
            }
        }
        Utility::del_theme_json();
        redirect_header($back, 3, TADTOOLS_REMOVE_JSON_DONE);
        exit;

    case 'remove_file':
        if ('POST' !== ($_SERVER['REQUEST_METHOD'] ?? '') || !$GLOBALS['xoopsSecurity']->check(false)) {
            http_response_code(403);
            die(_TUF_DEL_INVALID_TOKEN);
        }
        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $mod_name) || ($db_prefix !== '' && !preg_match('/^[a-zA-Z0-9_-]+$/', $db_prefix))) {
            http_response_code(400);
            die(_TUF_DEL_INVALID_PARAM . ' (module)');
        }
        // thumbs_dir 會組進刪除路徑，不允許路徑穿越
        if ($thumbs_dir !== '' && (strpos($thumbs_dir, '..') !== false || strpos($thumbs_dir, "\0") !== false || !preg_match('#^[a-zA-Z0-9_./-]+$#', $thumbs_dir))) {
            http_response_code(400);
            die(_TUF_DEL_INVALID_PARAM . ' (thumbs_dir)');
        }
        if ($files_sn <= 0) {
            http_response_code(400);
            die(_TUF_DEL_INVALID_PARAM . ' (files_sn)');
        }
        $TadUpFiles = new TadUpFiles($mod_name);
        if ($db_prefix !== '') {
            $TadUpFiles->set_db_prefix($db_prefix);
        }
        $session_dirs    = TadUpFiles::grantedDirs($TadUpFiles->TadUpFilesTblName, $files_sn);
        $has_session_acl = $session_dirs !== null;
        if ($has_session_acl) {
            $TadUpFiles->set_dir('file', $session_dirs[0]);
            $TadUpFiles->set_dir('image', $session_dirs[1]);
        }
        // 授權已被較新的擠掉時，不知道模組自訂的目錄；檔案不在預設目錄就不能刪除，否則只會刪掉記錄
        $expired = TadUpFiles::grantExpired($TadUpFiles->TadUpFilesTblName, $files_sn);
        if ($expired && !$TadUpFiles->hasFile($files_sn)) {
            http_response_code(403);
            die(_TADFILES_ERR_EXPIRED);
        }
        $has_guest_acl = !empty($_SESSION['tadupfiles_guest_acl'][$TadUpFiles->TadUpFilesTblName][$files_sn]);
        if ($allow_guest && $has_guest_acl) {
            $TadUpFiles->set_var('allow_guest', 1);
        }
        $force_del = $has_session_acl;
        $result    = $TadUpFiles->del_files($files_sn, '', $force_del, $thumbs_dir);
        if (is_int($result) && $result > 0) {
            echo '1';
        } elseif (is_int($result)) {
            $err = $expired ? _TADFILES_ERR_EXPIRED : $TadUpFiles->get_del_error();
            die($err !== '' ? $err : _TAD_PERMISSION_DENIED);
        } else {
            $err = trim((string) $result);
            die($err !== '' ? $err : ($TadUpFiles->get_del_error() ?: _TUF_DEL_UNKNOWN_ERROR));
        }
        exit;

    default:
        # code...
        break;
}

$dcq_op    = Request::getString('dcq_op');
$col_name  = Request::getString('col_name');
$col_sn    = Request::getInt('col_sn');
$data_name = Request::getString('data_name');
$dirname   = Request::getString('dirname');

// 盡早驗證，不要等到 switch 之後
if ($dirname !== '' && !preg_match('/^[a-zA-Z0-9_]+$/', $dirname)) {
    die('Invalid dirname');
}

if ($dcq_op !== '') {
    if ($dirname === '') {
        http_response_code(400);
        die('Invalid dirname');
    }
    // 刪除類操作只接受 POST 並驗證 token
    if (in_array($dcq_op, ['del_dcq_ans', 'del_dcq_col'], true)
        && ('POST' !== ($_SERVER['REQUEST_METHOD'] ?? '') || !$GLOBALS['xoopsSecurity']->check())) {
        http_response_code(403);
        die('Invalid token');
    }
    // 排序為 AJAX，可在同頁連續操作，token 驗證後不作廢
    if ('save_dcq_sort' === $dcq_op
        && ('POST' !== ($_SERVER['REQUEST_METHOD'] ?? '') || !$GLOBALS['xoopsSecurity']->check(false))) {
        http_response_code(403);
        die('Invalid token');
    }
    $isModAdmin = false;
    if (is_object($xoopsUser)) {
        if ($xoopsUser->isAdmin()) {
            $isModAdmin = true;
        } else {
            $modhandler = xoops_getHandler('module');
            $targetMod  = $modhandler->getByDirname($dirname);
            if (is_object($targetMod) && $xoopsUser->isAdmin($targetMod->mid())) {
                $isModAdmin = true;
            }
        }
    }
}

switch ($dcq_op) {
    case 'save_dcq_sort':
        if (!$isModAdmin && empty($_SESSION['tdc_setup_acl'][$dirname]["{$col_name}:{$col_sn}"])) {
            http_response_code(403);
            die('Forbidden');
        }
        $col_ids = Request::getArray('col_ids');
        $sql     = 'UPDATE ' . $xoopsDB->prefix("{$dirname}_data_center") . " SET `data_sort`=`data_sort`+1000 WHERE `data_name`='dcq' AND `col_name`=? AND `col_sn`=?";
        Utility::query($sql, 'si', [$col_name, $col_sn]) or die(_TAD_SORT_FAIL . ' (' . date('Y-m-d H:i:s') . ')' . $sql);

        $sort = 0;
        foreach ($col_ids as $col_id) {
            $sql = 'UPDATE ' . $xoopsDB->prefix("{$dirname}_data_center") . ' SET `data_sort`=? WHERE `col_id`=? and `col_name`=? and `col_sn`=?';
            Utility::query($sql, 'issi', [$sort, $col_id, $col_name, $col_sn]) or die(_TAD_SORT_FAIL . ' (' . date('Y-m-d H:i:s') . ')' . $sql);
            $sort++;
        }
        echo _TAD_SORTED . '(' . date('Y-m-d H:i:s') . ')';
        exit;

    case 'del_dcq_ans':
        if (!$isModAdmin && empty($_SESSION['tdc_ans_del_acl'][$dirname][$col_name])) {
            http_response_code(403);
            die('Forbidden');
        }
        $data_name_arr = explode('|', $data_name);
        foreach ($data_name_arr as $data_name) {
            $sql = 'DELETE FROM `' . $xoopsDB->prefix("{$dirname}_data_center") . "` WHERE `data_name`=? AND `col_name`=? AND `col_sn`=?";
            Utility::query($sql, 'ssi', [$data_name, $col_name, $col_sn]) or die(' (' . date('Y-m-d H:i:s') . ')' . $sql);
        }
        if ($isLocalReferer) {
            header("location:{$referer}");
        } else {
            header("location:" . XOOPS_URL);
        }
        exit;

    case 'del_dcq_col':
        if (!$isModAdmin && empty($_SESSION['tdc_setup_acl'][$dirname]["{$col_name}:{$col_sn}"])) {
            http_response_code(403);
            die('Forbidden');
        }
        $col_id = Request::getString('col_id');

        $sql = 'DELETE FROM `' . $xoopsDB->prefix("{$dirname}_data_center") . "` WHERE `col_id`=? AND `col_name`=? AND `col_sn`=?";
        Utility::query($sql, 'ssi', [$col_id, $col_name, $col_sn]) or die(' (' . date('Y-m-d H:i:s') . ')' . $sql);

        $sql = 'DELETE FROM `' . $xoopsDB->prefix("{$dirname}_data_center") . "` WHERE `data_name`=?";
        Utility::query($sql, 's', [$col_name . '_' . $col_sn . '_dcq_' . $col_id]) or die(' (' . date('Y-m-d H:i:s') . ')' . $sql);

        if ($isLocalReferer) {
            header("location:{$referer}");
        } else {
            header("location:" . XOOPS_URL);
        }
        exit;

    case 'saveCustomSetupFormVal':
        // 只認 getCustomForm() 登記的授權，登入與否都不能略過
        if (empty($_SESSION['tdc_form_acl'][$dirname]["{$col_name}:{$col_sn}"])) {
            http_response_code(403);
            die('Forbidden');
        }
        if (!$GLOBALS['xoopsSecurity']->check()) {
            http_response_code(403);
            die('Invalid token');
        }
        $TadDataCenter = new TadDataCenter($dirname);
        $TadDataCenter->set_col($col_name, $col_sn);
        $TadDataCenter->saveData();
        exit;
}

http_response_code(400);
die(_TUF_DEL_INVALID_PARAM);
