<?php

use XoopsModules\School\Tools as SchoolTools;
use XoopsModules\Tadtools\Tools;
use XoopsModules\Tadtools\Utility;
use XoopsModules\Tad_login\Tools as TadLoginTools;

class TadtoolsCorePreload extends XoopsPreloadItem
{
    public static function eventCoreIncludeCommonAuthSuccess()
    {
        global $xoopsConfig, $xoopsTpl;
        self::limitTokens();

        $TadToolsConfig = Utility::getXoopsModuleConfig('tadtools');
        // XOOPS logger 在決定是否顯示致命錯誤的詳細資訊時，會讀取此設定。
        $GLOBALS['tadtools_hide_error_messages'] = is_array($TadToolsConfig) && !empty($TadToolsConfig['hide_error_messages']);
        $hideErrorMessages                       = $GLOBALS['tadtools_hide_error_messages'];
        // 錯誤紀錄檔輪替設定，供 XOOPS logger 的 writeTadtoolsErrorLog() 使用
        if (is_array($TadToolsConfig)) {
            $GLOBALS['tadtools_error_log_max_size']  = (int) ($TadToolsConfig['error_log_max_size'] ?? 2);
            $GLOBALS['tadtools_error_log_max_files'] = (int) ($TadToolsConfig['error_log_max_files'] ?? 3);
        }

        $_SESSION['xoops_version'] = Utility::get_version('xoops');

        if (!isset($_SESSION['bootstrap'])) {
            $theme_name   = isset($_SESSION['xoopsUserTheme']) ? $_SESSION['xoopsUserTheme'] : $xoopsConfig['theme_set'];
            $theme_config = self::loadThemeConfig((string) $theme_name);

            if ($theme_name == 'school2022') {
                $_SESSION['bootstrap'] = 5;
            } elseif ($theme_name == 'school2019') {
                $_SESSION['bootstrap'] = 4;
            } elseif ($theme_name == 'school2015' || $theme_name == 'school2014' || $theme_name == 'school2013') {
                $_SESSION['bootstrap'] = 3;
            } else {
                $theme_kind            = (string) ($theme_config['theme_kind'] ?? '');
                $_SESSION['bootstrap'] = strpos($theme_kind, 'bootstrap') !== false ? substr($theme_kind, -1) : 5;
            }

            $WebID = isset($_REQUEST['WebID']) ? (int) $_REQUEST['WebID'] : 0;
            if (!empty($WebID) and false !== mb_strpos($_SERVER['PHP_SELF'], 'modules/tad_web') and false !== mb_strpos($_SERVER['REQUEST_URI'], '?WebID=')) {
                $_SESSION['bootstrap'] = 5;
            }
        }

        if ($xoopsConfig['debug_mode'] == 1 || $xoopsConfig['debug_mode'] == 2) {
            error_reporting(E_ALL);
            ini_set('display_errors', $hideErrorMessages ? 0 : 1);
        } else {
            error_reporting(0);
            ini_set('display_errors', 0);
        }

        if ($xoopsTpl) {
            $xoopsTpl->assign('bootstrap', $_SESSION['bootstrap']);
        }
    }

