<?php

namespace XoopsModules\Tadtools\TadFiles;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 目前使用者的身分判斷。
 */
final class Access
{
    public static function user(): ?\XoopsUser
    {
        $user = $GLOBALS['xoopsUser'] ?? null;

        return $user instanceof \XoopsUser ? $user : null;
    }

    public static function isLoggedIn(): bool
    {
        return self::user() !== null;
    }

    public static function uid(): int
    {
        return (int) self::user()?->getVar('uid');
    }

    /** @return list<int> */
    public static function groups(): array
    {
        return array_map('intval', self::user()?->getGroups() ?? [XOOPS_GROUP_ANONYMOUS]);
    }

    /**
     * 是否為指定模組的管理員（找不到模組時判斷是否為網站管理員）。
     */
    public static function isModuleAdmin(int $moduleId): bool
    {
        $user = self::user();
        if ($user === null) {
            return false;
        }

        return (bool) ($moduleId > 0 ? $user->isAdmin($moduleId) : $user->isAdmin());
    }
}
