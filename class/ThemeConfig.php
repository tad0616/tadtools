<?php

namespace XoopsModules\Tadtools;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 佈景設定檔（config.json / config2_*.json / style.json）共用載入器
 *
 * 優先讀取純資料 JSON Schema，找不到時自動 fallback 舊版 config*.php，
 * 讓新舊佈景與新舊風格檔皆能平滑過渡。
 */
class ThemeConfig
{
    public const CONFIG_JSON_FILE = 'config.json';
    public const STYLE_JSON_FILE  = 'style.json';

    /** @var string[] 可由 style.json 覆寫的區塊外觀欄位 */
    private const BLOCK_FIELDS = [
        'block_config',
        'bt_text',
        'bt_text_padding',
        'bt_text_size',
        'bt_bg_color',
        'bt_bg_img',
        'bt_bg_repeat',
        'bt_radius',
        'block_style',
        'block_title_style',
        'block_content_style',
    ];

    /**
     * 檢查並淨化佈景目錄名稱（確認佈景目錄存在）
     */
    public static function safeThemeName(string $theme_name): string
    {
        $theme_name = trim($theme_name);
        if ('' === $theme_name || '.' === $theme_name[0] || false !== strpos($theme_name, '..')) {
            return '';
        }
        if (!mb_check_encoding($theme_name, 'UTF-8') || mb_strlen($theme_name) > 100 || preg_match('/[\/\\\\:*?"<>|\x00-\x1F\x7F]/u', $theme_name)) {
            return '';
        }
        if (!is_dir(XOOPS_ROOT_PATH . "/themes/{$theme_name}")) {
            return '';
        }

        return $theme_name;
    }

    /**
     * 驗證 config2 檔名（不含副檔名）是否安全
     */
    public static function safeConfig2Name(string $config2_file): string
    {
        $config2_file = trim($config2_file);
        if (!preg_match('/^config2(?:_[a-z0-9_]+)?$/', $config2_file)) {
            return '';
        }

        return $config2_file;
    }

    /**
     * 載入佈景語系檔（確保 TF_* 語系常數已定義）
     */
    public static function loadThemeLanguage(string $theme_name): void
    {
        $theme_name = self::safeThemeName($theme_name);
        if ('' === $theme_name) {
            return;
        }
        $lang = (string) ($GLOBALS['xoopsConfig']['language'] ?? 'english');
        if ('' === $lang || '.' === $lang[0] || false !== strpos($lang, '..') || preg_match('/[\/\\\\:*?"<>|\x00-\x1F\x7F]/u', $lang)) {
            $lang = 'english';
        }
        $candidates = array_unique([$lang, 'english', 'tchinese_utf8']);
        foreach ($candidates as $candidate) {
            $lang_file = XOOPS_ROOT_PATH . "/themes/{$theme_name}/language/{$candidate}/main.php";
            if (is_file($lang_file)) {
                require_once $lang_file;

                return;
            }
        }
    }

    /**
     * 解析語系常數名稱或串接陣列（未定義常數時回傳原字串）
     */
    public static function resolveText(mixed $val): string
    {
        if (is_array($val)) {
            $parts = [];
            foreach ($val as $part) {
                $parts[] = self::resolveText($part);
            }

            return implode('', $parts);
        }
        if (is_string($val)) {
            if (preg_match('/^(_TF_|_THEME_|TF_|THEME_|_MA_|_MD_|_MI_|_TAD_)[A-Z0-9_]+$/', $val) && defined($val)) {
                return (string) constant($val);
            }

            return $val;
        }
        if (is_scalar($val)) {
            return (string) $val;
        }

        return '';
    }

    /**
     * 將 URL 中的 {XOOPS_URL} 佔位符替換為實際網站網址
     */
    public static function resolveUrl(string $val): string
    {
        return defined('XOOPS_URL') ? str_replace('{XOOPS_URL}', XOOPS_URL, $val) : $val;
    }

