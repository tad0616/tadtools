<?php

namespace XoopsModules\Tadtools;

use XoopsModules\Tadtools\Utility;

class ResponsiveSlides
{
    public $show_jquery;
    public $word_num;
    public $item = [];

    //建構函數
    public function __construct($word_num = 60, $show_jquery = true)
    {
        $this->word_num = $word_num;
        $this->show_jquery = $show_jquery;
    }

    public function add_content($sn = '', $title = '', $content = '', $image = '', $date = '', $url = '', $width = '', $height = '', $target = '')
    {
        $this->item[$sn]['title'] = $title;
        $this->item[$sn]['content'] = $content;
        $this->item[$sn]['image'] = $image;
        $this->item[$sn]['date'] = $date;
        $this->item[$sn]['url'] = $url;
        $this->item[$sn]['width'] = $width;
        $this->item[$sn]['target'] = $target;
    }

    //產生語法
    public function render($id = '', $margin_top = 0, $timeout = 5000, $show_nav = 1)
    {
        global $xoTheme;

        $randStr = Utility::randStr(6, 'CHAR');
        // id 只允許英數、底線與連字號
        $id = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $id) . $randStr;
        $margin_top = (int) $margin_top;

        $utf8_word_num = $this->word_num * 3;
        if (empty($utf8_word_num)) {
            $utf8_word_num = 90;
        }

        Utility::get_jquery();

        $all = $nav = '';
        $i = 1;
        foreach ($this->item as $sn => $item_content) {
            $title = $this->text_html($item_content['title'], 180);
            $content = $this->text_html($item_content['content'], $utf8_word_num);

            $pi = ($i % 2) ? '1' : '2';
            $image = $this->url_html($item_content['image']);
            if ('' === $image) {
                $image = XOOPS_URL . "/modules/tadtools/ResponsiveSlides/images/demo{$pi}.jpg";
            }
            $item_content['url'] = $this->url_html($item_content['url']);
            $item_content['target'] = $this->target_html($item_content['target']);

            $content_div = $content ? "<div style='font-size:1em;'>{$content}</div>" : '';
            $caption = ($content or $title) ? "
            <div class='caption'>
                <div style='font-size:1.2em;color:yellow;font-weight:bold;'>{$title}</div>
                {$content_div}
            </div>
            <div class='caption_txt'>
                <div style='font-size:1.2em;color:yellow;font-weight:bold;'>{$title}</div>
                {$content_div}
            </div>" : '';

            $alt = empty($title) ? 'slider image ' . htmlspecialchars((string) $sn, ENT_QUOTES, 'UTF-8') : $title;
            $caption_link = $caption ? "<a href='{$item_content['url']}' {$item_content['target']}>$caption</a>" : '';
            $all .= "
                <li>
                    <a href='{$item_content['url']}' {$item_content['target']}><img src='$image' alt='{$alt}'></a>
                    $caption_link
                </li>
            ";

            $nav .= "<li><span>{$i}</span></li>";
            $i++;
        }

        // $main = "";
        // if ($xoTheme) {
        //     $xoTheme->addStylesheet('modules/tadtools/ResponsiveSlides/reset.css');
        //     $xoTheme->addStylesheet('modules/tadtools/ResponsiveSlides/responsiveslides.css');
        //     $xoTheme->addScript('modules/tadtools/ResponsiveSlides/responsiveslides.js');
        //     $xoTheme->addScript('', null, "
        //         \$(document).ready(function(){
        //             \$('#{$id}').responsiveSlides({
        //                 auto: true,
        //                 pager: false,
        //                 nav: true,
        //                 speed: 800,
        //                 pause: true,
        //                 pauseControls: true,
        //                 namespace: 'callbacks'
        //             });
        //         });
        //     ");

        // } else {
        $timeout = (int) $timeout;
        if (empty($timeout)) {
            $timeout = 5000;
        }
        if ($show_nav == '' or is_null($show_nav)) {
            $show_nav = 1;
        }
        $show_nav = (int) $show_nav;

        $main = "
            <link rel='stylesheet' type='text/css' href='" . XOOPS_URL . "/modules/tadtools/ResponsiveSlides/reset.css' >
            <link rel='stylesheet' type='text/css' href='" . XOOPS_URL . "/modules/tadtools/ResponsiveSlides/responsiveslides.css' >
            <script language='javascript' type='text/javascript' src='" . XOOPS_URL . "/modules/tadtools/ResponsiveSlides/responsiveslides.js'></script>

            <script type='text/javascript'>
                $(document).ready( function(){
                    jQuery('#{$id}').responsiveSlides({
                        auto: true,
                        pager: false,
                        nav: $show_nav,
                        timeout: $timeout,
                        pause: true,
                        pauseControls: true,
                        namespace: 'callbacks'
                    });
                });
            </script>
            ";
        // }

        $main .= "
        <div class='callbacks'>
            <ul class='rslides' id='{$id}' style='margin-top: {$margin_top}px;'>
                $all
            </ul>
        </div>
        <div class=\"clearfix\"></div>
        ";

        return $main;
    }

    // 文字：去除標籤後截字並跳脫（已跳脫過的文字先還原，避免重複跳脫）
    private function text_html($text, $length)
    {
        $text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = xoops_substr($text, 0, $length);

        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }

    // 網址：擋掉 javascript:、vbscript:、data: 等協定並跳脫，不合格回傳空字串
    private function url_html($url)
    {
        $url = trim(html_entity_decode((string) $url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ('' === $url) {
            return '';
        }
        $scheme_check = preg_replace('/[\x00-\x20]+/', '', $url);
        if (preg_match('/^(javascript|vbscript|data):/i', $scheme_check)) {
            return '';
        }

        return htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
    }

    // 開啟方式：相容傳入 "target='_blank'" 或 "_blank"，只接受標準值
    private function target_html($target)
    {
        if (preg_match('/(?<![A-Za-z0-9])(_blank|_self|_parent|_top)(?![A-Za-z0-9])/', (string) $target, $m)) {
            return "target='{$m[1]}'";
        }

        return '';
    }
}
/*
use XoopsModules\Tadtools\ResponsiveSlides;

$ResponsiveSlides = new ResponsiveSlides($字數);
$ResponsiveSlides->add_content($編號, $標題, $內容, $圖片, $日期, $連結);
$ResponsiveSlides->render();
 */