    /**
     * 讀取佈景 *_setup.json；若檔案不存在、空檔、損毀或內容為空陣列，自動重新產生
     */
    private static function loadThemeConfig(string $theme_name): array
    {
        $theme_json_file = XOOPS_VAR_PATH . "/data/{$theme_name}_setup.json";
        $theme_config    = null;

        if (is_file($theme_json_file)) {
            $raw = @file_get_contents($theme_json_file);
            if (is_string($raw) && '' !== $raw) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded) && !empty($decoded)) {
                    $theme_config = $decoded;
                }
            }
        }

        if (null === $theme_config) {
            $rebuilt      = Tools::import_theme_json($theme_name);
            $theme_config = is_array($rebuilt) ? $rebuilt : [];
        }

        return $theme_config;
    }

    /**
     * 限制登入資料裡的權杖總數，避免連續開很多頁後突然被登出。
     *
     * 每開一頁都會產生數個權杖（登出連結、區塊與頁面上的表單），到期才清除。登入資料最多只能存 64 KB
     * （session 資料表的 sess_data 是 text），XOOPS 2.7.x 約 380 個權杖就會存滿；內容被截斷後，下一頁就變成未登入。
     * 最多保留 250 個；其他登入資料較多時再減少，讓合計約在 44 KB 內，其餘空間留給這一頁新增的資料。
     */
    private static function limitTokens(): void
    {
        $lists = [];
        foreach ($_SESSION ?? [] as $name => $tokens) {
            if (!is_array($tokens) || !str_ends_with((string) $name, '_SESSION')) {
                continue;
            }
            $first = reset($tokens);
            if (is_array($first) && isset($first['id'], $first['expire'])) {
                $lists[$name] = $tokens;
            }
        }
        $count = array_sum(array_map('count', $lists));
        if ($count <= 50) {
            return;
        }
        // 每個權杖約 171 位元組
        $other = strlen(serialize(array_diff_key($_SESSION, $lists)));
        $max   = max(50, min(250, intdiv(44000 - $other, 171)));
        if ($count <= $max) {
            return;
        }

        // 先清掉過期的；仍然太多時，各清單依比例保留最新的。每個清單至少留一個，因為有些模組會重複使用同一個權杖
        $lists = array_map(static fn($tokens) => array_filter($tokens, static fn($token) => ($token['expire'] ?? 0) >= time()), $lists);
        $rate  = $max / max($max, array_sum(array_map('count', $lists)));
        foreach ($lists as $name => $tokens) {
            $_SESSION[$name] = array_slice($tokens, -(int) ceil(count($tokens) * $rate));
        }
    }

    // 區塊在 addmeta 之前渲染，登出鈕要的 token 網址只能在這裡給（事件名含 theme_blocks，底線要保留）
    public static function eventCoreClassTheme_blocksRetrieveBlocks($args)
    {
        global $xoopsUser;
        if ($xoopsUser && is_object($args[1])) {
            $args[1]->assign('logout_url', Tools::logout_url());
        }
    }

    public static function eventCoreHeaderAddmeta($args)
    {
        global $xoopsConfig, $xoopsTpl, $xoopsDB, $xoTheme, $xoopsUser;

        // 共用佈景樣板（themes5_tpl、themes_common 的選單）用到 |substr；
        // Smarty 4 對未註冊的 PHP 函式當修飾器會出棄用通知，在此正式註冊（已註冊時略過）
        if (is_object($xoopsTpl) && method_exists($xoopsTpl, 'registerPlugin')) {
            try {
                $xoopsTpl->registerPlugin('modifier', 'substr', [Utility::class, 'smarty_substr']);
            } catch (\Throwable $e) {
                // 已由核心或其他模組註冊
            }
        }

        $theme_id           = 0;
        $theme_name         = isset($_SESSION['xoopsUserTheme']) ? $_SESSION['xoopsUserTheme'] : $xoopsConfig['theme_set'];
        $use_default_config = false;

        /****檢查是否開放註冊****/
        $sql            = 'SELECT `conf_value` FROM `' . $xoopsDB->prefix('config') . "` WHERE `conf_name` = 'allow_register'";
        $result         = $xoopsDB->query($sql);
        $allow_register = $xoopsDB->fetchRow($result)[0] ?? null;
        $xoopsTpl->assign('allow_register', $allow_register);

        /****檢查是否有廣播檔（會放到左區塊最上方）****/
        if (file_exists(XOOPS_ROOT_PATH . "/modules/tadtools/broadcast.php")) {
            // 每頁都對自己發 HTTP（broadcast.php 又會再抓外部網址）太耗時，結果快取 10 分鐘；取得失敗也快取，避免一直重試
            xoops_load('XoopsCache');
            $cached = \XoopsCache::read('tadtools_broadcast');
            if (is_array($cached) && array_key_exists('data', $cached)) {
                $broadcast_arr = $cached['data'];
            } else {
                $all_broadcast = Utility::vita_get_url_content(XOOPS_URL . "/modules/tadtools/broadcast.php");
                $broadcast_arr = $all_broadcast ? json_decode($all_broadcast, true) : null;
                $broadcast_arr = is_array($broadcast_arr) ? $broadcast_arr : [];
                \XoopsCache::write('tadtools_broadcast', ['data' => $broadcast_arr], 600);
            }
            $xoopsTpl->assign('all_broadcast', $broadcast_arr);
        }

        // themes_common/meta.tpl 會用到
        $http = 'https://';
        if (!empty($_SERVER['HTTPS'])) {
            $http = ($_SERVER['HTTPS'] === 'on') ? 'https://' : 'http://';
        }
        $url = $http . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
        $xoopsTpl->assign('now_url', $url);

        // 導覽列的模組管理圖示會用到：目前模組沒有後台時改連到系統後台
        $module_hasadmin = true;
        if (isset($GLOBALS['xoopsModule']) && is_object($GLOBALS['xoopsModule'])) {
            $module_hasadmin = (bool) $GLOBALS['xoopsModule']->getVar('hasadmin');
        }
        $xoopsTpl->assign('tad_module_hasadmin', $module_hasadmin);

        $theme_name   = isset($_SESSION['xoopsUserTheme']) ? $_SESSION['xoopsUserTheme'] : $xoopsConfig['theme_set'];
        $theme_config = self::loadThemeConfig((string) $theme_name);

        foreach ($theme_config as $key => $value) {
            $xoopsTpl->assign($key, $value);
        }

        $WebID = isset($_REQUEST['WebID']) ? (int) $_REQUEST['WebID'] : 0;
        if (!empty($WebID) and false !== mb_strpos($_SERVER['PHP_SELF'], 'modules/tad_web') and false !== mb_strpos($_SERVER['REQUEST_URI'], '?WebID=')) {
            $_SESSION['bootstrap'] = 5;
        } else {
            if ($theme_name == 'school2022') {
                $_SESSION['bootstrap'] = 5;
            } elseif ($theme_name == 'school2019') {
                $_SESSION['bootstrap'] = 4;
            } elseif ($theme_name == 'school2015' || $theme_name == 'school2014' || $theme_name == 'school2013') {
                $_SESSION['bootstrap'] = 3;
            } else {
                $theme_kind            = (string) ($theme_config['theme_kind'] ?? '');
                $_SESSION['bootstrap'] = strpos($theme_kind, 'bootstrap') !== false ? substr($theme_kind, -1) : 5;
            }

        }
        $xoopsTpl->assign('bootstrap', $_SESSION['bootstrap']);

        if ($xoTheme) {
            if (!isset($_SESSION['xoops_version'])) {
                $_SESSION['xoops_version'] = Utility::get_version('xoops');
            }
            $xoopsTpl->assign('xoops_version', $_SESSION['xoops_version']);
            $xoTheme->addScript('browse.php?Frameworks/jquery/jquery.js');

            $TadToolsConfig = Utility::getXoopsModuleConfig('tadtools');

            if ($TadToolsConfig['jquery_migrate']) {
                // Migrate 3.x 只支援 jQuery 3、4.x 只支援 jQuery 4，依核心內附的 jQuery 版本選用
                $migrate_js = Utility::get_core_jquery_major() >= 4 ? 'jquery-migrate-4.0.2.js' : 'jquery-migrate-3.6.0.js';
                $xoTheme->addScript("modules/tadtools/jquery/{$migrate_js}");
            } else {
                // jQuery 4 移除了 $.isFunction，核心顯示提示訊息的 jGrowl 仍會用到，不補上的話提示都不會出現
                $xoTheme->addScript('', ['type' => 'text/javascript'], 'jQuery.isFunction = jQuery.isFunction || function (obj) { return typeof obj === "function"; };');
            }

            $xoTheme->addStylesheet('modules/tadtools/jquery/themes/base/jquery.ui.all.css');
            // $xoTheme->addScript('modules/tadtools/jquery/ui/jquery-ui.js');
            $xoTheme->addScript('browse.php?Frameworks/jquery/plugins/jquery.ui.js');

            $xoTheme->addStylesheet('modules/tadtools/colorbox/colorbox.css');
            $xoTheme->addStylesheet('modules/tadtools/css/xoops.css?t=20260521');
            $xoTheme->addScript('modules/tadtools/colorbox/jquery.colorbox.js');
            $xoTheme->addStylesheet('modules/tadtools/css/fontawesome6/css/all.min.css');
            // $xoTheme->addStylesheet('media/font-awesome/css/font-awesome.min.css');
        }

        //製作主選單
        $main_menu = [];
        $i         = 0;
        $sql       = 'SELECT `mid`, `name`, `dirname` FROM `' . $xoopsDB->prefix('modules') . '` WHERE `isactive` = 1 AND `hasmain` = 1 AND `weight` != 0 ORDER BY `weight`';
        $result    = $xoopsDB->query($sql);

        while ($fetch_row = $xoopsDB->fetchRow($result)) {
            list($mid, $name, $dirname) = $fetch_row;
            $main_menu[$i]['id']        = $mid;
            $main_menu[$i]['title']     = $name;
            $main_menu[$i]['url']       = XOOPS_URL . "/modules/{$dirname}/";
            $main_menu[$i]['target']    = '_self';
            $main_menu[$i]['icon']      = 'fa-th-list';
            $main_menu[$i]['img']       = '';
            $i++;
        }
        $xoopsTpl->assign('main_menu_var', $main_menu);
        Utility::test($main_menu, 'main_menu', 'dd');

        //製作管理選單
        $moduleHandler   = xoops_getHandler('module');
        $TadBlocksModule = $moduleHandler->getByDirname("tad_blocks");
        $TadBlocksMid    = ($TadBlocksModule) ? $TadBlocksModule->mid() : 0;
        $TadThemesModule = $moduleHandler->getByDirname("tad_themes");
        $TadThemesMid    = ($TadThemesModule) ? $TadThemesModule->mid() : 0;

        $sql    = 'SELECT `conf_value` FROM `' . $xoopsDB->prefix('config') . "` WHERE `conf_title` = '_MD_AM_DEBUGMODE'";
        $result = $xoopsDB->query($sql) or redirect_header($_SERVER['PHP_SELF'], 3, $xoopsDB->error());
        $debug  = $xoopsDB->fetchRow($result)[0] ?? null;
        if ($debug == 0) {
            $debug = 1;
        } else {
            $debug = 0;
        }
        $xoopsTpl->assign('debug', $debug);

        xoops_loadLanguage('main', 'tadtools');

        $admin_menu[] = ['title' => _TAD_TF_USER_ADMIN, 'url' => XOOPS_URL . '/admin.php', 'icon' => 'fa-lock', 'target' => '_self'];
        $admin_menu[] = ['title' => _TAD_TF_SYSTEM_CONFIG, 'url' => XOOPS_URL . '/modules/system/admin.php?fct=preferences&op=show&confcat_id=1', 'icon' => 'fa-cog', 'target' => '_blank'];
        $admin_menu[] = ['title' => _TAD_TF_SYSTEM_MODADM, 'url' => XOOPS_URL . '/modules/tad_adm/admin/main.php', 'icon' => 'fa-wrench', 'target' => '_blank'];
        $admin_menu[] = ['title' => _TAD_TF_SYSTEM_DBADM, 'url' => XOOPS_URL . '/modules/tad_adm/pma.php?server=' . XOOPS_DB_HOST . '&db=' . XOOPS_DB_NAME, 'icon' => 'fa-database', 'target' => '_blank'];
        if ($TadThemesMid) {
            $admin_menu[] = ['title' => _TAD_TF_THEME_ADMIN, 'url' => XOOPS_URL . '/modules/tad_themes/admin/main.php', 'icon' => 'fa-list-alt', 'target' => '_blank'];
        }
        if ($debug == '1') {
            $admin_menu[] = ['title' => _TAD_TF_THEME_DEBUG, 'url' => XOOPS_URL . "/modules/tadtools/themes_common/tools/debug.php?op=debug&v={$debug}", 'icon' => 'fa-warning', 'target' => '_self'];
        } else {
            $admin_menu[] = ['title' => _TAD_TF_THEME_UNDEBUG, 'url' => XOOPS_URL . "/modules/tadtools/themes_common/tools/debug.php?op=debug&v={$debug}", 'icon' => 'fa-warning', 'target' => '_self'];
        }
        $admin_menu[] = ['title' => _TAD_TF_USER_BLOCK, 'url' => XOOPS_URL . '/modules/system/admin.php?fct=blocksadmin&op=list&filter=1&selgen=-1&selmod=-2&selgrp=-1&selvis=1', 'icon' => 'fa-th', 'target' => '_blank'];
        if ($TadBlocksMid) {
            $admin_menu[] = ['title' => _TAD_TF_USER_TAD_BLOCK, 'url' => XOOPS_URL . '/modules/tad_blocks/blocks.php', 'icon' => 'fa-cubes', 'target' => '_blank'];
        } else {
            $admin_menu[] = ['title' => _TAD_TF_USER_TAD_BLOCK, 'url' => XOOPS_URL . '/modules/tad_adm/admin/main.php#modTab2', 'icon' => 'fa-cubes', 'target' => '_blank'];
        }

        $xoopsTpl->assign('admin_menu_var', $admin_menu);

        //製作使用者選單
        $uid               = $xoopsUser ? $xoopsUser->uid() : 0;
        $sql               = 'SELECT COUNT(*) FROM `' . $xoopsDB->prefix('priv_msgs') . "` WHERE `to_userid` = $uid AND `read_msg`=0 GROUP BY `to_userid`";
        $result            = $xoopsDB->query($sql);
        $xoops_inbox_count = $xoopsDB->fetchRow($result)[0] ?? null;

        if ($xoops_inbox_count) {
            $user_menu[] = ['title' => sprintf(_TAD_TF_USER_NEWMSG, $xoops_inbox_count), 'url' => XOOPS_URL . '/viewpmsg.php', 'icon' => 'fa-envelope', 'target' => '_self'];
        } else {
            $user_menu[] = ['title' => _TAD_TF_USER_MSG, 'url' => XOOPS_URL . '/viewpmsg.php', 'icon' => 'fa-envelope', 'target' => '_self'];
        }
        $user_menu[] = ['title' => _TAD_TF_USER_NOTICE, 'url' => XOOPS_URL . '/notifications.php', 'icon' => 'fa-bell', 'target' => '_self'];
        $user_menu[] = ['title' => _TAD_TF_USER_PROFILE, 'url' => XOOPS_URL . '/user.php', 'icon' => 'fa-user', 'target' => '_self'];
        $user_menu[] = ['title' => _TAD_TF_USER_EXIT, 'url' => $xoopsUser ? Tools::logout_url() : XOOPS_URL . '/user.php?op=logout', 'icon' => 'fa-share', 'target' => '_self'];

        $xoopsTpl->assign('user_menu_var', $user_menu);

        // 自訂選單
        $my_menu           = Tools::get_theme_menu_items(0, $theme_config['menu_var_kind'] ?? '', true);
        $i                 = sizeof($my_menu);
        $SchoolXoopsModule = $moduleHandler->getByDirname("school");
        $def_mod_menu      = ($SchoolXoopsModule && $SchoolXoopsModule->getVar('isactive') == 1) ? Tools::get_module_menu_item($i, 'school') : [];
        $i++;
        $mod_menu = Tools::get_module_menu_item($i);
        if ($SchoolXoopsModule && $SchoolXoopsModule->getVar('isactive') == 1) {
            SchoolTools::get_session();
        }

        $my_menu = array_merge((Array) $my_menu, (Array) $def_mod_menu, (Array) $mod_menu);
        // }
        $xoopsTpl->assign('menu_var', $my_menu);
        Utility::test($my_menu, 'my_menu', 'dd');

        // navbar.tpl 會用到
        if ($xoopsUser && $xoopsUser->isAdmin()) {
            if (file_exists(XOOPS_VAR_PATH . "/data/install_chk.php")) {
                $xoopsTpl->assign('install_chk', true);
                unlink(XOOPS_VAR_PATH . "/data/install_chk.php");
            }
        }

        // menu_login.tpl 會用到
        if (!$xoopsUser) {
            if ($theme_config['openid_login'] == '1' || $theme_config['openid_login'] == '2') {
                $configHandler = xoops_gethandler('config');

                $TadLoginXoopsModule = $moduleHandler->getByDirname("tad_login");
                $TnLoginXoopsModule  = $moduleHandler->getByDirname("tn_login");

                if ($TadLoginXoopsModule && $TadLoginXoopsModule->getVar('isactive') == 1) {
                    require_once XOOPS_ROOT_PATH . "/modules/tad_login/language/{$xoopsConfig['language']}/county.php";

                    $modConfig = $configHandler->getConfigsByCat(0, $TadLoginXoopsModule->getVar('mid'));

                    $tad_login['line']   = in_array('line', $modConfig['auth_method']) ? Tools::tad_login('line', 'return') : '';
                    $tad_login['google'] = in_array('google', $modConfig['auth_method']) ? Tools::tad_login('google', 'return') : '';

                    $auth_method = $modConfig['auth_method'];
                    $i           = 0;

                    if ($_SESSION['xoops_version'] < 20511 && !class_exists('XoopsModules\Tad_login\Tools')) {
                        require_once XOOPS_ROOT_PATH . "/modules/tad_login/oidc.php";
                    } else {
                        $all_oidc  = TadLoginTools::$all_oidc;
                        $all_oidc2 = TadLoginTools::$all_oidc2;
                    }
                    $oidc_array  = array_keys($all_oidc);
                    $oidc_array2 = array_keys($all_oidc2);
                    foreach ($auth_method as $method) {

                        if (strpos($method, '_oidc') !== false) {
                            $login_method = str_replace('_oidc', '', $method);
                        } else {
                            $login_method = $method;
                        }

                        $method_const = "_" . strtoupper($login_method);

                        if ($method == "google") {
                            $tlogin[$i]['link'] = $tad_login['google'];
                            $tlogin[$i]['text'] = sprintf(_TAD_LOGIN_BY, constant($method_const));
                        } elseif ($method == "line") {
                            $tlogin[$i]['link'] = $tad_login['line'];
                            $tlogin[$i]['text'] = sprintf(_TAD_LOGIN_BY, constant($method_const));
                        } else {
                            $tlogin[$i]['link'] = XOOPS_URL . "/modules/tad_login/index.php?login&op={$method}";
                            $tlogin[$i]['text'] = sprintf(_TAD_LOGIN_BY, constant($method_const));
                        }

                        if (isset($oidc_array) && is_array($oidc_array) && in_array($method, $oidc_array)) {
                            $tlogin[$i]['img']  = XOOPS_URL . "/modules/tad_login/images/oidc/" . $all_oidc[$method]['tail'] . ".png";
                            $tlogin[$i]['text'] = sprintf(_TAD_LOGIN_BY, constant('_' . strtoupper($all_oidc[$method]['tail'])) . _TADLOGIN_OIDC);
                        } elseif (isset($oidc_array2) && is_array($oidc_array2) && in_array($method, $oidc_array2)) {
                            $tlogin[$i]['img']  = XOOPS_URL . "/modules/tad_login/images/{$method}.png";
                            $tlogin[$i]['text'] = sprintf(_TAD_LOGIN_BY, constant('_' . strtoupper($all_oidc2[$method]['tail'])) . _TADLOGIN_LDAP);
                        } else {
                            $tlogin[$i]['img']  = XOOPS_URL . "/modules/tad_login/images/{$method}.png";
                            $tlogin[$i]['text'] = sprintf(_TAD_LOGIN_BY, constant($method_const) . ' OpenID ');
                        }

                        $i++;
                    }
                    $xoopsTpl->assign('tlogin', $tlogin);
                } elseif ($TnLoginXoopsModule && $TnLoginXoopsModule->getVar('isactive') == 1) {
                    require_once XOOPS_ROOT_PATH . "/modules/tn_login/function.php";
                    $tlogin[0]['link']     = XOOPS_URL . "/modules/tn_login/index.php";
                    $tlogin[0]['img']      = XOOPS_URL . "/modules/tn_login/images/login_logo.png";
                    $tlogin[0]['text']     = '由南資 OpenID 認證登入';
                    $tlogin[0]['tn_login'] = true;

                    $xoopsTpl->assign('tlogin', $tlogin);
                }
            }
        }
    }

    public static function eventCoreFooterStart($args)
    {
        global $xoopsConfig, $xoopsDB, $xoTheme, $xoopsTpl;

        if (!isset($xoTheme)) {
            $xoTheme = $GLOBALS['xoTheme'];
        }

        $theme_set = isset($_SESSION['xoopsUserTheme']) ? $_SESSION['xoopsUserTheme'] : $xoopsConfig['theme_set'];

        if (!isset($_SESSION['old_theme_set'])) {
            $_SESSION['old_theme_set'] = $theme_set;
        }

        $_SESSION['old_theme_set'] = $theme_set;

        if (isset($_SESSION['theme_kind'])) {
        } else {
            $sql                                                                    = 'SELECT `tt_theme`,`tt_use_bootstrap`,`tt_bootstrap_color`,`tt_theme_kind` FROM `' . $xoopsDB->prefix('tadtools_setup') . '` WHERE `tt_theme` = ?';
            $result                                                                 = Utility::query($sql, 's', [(string) $theme_set]);
            list($tt_theme, $tt_use_bootstrap, $tt_bootstrap_color, $tt_theme_kind) = $xoopsDB->fetchRow($result) ?: [null, null, null, null];
            if (empty($tt_theme_kind)) {
                if (\XoopsModules\Tadtools\ThemeConfig::hasConfig((string) $theme_set)) {
                    $theme_cfg  = \XoopsModules\Tadtools\ThemeConfig::loadConfig((string) $theme_set);
                    $theme_kind = '' !== $theme_cfg['theme_kind'] ? $theme_cfg['theme_kind'] : null;
                    if (isset($theme_kind)) {
                        $tt_theme_kind      = $theme_kind;
                        $tt_use_bootstrap   = 'html' === $theme_kind ? 1 : 0;
                        $tt_bootstrap_color = 'bootstrap3';
                        if (empty($tt_theme)) {
                            $sql = 'INSERT INTO `' . $xoopsDB->prefix('tadtools_setup') . '` (`tt_theme`,`tt_use_bootstrap`,`tt_bootstrap_color`,`tt_theme_kind`) VALUES(?, ?, ?, ?)';
                            Utility::query($sql, 'ssss', [$theme_set, $tt_use_bootstrap, $tt_bootstrap_color, $tt_theme_kind]);
                        } else {
                            $sql = 'UPDATE `' . $xoopsDB->prefix('tadtools_setup') . '` SET `tt_use_bootstrap`=?, `tt_bootstrap_color`=?, `tt_theme_kind`=? WHERE `tt_theme`=?';
                            Utility::query($sql, 'ssss', [$tt_use_bootstrap, $tt_bootstrap_color, $tt_theme_kind, $theme_set]);
                        }
                    }
                } else {
                    $tt_theme_kind      = 'html';
                    $tt_use_bootstrap   = 1;
                    $tt_bootstrap_color = 'bootstrap5';
                }
            }
            $_SESSION['theme_kind']                    = $tt_theme_kind;
            $_SESSION[$theme_set]['bootstrap_version'] = $tt_theme_kind;
        }

        if ($xoopsTpl) {
            $xoopsTpl->assign('bootstrap_version', $_SESSION['bootstrap']);
        }

        if ($xoTheme and isset($tt_use_bootstrap) and $tt_use_bootstrap == 1) {
            if (strpos($tt_bootstrap_color, '/') === false) {
                $xoTheme->addStylesheet(XOOPS_URL . "/modules/tadtools/$tt_bootstrap_color/css/bootstrap.css");
            } else {
                $c = explode('/', $tt_bootstrap_color);

                $xoTheme->addStylesheet(XOOPS_URL . "/modules/tadtools/{$c[0]}/css/bootstrap.css");
                $xoTheme->addStylesheet(XOOPS_URL . "/modules/tadtools/{$tt_bootstrap_color}/bootstrap.min.css");
            }
        }
    }

    // to add PSR-4 autoloader

    /**
     * @param $args
     */
    public static function eventCoreIncludeCommonEnd($args)
    {
        require __DIR__ . '/autoloader.php';
    }
}