    /**
     * 取得 bg_file 共用選項（取代原本佈景內的 bg_config.php）
     *
     * @return array{repeat: array<string, string>, position: array<string, string>, size: array<string, string>}
     */
    public static function getBgFileOptions(): array
    {
        return [
            'repeat'   => [
                'repeat'    => self::constOrDefault('_TF_BG_REPEAT_NORMAL', 'repeat'),
                'repeat-x'  => self::constOrDefault('_TF_BG_REPEAT_X', 'repeat-x'),
                'repeat-y'  => self::constOrDefault('_TF_BG_REPEAT_Y', 'repeat-y'),
                'no-repeat' => self::constOrDefault('_TF_BG_NO_REPEAT', 'no-repeat'),
            ],
            'position' => [
                'left top'      => self::constOrDefault('_TF_BG_POSITION_LT', 'left top'),
                'left center'   => self::constOrDefault('_TF_BG_POSITION_LC', 'left center'),
                'left bottom'   => self::constOrDefault('_TF_BG_POSITION_LB', 'left bottom'),
                'right top'     => self::constOrDefault('_TF_BG_POSITION_RT', 'right top'),
                'right center'  => self::constOrDefault('_TF_BG_POSITION_RC', 'right center'),
                'right bottom'  => self::constOrDefault('_TF_BG_POSITION_RB', 'right bottom'),
                'center top'    => self::constOrDefault('_TF_BG_POSITION_CT', 'center top'),
                'center center' => self::constOrDefault('_TF_BG_POSITION_CC', 'center center'),
                'center bottom' => self::constOrDefault('_TF_BG_POSITION_CB', 'center bottom'),
            ],
            'size'     => [
                'auto'    => self::constOrDefault('_TF_BG_SIZE_NONE', 'auto'),
                'cover'   => self::constOrDefault('_TF_BG_SIZE_COVER', 'cover'),
                'contain' => self::constOrDefault('_TF_BG_SIZE_CONTAIN', 'contain'),
                '100%'    => self::constOrDefault('_TF_BG_SIZE_FULL', '100%'),
            ],
        ];
    }

    /**
     * 檢查佈景是否具備主設定檔（config.json 或 config.php）
     */
    public static function hasConfig(string $theme_name): bool
    {
        $theme_name = self::safeThemeName($theme_name);
        if ('' === $theme_name) {
            return false;
        }
        $base_dir = XOOPS_ROOT_PATH . "/themes/{$theme_name}";

        return is_file($base_dir . '/' . self::CONFIG_JSON_FILE) || is_file($base_dir . '/config.php');
    }

    /**
     * 讀取佈景主設定（優先 config.json，無則 fallback config.php）
     *
     * @return array{
     *   theme_change: int,
     *   theme_kind: string,
     *   theme_kind_arr: string,
     *   menu_var_kind: string,
     *   theme_color: string,
     *   theme_set_allowed: int,
     *   config_tabs: array<int, int>,
     *   config_enable: array<string, mixed>
     * }
     */
    public static function loadConfig(string $theme_name): array
    {
        $default = [
            'theme_change'      => 0,
            'theme_kind'        => '',
            'theme_kind_arr'    => '',
            'menu_var_kind'     => 'all',
            'theme_color'       => '',
            'theme_set_allowed' => 1,
            'config_tabs'       => [],
            'config_enable'     => [],
        ];

        $theme_name = self::safeThemeName($theme_name);
        if ('' === $theme_name) {
            return $default;
        }

        $base_dir  = XOOPS_ROOT_PATH . "/themes/{$theme_name}";
        $json_file = $base_dir . '/' . self::CONFIG_JSON_FILE;
        if (is_file($json_file)) {
            $decoded = self::decodeJsonFile($json_file);
            if (null !== $decoded) {
                return self::normalizeMainConfig($decoded);
            }
        }

        $php_file = $base_dir . '/config.php';
        if (is_file($php_file)) {
            return (static function (string $path): array {
                $theme_change      = 0;
                $theme_kind        = '';
                $theme_kind_arr    = '';
                $menu_var_kind     = 'all';
                $theme_color       = '';
                $theme_set_allowed = 1;
                $config_tabs       = [];
                $config_enable     = [];
                require $path;

                return [
                    'theme_change'      => (int) $theme_change,
                    'theme_kind'        => (string) $theme_kind,
                    'theme_kind_arr'    => (string) $theme_kind_arr,
                    'menu_var_kind'     => (string) $menu_var_kind,
                    'theme_color'       => (string) $theme_color,
                    'theme_set_allowed' => (int) $theme_set_allowed,
                    'config_tabs'       => is_array($config_tabs) ? $config_tabs : [],
                    'config_enable'     => is_array($config_enable) ? $config_enable : [],
                ];
            })($php_file);
        }

        return $default;
    }

    /**
     * 檢查佈景是否具備指定的 config2 設定檔（.json 或 .php）
     */
    public static function hasConfig2(string $theme_name, string $config2_file): bool
    {
        $theme_name   = self::safeThemeName($theme_name);
        $config2_file = self::safeConfig2Name($config2_file);
        if ('' === $theme_name || '' === $config2_file) {
            return false;
        }
        $base_dir = XOOPS_ROOT_PATH . "/themes/{$theme_name}";

        return is_file("{$base_dir}/{$config2_file}.json") || is_file("{$base_dir}/{$config2_file}.php");
    }

