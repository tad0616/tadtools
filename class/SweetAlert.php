<?php

namespace XoopsModules\Tadtools;

use XoopsModules\Tadtools\Utility;

class SweetAlert
{
    public $show_jquery;
    // 確認後的送出方式：get（預設，導向網址）或 post（把網址參數改成 POST 表單送出）
    public $method = 'get';

    //建構函數
    public function __construct($show_jquery = true)
    {
        $this->show_jquery = $show_jquery;
    }

    //產生語法 $type=error,warning,info,success
    public function render($func_name = '', $url = '', $var = '', $title = '', $text = '', $confirmButtonText = '', $type = 'warning', $showCancelButton = 'true', $html = '')
    {
        global $xoTheme;
        $jquery = $this->show_jquery ? Utility::get_jquery() : '';
        if (is_array($var)) {
            $parm_var = [];
            $href     = [];
            foreach ($var as $key => $value) {
                if (is_string($key)) {
                    $href[] = "{$key}={$value}";
                } else {
                    $href[]     = "{$value}=' + $value + '";
                    $parm_var[] = $value;
                }
            }
            $href     = "'{$url}" . implode('&', $href) . "'";
            $parm_var = implode(', ', $parm_var);
        } else {
            $href     = empty($var) ? "'$url'" : "'$url' + $var";
            $parm_var = $var;
        }

        xoops_loadLanguage('main', 'tadtools');
        if (empty($title)) {
            $title = _TAD_DEL_CONFIRM_TITLE;
        }
        if (empty($text)) {
            $text = _TAD_DEL_CONFIRM_TEXT;
        }
        if (empty($confirmButtonText)) {
            $confirmButtonText = _TAD_DEL_CONFIRM_BTN;
        }

        if ('post' === strtolower((string) $this->method)) {
            // 在瀏覽器端解析組好的網址，把查詢參數改成隱藏欄位，以 POST 送到同一路徑
            $confirmed_action = "
                    var tadPostUrl = new URL($href, location.href);
                    var tadPostForm = document.createElement('form');
                    tadPostForm.method = 'POST';
                    tadPostForm.action = tadPostUrl.origin + tadPostUrl.pathname;
                    tadPostUrl.searchParams.forEach(function(value, key){
                        var input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = key;
                        input.value = value;
                        tadPostForm.appendChild(input);
                    });
                    document.body.appendChild(tadPostForm);
                    tadPostForm.submit();";
        } else {
            $confirmed_action = "location.href=$href;";
        }

        // 同一頁若也載入 SweetAlert2，後載入者會覆寫全域 swal；
        // 被 SweetAlert2 覆寫時（swal.fire 存在）改用 Swal.fire，確認後執行相同動作
        $func = "
            function {$func_name}($parm_var){
                if (typeof window.swal === 'function' && typeof window.swal.fire !== 'function') {
                    swal({
                        title: '$title',
                        text: '$text',
                        type: '$type',
                        html: '$html',
                        showCancelButton: $showCancelButton,
                        confirmButtonColor: '#DD6B55',
                        confirmButtonText: '$confirmButtonText',
                        closeOnConfirm: false ,
                        allowOutsideClick: true
                    },
                    function(){
                        $confirmed_action
                    });
                } else if (window.Swal && typeof window.Swal.fire === 'function') {
                    Swal.fire({
                        title: '$title',
                        text: '$text',
                        icon: '$type',
                        showCancelButton: $showCancelButton,
                        confirmButtonColor: '#DD6B55',
                        confirmButtonText: '$confirmButtonText',
                        allowOutsideClick: true
                    }).then(function(result){
                        if (result.isConfirmed) {
                            $confirmed_action
                        }
                    });
                }
            }
            ";

        if ($xoTheme) {
            $xoTheme->addStylesheet('modules/tadtools/sweet-alert/sweet-alert.css');
            $xoTheme->addScript('modules/tadtools/sweet-alert/sweet-alert.js');
            $xoTheme->addScript('', null, $func);
        } else {
            $main = "
            {$jquery}
            <link rel='stylesheet' type='text/css' href='" . XOOPS_URL . "/modules/tadtools/sweet-alert/sweet-alert.css' />
            <script type='text/javascript' src='" . XOOPS_URL . "/modules/tadtools/sweet-alert/sweet-alert.js'></script>
            <script type='text/javascript'>
            $func
            </script>

            ";

            return $main;
        }
    }
}
/*

function del_table(mssn){
var sure = window.confirm('"._TAD_DEL_CONFIRM."');
if (!sure)  return;
location.href="ajax_mk_tbl.php?op=del&modsn=$modsn&mssn=" + mssn;
}

轉換為

use XoopsModules\Tadtools\SweetAlert;

$SweetAlert=new SweetAlert();
$SweetAlert->render("del_table","ajax_mk_tbl.php?op=del&modsn=$modsn&mssn=",'mssn');

$SweetAlert=new SweetAlert();
$SweetAlert->render("函數名稱","刪除連結",'參數');
 */
