<?php

namespace XoopsModules\Tadtools;

use XoopsModules\Tadtools\Utility;

class LofSliderNews
{
    public $show_jquery;
    public $width;
    public $height;
    public $word_num;
    public $item = [];

    //建構函數
    public function __construct($width = '725', $height = '300', $word_num = 60, $show_jquery = true)
    {
        // 寬高會輸出到 style 與 JavaScript，一律轉成整數
        $this->width = (int) $width > 0 ? (int) $width : 725;
        $this->height = (int) $height > 0 ? (int) $height : 300;
        $this->word_num = (int) $word_num;
        $this->show_jquery = $show_jquery;
    }

    public function add_content($sn = '', $title = '', $content = '', $image = '', $date = '', $url = '')
    {
        $this->item[$sn]['title'] = $title;
        $this->item[$sn]['content'] = $content;
        $this->item[$sn]['image'] = $image;
        $this->item[$sn]['date'] = $date;
        $this->item[$sn]['url'] = $url;
    }

    //產生語法
    public function render()
    {
        global $xoTheme;

        $randStr = Utility::randStr();
        $utf8_word_num = $this->word_num * 3;
        if (empty($utf8_word_num)) {
            $utf8_word_num = 90;
        }

        $jquery = ($this->show_jquery) ? Utility::get_jquery() : '';

        $all = $nav = '';
        $i = 1;

        if ($xoTheme) {
            $xoTheme->addStylesheet('modules/tadtools/lofslidernews/css/reset.css');
            $xoTheme->addStylesheet('modules/tadtools/lofslidernews/css/style.css');
            $xoTheme->addScript('modules/tadtools/lofslidernews/js/script.js');

            $xoTheme->addScript('', null, "
                (function(\$){
                \$(document).ready(function(){
                    var buttons = { previous:$('#jslidernews_{$randStr} .button-previous') ,
                    next:$('#jslidernews_{$randStr} .button-next') };
                    \$obj = \$('#jslidernews_{$randStr}').lofJSidernews( {
                        interval : 6000,
                        easing      : 'easeInOutQuad',
                        duration    : 1600,
                        auto      : true,
                        maxItemDisplay  : 5,
                        startItem:$i,
                        navPosition     : 'horizontal', // horizontal
                        navigatorHeight : null,
                        navigatorWidth  : null,
                        mainWidth:{$this->width},
                        buttons:buttons} );
                });
                })(jQuery);
            ");
            $main = '';
        } else {
            $main = "
            <link rel='stylesheet' type='text/css' href='" . XOOPS_URL . "/modules/tadtools/lofslidernews/css/reset.css' >
            <link rel='stylesheet' type='text/css' href='" . XOOPS_URL . "/modules/tadtools/lofslidernews/css/style.css' >
            $jquery
            <script language='javascript' type='text/javascript' src='" . XOOPS_URL . "/modules/tadtools/lofslidernews/js/script.js'></script>

            <script type='text/javascript'>
            $(document).ready( function(){
                var buttons = { previous:$('#jslidernews_{$randStr} .button-previous') ,
                    next:$('#jslidernews_{$randStr} .button-next') };
                    \$obj = \$('#jslidernews_{$randStr}').lofJSidernews( {
                    interval : 6000,
                    easing      : 'easeInOutQuad',
                    duration    : 1600,
                    auto      : true,
                    maxItemDisplay  : 5,
                    startItem:$i,
                    navPosition     : 'horizontal', // horizontal
                    navigatorHeight : null,
                    navigatorWidth  : null,
                    mainWidth:{$this->width},
                    buttons:buttons} );
                });
            </script>
            ";
        }

        foreach ($this->item as $sn => $item_content) {
            //避免截掉半個中文字
            // 避免截掉半個中文字，並跳脫輸出
            $title = $this->text_html($item_content['title'], 45);
            $full_title = $this->text_html($item_content['title'], 255);
            $content = $this->text_html($item_content['content'], $utf8_word_num);
            $url = $this->url_html($item_content['url']);

            $pi = ($i % 2) ? '1' : '2';
            $image = $this->url_html($item_content['image'], true);
            if ('' === $image) {
                $image = XOOPS_URL . "/modules/tadtools/lofslidernews/images/demo{$pi}.jpg";
            }

            $all .= "
            <li>
                <div style='background:#000000 url(&quot;{$image}&quot;) no-repeat scroll center top; width:{$this->width}px; height:{$this->height}px;'>
                <a href='{$url}'><img src='" . XOOPS_URL . "/modules/tadtools/lofslidernews/images/blank.gif' title='{$full_title}' alt='{$full_title}' style='width:{$this->width}px; height:{$this->height}px;'></a>
                </div>
                <div class='slider-description'>
                    <div class='slider-meta'><a target='_parent' title='{$full_title}' href='{$url}'>{$title}</a></div>
                    <div class='slider-content'>
                    $content
                    <a class='readmore' href='{$url}'>more...</a>
                    </div>
                </div>
            </li>
        ";

            $nav .= "<li><span>{$i}</span></li>";
            $i++;
        }

        $main .= "
        <div id='jslidernews_{$randStr}' class='lof-slidecontent' style='width:{$this->width}px; height:{$this->height}px;'>
            <div class='preload'><div></div></div>
            <div class='button-previous'>Previous</div>
            <div class='button-next'>Next</div>
                <div class='main-slider-content' style='width:{$this->width}px; height:{$this->height}px;'>
                    <ul class='sliders-wrap-inner'>
                    $all
                    </ul>
                </div>
                <div class='navigator-content'>
                    <div class='button-control'><span></span></div>
                    <div class='navigator-wrapper'>
                        <ul class='navigator-wrap-inner'>
                        $nav
                        </ul>
                    </div>
                </div>
        </div>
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
    // $for_css 為 true 時，另將會跳出 CSS url("...") 的字元編碼
    private function url_html($url, $for_css = false)
    {
        $url = trim(html_entity_decode((string) $url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ('' === $url) {
            return '';
        }
        $scheme_check = preg_replace('/[\x00-\x20]+/', '', $url);
        if (preg_match('/^(javascript|vbscript|data):/i', $scheme_check)) {
            return '';
        }
        if ($for_css) {
            $url = strtr($url, ['"' => '%22', "'" => '%27', '\\' => '%5C', '(' => '%28', ')' => '%29', "\r" => '', "\n" => '', "\t" => '']);
        }

        return htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
    }
}
/*
use XoopsModules\Tadtools\LofSliderNews;

$LofSliderNews = new LofSliderNews($width = '725', $height = '300', $word_num = 60, $show_jquery = true);
foreach ($all as $data) {
$LofSliderNews->add_content($data['nsn'], $data['news_title'], $data['content'], $data['image'], $data['post_date'], $data['link']);
}
$SliderNews = $LofSliderNews->render();

 */