    /**
     * 讀取佈景額外設定 Schema（優先 config2_*.json，無則 fallback config2_*.php）
     *
     * @return array<int, array<string, mixed>>
     */
    public static function loadConfig2(string $theme_name, string $config2_file): array
    {
        $theme_name   = self::safeThemeName($theme_name);
        $config2_file = self::safeConfig2Name($config2_file);
        if ('' === $theme_name || '' === $config2_file) {
            return [];
        }

        self::loadThemeLanguage($theme_name);

        $base_dir  = XOOPS_ROOT_PATH . "/themes/{$theme_name}";
        $json_file = "{$base_dir}/{$config2_file}.json";
        if (is_file($json_file)) {
            $decoded = self::decodeJsonFile($json_file);
            if (null !== $decoded) {
                $fields = isset($decoded['fields']) && is_array($decoded['fields']) ? $decoded['fields'] : $decoded;

                return self::normalizeConfig2Fields($fields);
            }
        }

        $php_file = "{$base_dir}/{$config2_file}.php";
        if (is_file($php_file)) {
            $theme_config = (static function (string $path): array {
                $theme_config = [];
                require $path;

                return is_array($theme_config) ? $theme_config : [];
            })($php_file);

            $normalized = [];
            foreach ($theme_config as $item) {
                if (is_array($item) && !empty($item['name']) && !empty($item['type'])) {
                    $normalized[] = $item;
                }
            }

            return $normalized;
        }

        return [];
    }

    /**
     * 讀取並驗證指定目錄下的 style.json
     *
     * @return array<string, mixed>|null
     */
    public static function loadStyleJson(string $dir): ?array
    {
        $file = rtrim($dir, '/\\') . '/' . self::STYLE_JSON_FILE;
        if (!is_file($file) || !is_readable($file)) {
            return null;
        }
        $decoded = self::decodeJsonFile($file);
        if (null === $decoded) {
            return null;
        }
        $valid = (isset($decoded['theme']) && is_array($decoded['theme']))
            || (isset($decoded['config2']) && is_array($decoded['config2']))
            || (isset($decoded['schema_version']) && is_int($decoded['schema_version']));

        return $valid ? $decoded : null;
    }

    /**
     * 將 config.json 結構正規化為與舊版 config.php 相同的陣列格式（展開 positions）
     *
     * @param array<string, mixed> $decoded
     * @return array{
     *   theme_change: int,
     *   theme_kind: string,
     *   theme_kind_arr: string,
     *   menu_var_kind: string,
     *   theme_color: string,
     *   theme_set_allowed: int,
     *   config_tabs: array<int, int>,
     *   config_enable: array<string, mixed>
     * }
     */
    public static function normalizeMainConfig(array $decoded): array
    {
        $tabs = [];
        if (isset($decoded['config_tabs']) && is_array($decoded['config_tabs'])) {
            foreach ($decoded['config_tabs'] as $tab_key => $tab_val) {
                $k        = is_numeric($tab_key) ? (int) $tab_key : $tab_key;
                $tabs[$k] = (int) $tab_val;
            }
        }

        $enable = [];
        if (isset($decoded['config_enable']) && is_array($decoded['config_enable'])) {
            foreach ($decoded['config_enable'] as $field => $cfg) {
                if (!is_string($field) || !is_array($cfg)) {
                    continue;
                }
                $positions = null;
                if (isset($cfg['positions']) && is_array($cfg['positions'])) {
                    $positions = $cfg['positions'];
                    unset($cfg['positions']);
                }
                $enable[$field] = $cfg;
                if (null !== $positions) {
                    foreach ($positions as $pos => $pos_cfg) {
                        if (is_string($pos) && is_array($pos_cfg)) {
                            $enable[$field][$pos] = $pos_cfg;
                        }
                    }
                }
            }
        }

        return [
            'theme_change'      => (int) ($decoded['theme_change'] ?? 0),
            'theme_kind'        => (string) ($decoded['theme_kind'] ?? ''),
            'theme_kind_arr'    => (string) ($decoded['theme_kind_arr'] ?? ''),
            'menu_var_kind'     => (string) ($decoded['menu_var_kind'] ?? 'all'),
            'theme_color'       => (string) ($decoded['theme_color'] ?? ''),
            'theme_set_allowed' => (int) ($decoded['theme_set_allowed'] ?? 1),
            'config_tabs'       => $tabs,
            'config_enable'     => $enable,
        ];
    }

