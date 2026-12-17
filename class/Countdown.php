<?php

namespace XoopsModules\Tadtools;

use XoopsModules\Tadtools\Utility;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 倒數計時器（jQuery Time-To 外掛）
 * 產生完整、可獨立運作的 HTML 字串（含 CSS、JS 載入與初始化），
 * 可直接 echo，也可存入自訂區塊內容。
 */
class Countdown
{
    public $id = '';

    // 預設選項
    public $defaults = [
        'title'           => '',     // 計時器上方的標題文字（純文字）
        'label'           => '',     // 給螢幕報讀器的說明文字，未指定時以標題與日期組成
        'fontSize'        => 22,     // 數字大小（px）
        'captionSize'     => 12,     // 單位文字大小（px）
        'color'           => '',     // 數字顏色（#RGB 或 #RRGGBB），空字串則用外掛預設色
        'theme'           => 'black', // black 或 white
        'displayDays'     => 'auto', // 天數位數，auto 依剩餘天數自動計算
        'displayCaptions' => true,   // 是否顯示天、時、分、秒
        'lang'            => 'zh',   // zh 或 en
    ];

    //建構函數
    public function __construct($id = '')
    {
        $id       = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $id);
        $this->id = '' === $id ? 'tadtools_countdown_' . Utility::randStr(6, 'CHAR') : $id;
    }

    /**
     * 產生倒數計時器語法
     *
     * @param string $datetime 目標時間，接受 Y-m-d、Y-m-d H:i、Y-m-d\TH:i、Y-m-d H:i:s、Y/m/d、m/d/Y H:i:s 等
     * @param array  $options  見 $defaults
     * @return string 目標時間格式錯誤時傳回空字串
     */
    public function render($datetime = '', $options = [])
    {
        $target = self::parseDatetime($datetime);
        if (null === $target) {
            return '';
        }

        $opt = array_merge($this->defaults, is_array($options) ? $options : []);

        $font_size    = min(200, max(8, (int) $opt['fontSize']));
        $caption_size = min(100, max(0, (int) $opt['captionSize']));
        $theme        = in_array($opt['theme'], ['black', 'white'], true) ? $opt['theme'] : 'black';
        $lang         = in_array($opt['lang'], ['zh', 'en'], true) ? $opt['lang'] : 'zh';
        $color        = self::sanitizeColor($opt['color']);
        $title        = trim(strip_tags((string) $opt['title']));

        if ('auto' === $opt['displayDays']) {
            $days         = (int) floor(max(0, $target->getTimestamp() - time()) / 86400);
            $display_days = max(2, strlen((string) $days));
        } else {
            $display_days = min(5, max(0, (int) $opt['displayDays']));
        }

        $label = trim(strip_tags((string) $opt['label']));
        if ('' === $label) {
            $label = trim($title . ' ' . $target->format('Y-m-d H:i'));
        }

        $id      = $this->id;
        $css_url = XOOPS_URL . '/modules/tadtools/Countdown/timeTo.css';
        $js_url  = json_encode(XOOPS_URL . '/modules/tadtools/Countdown/jquery.time-to.js', JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);

        $js_options = json_encode([
            'displayDays'     => $display_days,
            'theme'           => $theme,
            'displayCaptions' => (bool) $opt['displayCaptions'],
            'fontSize'        => $font_size,
            'captionSize'     => $caption_size,
            'lang'            => $lang,
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        // 以本地時間建立 Date，避免 new Date('Y-m-d') 被當成 UTC 解析
        $js_date = sprintf(
            'new Date(%d, %d, %d, %d, %d, %d)',
            (int) $target->format('Y'),
            (int) $target->format('n') - 1,
            (int) $target->format('j'),
            (int) $target->format('G'),
            (int) $target->format('i'),
            (int) $target->format('s')
        );

        $html = "<link href='{$css_url}' rel='stylesheet' type='text/css'>\n";
        if ('' !== $color) {
            $html .= "<style>#{$id} ul li{color: {$color};}</style>\n";
        }
        $html .= "<div class='tadtools-countdown text-center'>\n";
        if ('' !== $title) {
            $html .= "    <div class='tadtools-countdown-title' style='font-size: 1.5em; margin-bottom: 10px;'>" . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . "</div>\n";
        }
        $html .= "    <span class='visually-hidden'>" . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . "</span>\n";
        $html .= "    <div id='{$id}' class='d-inline-block' aria-hidden='true'></div>\n";
        $html .= "</div>\n";
        $html .= "<script>
(function () {
    var tries = 0;
    function start() {
        var opt = {$js_options};
        opt.timeTo = {$js_date};
        jQuery('#{$id}').timeTo(opt);
    }
    function boot() {
        if (!window.jQuery) {
            if (++tries < 100) { setTimeout(boot, 100); }
            return;
        }
        if (jQuery.fn.timeTo) { start(); return; }
        var s = document.getElementById('tadtools-countdown-js');
        if (!s) {
            s = document.createElement('script');
            s.id = 'tadtools-countdown-js';
            s.src = {$js_url};
            document.head.appendChild(s);
        }
        s.addEventListener('load', start);
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
</script>\n";

        return $html;
    }

    // 解析目標時間，失敗傳回 null
    public static function parseDatetime($datetime = '')
    {
        $datetime = trim((string) $datetime);
        if ('' === $datetime) {
            return null;
        }
        $formats = [
            '!Y-m-d', 'Y-m-d H:i', 'Y-m-d\TH:i', 'Y-m-d H:i:s', 'Y-m-d\TH:i:s',
            '!Y/m/d', 'Y/m/d H:i', 'Y/m/d H:i:s',
            '!m/d/Y', 'm/d/Y H:i', 'm/d/Y H:i:s', // My97DatePicker 的 MM/dd/yyyy HH:mm:ss
        ];
        foreach ($formats as $format) {
            $dt     = \DateTime::createFromFormat($format, $datetime);
            $errors = \DateTime::getLastErrors();
            if ($dt && (false === $errors || (0 === $errors['warning_count'] && 0 === $errors['error_count']))) {
                return $dt;
            }
        }

        return null;
    }

    // 只接受 #RGB 或 #RRGGBB 色碼
    public static function sanitizeColor($color = '')
    {
        $color = trim((string) $color);

        return preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $color) ? $color : '';
    }
}

/*
use XoopsModules\Tadtools\Countdown;
$Countdown = new Countdown('my_countdown');
echo $Countdown->render('2027-01-20 00:00', [
    'title'    => '寒假倒數',
    'fontSize' => 22,
    'color'    => '#FFFFFF',
    'theme'    => 'black',
]);
 */
