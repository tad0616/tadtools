<?php

namespace XoopsModules\Tadtools;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 編輯器檔案管理授權。
 *
 * CkEditor 顯示時在 session 登記「此使用者正在某模組編輯內容」的短效期授權，
 * elFinder connector 與 upload.php 據此放行非管理員，並把非管理員的根目錄
 * 強制限制在個人目錄 uploads/{模組}/{file|image}/uid_{uid}/ 之下，
 * 避免一般會員只憑模組閱讀權限就能存取整個共用上傳目錄。
 */
class EditorGrant
{
    // session 中存放授權的鍵名，值為 [模組目錄名 => 到期時間]
    const SESSION_KEY = 'tadtools_editor_grant';

    // 授權效期（秒）：重新開啟編輯頁面會續期
    const TTL = 14400;

    /**
     * 登記編輯器授權（CkEditor::render() 呼叫）。
     */
    public static function grant($modDir)
    {
        if (!self::isValidModDir($modDir) || session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        if (!isset($_SESSION[self::SESSION_KEY]) || !is_array($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = [];
        }
        $_SESSION[self::SESSION_KEY][$modDir] = time() + self::TTL;
    }

    /**
     * 是否持有該模組未過期的編輯器授權。
     */
    public static function hasGrant($modDir, $now = null)
    {
        if (!self::isValidModDir($modDir) || empty($_SESSION[self::SESSION_KEY][$modDir])) {
            return false;
        }
        $now = $now === null ? time() : (int) $now;
        if ((int) $_SESSION[self::SESSION_KEY][$modDir] <= $now) {
            unset($_SESSION[self::SESSION_KEY][$modDir]);
            return false;
        }
        return true;
    }

    /**
     * 模組目錄名格式檢查（與 connector 的 mod_dir 規則一致）。
     */
    public static function isValidModDir($modDir)
    {
        return is_string($modDir) && preg_match('/\A[A-Za-z0-9_][A-Za-z0-9_-]{0,63}\z/', $modDir) === 1;
    }

    /**
     * 是否為該模組的管理員（groupperm module_admin，站長亦放行）。
     */
    public static function isModuleAdmin($module, $user)
    {
        if (!is_object($module) || !is_object($user)) {
            return false;
        }
        $groupPermHandler = xoops_getHandler('groupperm');
        return (bool) $groupPermHandler->checkRight('module_admin', $module->getVar('mid'), $user->getGroups());
    }

    /**
     * 純判斷：管理員直接放行，非管理員必須有編輯器授權。
     */
    public static function decide($isAdmin, $hasGrant)
    {
        return (bool) $isAdmin || (bool) $hasGrant;
    }

    /**
     * 完整授權檢查：模組存在且啟用、使用者有 module_read，
     * 且為模組管理員或持有編輯器授權。
     *
     * @return array{allowed: bool, is_admin: bool, module: object|null, reason: string}
     *               reason 為 ok／module_not_found／no_read／no_grant
     */
    public static function authorize($modDir, $user)
    {
        $result = ['allowed' => false, 'is_admin' => false, 'module' => null, 'reason' => 'module_not_found'];
        if (!self::isValidModDir($modDir) || !is_object($user)) {
            return $result;
        }

        $moduleHandler = xoops_getHandler('module');
        $module        = $moduleHandler->getByDirname($modDir);
        if (!is_object($module) || !$module->getVar('isactive')) {
            return $result;
        }
        $result['module'] = $module;

        $groupPermHandler = xoops_getHandler('groupperm');
        if (!$groupPermHandler->checkRight('module_read', $module->getVar('mid'), $user->getGroups())) {
            $result['reason'] = 'no_read';
            return $result;
        }

        $result['is_admin'] = self::isModuleAdmin($module, $user);
        if (!self::decide($result['is_admin'], self::hasGrant($modDir))) {
            $result['reason'] = 'no_grant';
            return $result;
        }

        $result['allowed'] = true;
        $result['reason']  = 'ok';
        return $result;
    }

    /**
     * 非管理員的個人目錄名稱。
     */
    public static function personalSegment($uid)
    {
        return 'uid_' . (int) $uid;
    }

    /**
     * 根目錄在 uploads 之下的路徑片段：
     * 管理員為 [模組, type, ...subDir]，
     * 非管理員為 [模組, type, uid_{uid}, ...subDir]。
     */
    public static function rootSegments($modDir, $type, $subDir, $uid, $isAdmin)
    {
        $segments = [$modDir, $type];
        if (!$isAdmin) {
            $segments[] = self::personalSegment($uid);
        }
        $subDir = trim(str_replace('\\', '/', (string) $subDir), '/');
        if ($subDir !== '') {
            foreach (explode('/', $subDir) as $segment) {
                if ($segment !== '') {
                    $segments[] = $segment;
                }
            }
        }
        return $segments;
    }
}