    /**
     * 解析 config2_*.json 的欄位清單（語系常數、bg_file 預設選項、{XOOPS_URL}）
     *
     * @param array<mixed> $fields
     * @return array<int, array<string, mixed>>
     */
    public static function normalizeConfig2Fields(array $fields): array
    {
        $normalized = [];
        foreach ($fields as $item) {
            if (!is_array($item) || empty($item['name']) || empty($item['type'])) {
                continue;
            }
            foreach (['text', 'desc', 'default', 'html_content_desc', 'fa_content_desc', 'menu_content_desc'] as $text_key) {
                if (array_key_exists($text_key, $item)) {
                    if ('default' === $text_key && !is_string($item[$text_key])) {
                        continue;
                    }
                    $item[$text_key] = self::resolveText($item[$text_key]);
                }
            }
            $preset = (string) ($item['options_preset'] ?? '');
            unset($item['options_preset']);
            if ('bg_file' === $preset || ('bg_file' === ($item['type'] ?? '') && !isset($item['options']))) {
                $item['options'] = self::getBgFileOptions();
            } elseif (isset($item['options']) && is_array($item['options'])) {
                $resolved_options = [];
                foreach ($item['options'] as $opt_key => $opt_val) {
                    $resolved_options[$opt_key] = is_array($opt_val)
                        ? array_map([self::class, 'resolveText'], $opt_val)
                        : self::resolveText($opt_val);
                }
                $item['options'] = $resolved_options;
            }
            if (isset($item['images']) && is_array($item['images'])) {
                $resolved_images = [];
                foreach ($item['images'] as $img_key => $img_val) {
                    $resolved_images[$img_key] = is_string($img_val) ? self::resolveUrl($img_val) : $img_val;
                }
                $item['images'] = $resolved_images;
            }
            $normalized[] = $item;
        }

        return $normalized;
    }

    /**
     * 將 style.json 的 theme 與 blocks 預設值套用至 $config_enable
     *
     * @param array<string, mixed> $config_enable
     * @param array<string, mixed> $style
     * @param string[]             $block_positions
     * @return array<string, mixed>
     */
    public static function applyStyleToConfigEnable(array $config_enable, array $style, array $block_positions = []): array
    {
        $theme_data = isset($style['theme']) && is_array($style['theme']) ? $style['theme'] : [];
        foreach ($theme_data as $key => $val) {
            if (!is_string($key) || 'theme_kind' === $key || (!is_scalar($val) && null !== $val)) {
                continue;
            }
            $config_enable[$key]['default'] = (string) ($val ?? '');
        }
        $blocks_data = isset($style['blocks']) && is_array($style['blocks']) ? $style['blocks'] : [];
        if (isset($blocks_data['default']) && is_array($blocks_data['default'])) {
            foreach (self::BLOCK_FIELDS as $col) {
                if (!array_key_exists($col, $blocks_data['default'])) {
                    continue;
                }
                $config_enable[$col]['default'] = (string) ($blocks_data['default'][$col] ?? '');
                if (array_key_exists('positions', $blocks_data)) {
                    foreach ($block_positions as $pos) {
                        unset($config_enable[$col][$pos]);
                    }
                }
            }
        }
        if (isset($blocks_data['positions']) && is_array($blocks_data['positions'])) {
            foreach ($blocks_data['positions'] as $pos => $pos_fields) {
                if (!is_string($pos) || !is_array($pos_fields)) {
                    continue;
                }
                foreach ($pos_fields as $col => $val) {
                    if (!in_array($col, self::BLOCK_FIELDS, true) || (!is_scalar($val) && null !== $val)) {
                        continue;
                    }
                    $config_enable[$col][$pos]['default'] = (string) ($val ?? '');
                }
            }
        }

        return $config_enable;
    }

    /**
     * 安全解碼 JSON 檔案
     *
     * @return array<mixed>|null
     */
    private static function decodeJsonFile(string $file): ?array
    {
        if (!is_readable($file)) {
            return null;
        }
        $raw = file_get_contents($file);
        if (false === $raw || '' === trim($raw)) {
            return null;
        }
        try {
            $decoded = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        return is_array($decoded) ? $decoded : null;
    }

    private static function constOrDefault(string $name, string $fallback): string
    {
        return defined($name) ? (string) constant($name) : $fallback;
    }
}
