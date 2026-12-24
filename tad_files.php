<?php

/**
 * TadFiles 編輯清單的刪除、排序、旋轉與下載。
 *
 * 只接受 SessionAcl 登記過的清單代碼，目錄、資料表與項目都由 session 決定，不採用請求帶來的值。
 */

use Xmf\Request;
use XoopsModules\Tadtools\TadFiles;
use XoopsModules\Tadtools\TadFiles\Access;
use XoopsModules\Tadtools\TadFiles\Config;
use XoopsModules\Tadtools\TadFiles\Downloader;
use XoopsModules\Tadtools\TadFiles\FormRenderer;
use XoopsModules\Tadtools\TadFiles\ImageTool;
use XoopsModules\Tadtools\TadFiles\SessionAcl;
use XoopsModules\Tadtools\TadFiles\TadFilesException;
use XoopsModules\Tadtools\TadUpFilesMime;

require_once __DIR__ . '/tadtools_header.php';

// 關閉除錯訊息，避免混入 JSON
$xoopsLogger->activated = false;

$op       = Request::getString('op');
$files_sn = Request::getInt('files_sn');

try {
    $acl = SessionAcl::find(Request::getString('key'));
    if ($acl === null) {
        throw new TadFilesException(_TADFILES_ERR_EXPIRED, TadFilesException::DENIED);
    }
    $files = new TadFiles(new Config(...$acl['config']));
    if (!Access::isLoggedIn() && !$files->config->guests) {
        throw new TadFilesException(_TUF_DEL_NEED_LOGIN, TadFilesException::NEED_LOGIN);
    }
    $item = $files->item($acl['name'], $acl['sn']);

    if ($op === 'download') {
        $file = in_array($files_sn, $acl['ids'], true) ? $files->find($files_sn) : null;
        if ($file === null || !$file->exists()) {
            throw new TadFilesException(_TUF_FILE_DOES_NOT_EXIST, TadFilesException::NOT_FOUND);
        }
        Downloader::send($file->path(), $file->displayName(), TadUpFilesMime::ext2mime($file->extension())[0] ?? 'application/octet-stream');
    }

    // token 驗證後不作廢，同一頁可以連續操作
    if ('POST' !== ($_SERVER['REQUEST_METHOD'] ?? '') || !$GLOBALS['xoopsSecurity']->check(false)) {
        throw new TadFilesException(_TADFILES_ERR_EXPIRED, TadFilesException::DENIED);
    }

    $response = ['ok' => true];
    switch ($op) {
        case 'delete':
        case 'rotate':
            $file = in_array($files_sn, $acl['ids'], true) ? ($item->files->findMany([$files_sn])[$files_sn] ?? null) : null;
            if ($file === null || $file->itemName !== $item->name || $file->itemSn !== $item->sn) {
                throw new TadFilesException(_TUF_DEL_NOT_FOUND, TadFilesException::NOT_FOUND);
            }
            if ($op === 'delete') {
                // 能看到編輯清單，代表模組已確認使用者可以管理這些檔案
                $result = $item->delete($files_sn, force: true);
                if (!$result->ok()) {
                    throw new TadFilesException($result->message !== '' ? $result->message : _TUF_DEL_UNKNOWN_ERROR);
                }
                break;
            }

            $clockwise = Request::getString('direction') === 'right';
            $thumb     = $file->thumbPath();
            if (!$file->isImage() || !ImageTool::rotate($file->path(), $clockwise)) {
                throw new TadFilesException(_TADFILES_JS_FAILED);
            }
            // 由旋轉後的原圖重做縮圖，兩者方向才會一致
            if ($thumb !== $file->path() && is_file($thumb)) {
                $width = getimagesize($thumb);
                ImageTool::makeThumb($file->path(), $thumb, $width ? max($width[0], $width[1]) : ImageTool::DEFAULT_THUMB_WIDTH);
            }
            clearstatcache();
            $files->update($files_sn, ['file_size' => (int) filesize($file->path())]);
            // 旋轉後寬高互換，檔案大小也會改變
            $response['note'] = FormRenderer::note($files->find($files_sn));
            break;

        case 'sort':
            $ids = array_values(array_intersect(array_map('intval', Request::getArray('ids')), $acl['ids']));
            if ($ids === []) {
                throw new TadFilesException(_TUF_DEL_INVALID_PARAM);
            }
            $item->reorder($ids);
            break;

        default:
            throw new TadFilesException(_TUF_DEL_INVALID_PARAM);
    }

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
} catch (TadFilesException $e) {
    http_response_code($e->getCode());
    if ($op === 'download') {
        redirect_header(XOOPS_URL, 3, TadFiles::escape($e->getMessage()));
        exit;
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
