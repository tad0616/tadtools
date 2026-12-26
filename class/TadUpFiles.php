<?php

namespace XoopsModules\Tadtools;

use Xmf\Request;
use XoopsModules\Tadtools\GLightbox;
use XoopsModules\Tadtools\TadFiles\Downloader;
use XoopsModules\Tadtools\Utility;

// declare (strict_types = 1);
/*
$TadUpFiles->set_var("permission", true); //要使用權限控管時才需要

/// 加入上傳檔案MIME types篩選
/// 新增 ext2mime 函數，可將副檔名轉換為MIME types，提供給$file_handle->allowed使用
/// $allow = "doc;docx;pdf"，利用分號;區分允許上傳的檔案類型
$TadUpFiles->upload_file($upname,$width,$thumb_width,$files_sn,$desc,$safe_name=false,$hash=false,$return_col,$allow,$deny);

///上傳表單（enctype='multipart/form-data'）
use XoopsModules\Tadtools\TadUpFiles;
$TadUpFiles=new TadUpFiles("模組名稱",$subdir,$file="/file",$image="/image",$thumbs="/image/.thumbs");

///$TadUpFiles->set_dir('subdir',"/{$xoopsConfig['theme_set']}/logo");
$TadUpFiles->set_var('require', true);  //必填
$TadUpFiles->set_var('max_size', 10);  //大小限制 10MB
$TadUpFiles->set_var("show_tip", false); //不顯示提示
$TadUpFiles->set_col($col_name,$col_sn); //若 $show_list_del_file ==true 時一定要有
$upform=$TadUpFiles->upform($show_edit,$upname,$maxlength,$show_list_del_file,$only_type,$thumb);

///儲存：
use XoopsModules\Tadtools\TadUpFiles;
$TadUpFiles=new TadUpFiles("模組名稱",$subdir,$file="/file",$image="/image",$thumbs="/image/.thumbs");
//$TadUpFiles->set_dir('subdir',"/{$xoopsConfig['theme_set']}/logo");
$TadUpFiles->set_col($col_name,$col_sn,$sort);
$TadUpFiles->upload_file($upname,$width,$thumb_width,$files_sn,$desc,$safe_name=false,$hash=false);

///儲存單一檔案：
use XoopsModules\Tadtools\TadUpFiles;
$TadUpFiles=new TadUpFiles("模組名稱",$subdir,$file="/file",$image="/image",$thumbs="/image/.thumbs");
//$TadUpFiles->set_dir('subdir',"/{$xoopsConfig['theme_set']}/logo");
$TadUpFiles->set_col($col_name,$col_sn,$sort);
$TadUpFiles->upload_one_file($_FILES['upfile']['name'],$_FILES['upfile']['tmp_name'],$_FILES['upfile']['type'],$_FILES['upfile']['size'],$width,$thumb_width,$files_sn,$desc,$safe_name=false,$hash=false);

///複製匯入單一檔案：
use XoopsModules\Tadtools\TadUpFiles;
$TadUpFiles=new TadUpFiles("模組名稱",$subdir,$file="/file",$image="/image",$thumbs="/image/.thumbs");
//$TadUpFiles->set_dir('subdir',"/{$xoopsConfig['theme_set']}/logo");
$TadUpFiles->set_col($col_name,$col_sn,$sort);
$TadUpFiles->import_one_file($from="",$new_filename="",$main_width="1280",$thumb_width="120",$files_sn="" ,$desc="" ,$safe_name=false ,$hash=false);

///顯示可刪除列表
use XoopsModules\Tadtools\TadUpFiles;
$TadUpFiles=new TadUpFiles("模組名稱",$subdir,$file="/file",$image="/image",$thumbs="/image/.thumbs");
$TadUpFiles->set_col($col_name,$col_sn,$sort);
$TadUpFiles->set_thumb($thumb_width="120px",$thumb_height="70px",$thumb_bg_color="#000");
$list_del_file=$TadUpFiles->list_del_file($show_edit=false,$mode);

///顯示：
use XoopsModules\Tadtools\TadUpFiles;
$TadUpFiles=new TadUpFiles("模組名稱",$subdir,$file="/file",$image="/image",$thumbs="/image/.thumbs");
//$TadUpFiles->set_dir('subdir',"/{$xoopsConfig['theme_set']}/logo");
$TadUpFiles->set_col($col_name,$col_sn,$sort);
$show_files=$TadUpFiles->show_files($upname,true,NULL,false,false,NULL,NULL,false);
///上傳表單name, 是否縮圖, 顯示模式 (small,filename,file_text_url,file_url,app), 顯示描述, 顯示下載次數, 數量限制, 自訂路徑, 加密, 自動播放時間(0 or 3000)
///show_files($upname="",$thumb=true,$show_mode="",$show_description=false,$show_dl=false,$limit=NULL,$path=NULL,$hash=false,$playSpeed=5000)

///下載檔案
case "tufdl":
$files_sn=isset($_GET['files_sn'])?intval($_GET['files_sn']):"";
$TadUpFiles->add_file_counter($files_sn,$hash=false,$force=false);
exit;

///刪除：
use XoopsModules\Tadtools\TadUpFiles;
$TadUpFiles=new TadUpFiles("模組名稱");
//$TadUpFiles->set_dir('subdir',"/{$xoopsConfig['theme_set']}/logo");
//$TadUpFiles->set_col($col_name,$col_sn,$sort); //若要整個刪除
$TadUpFiles->del_files($files_sn);

///單一檔案圖檔真實路徑：
use XoopsModules\Tadtools\TadUpFiles;
$TadUpFiles=new TadUpFiles("模組名稱");
//$TadUpFiles->set_dir('subdir',"/{$xoopsConfig['theme_set']}/logo");
$TadUpFiles->set_col($col_name,$col_sn,$sort);
$TadUpFiles->get_pic_file($showkind[,$kind='url',$files_sn]); //thumb 小圖, images 大圖（default）, file 檔案

///改檔名
$TadUpFiles->rename_file($files_sn,$new_name);

///檔案數量：
use XoopsModules\Tadtools\TadUpFiles;
$TadUpFiles=new TadUpFiles("模組名稱");
//$TadUpFiles->set_dir('subdir',"/{$xoopsConfig['theme_set']}/logo");
$TadUpFiles->set_col($col_name,$col_sn);
$TadUpFiles->get_file_amount();

///取得檔案資訊
use XoopsModules\Tadtools\TadUpFiles;
$TadUpFiles=new TadUpFiles("模組名稱");
//$TadUpFiles->set_dir('subdir',"/{$xoopsConfig['theme_set']}/logo");
$TadUpFiles->set_col($col_name,$col_sn,$sort);
$TadUpFiles->get_file($files_sn="",$limit=NULL,$path,$hash);

///取得檔案資訊 for smarty
use XoopsModules\Tadtools\TadUpFiles;
$TadUpFiles=new TadUpFiles("模組名稱");
//$TadUpFiles->set_dir('subdir',"/{$xoopsConfig['theme_set']}/logo");
$TadUpFiles->set_col($col_name,$col_sn,$sort);
$TadUpFiles->get_file_for_smarty($files_sn="",$limit=NULL,$path,$hash);

'files_sn' => '116',
'kind' => 'img',
'sort' => '1',
'file_name' => '158.gif',
'file_type' => 'image/gif',
'file_size' => '145',
'counter' => '0',
'description' => '158.gif',
'original_filename' => '158.gif',
'link' => '<a href="/x25/modules/tad_themes/admin/main.php?op=tufdl&files_sn=116" title="158.gif" rel="lytebox"><img src="http://localhost/x25/uploads/tad_themes/school2013/bg/158.gif" alt="158.gif" title="158.gif" rel="lytebox"></a>',
'path' => 'http://localhost/x25/uploads/tad_themes/school2013/bg/158.gif',
'url' => '<a href="/x25/modules/tad_themes/admin/main.php?op=tufdl&files_sn=116" title="158.gif" target="_blank">158.gif</a>',
'tb_link' => '<a href="/x25/modules/tad_themes/admin/main.php?op=tufdl&files_sn=116" title="158.gif" rel="lytebox"><img src="http://localhost/x25/uploads/tad_themes/school2013/bg/thumbs/158.gif" alt="158.gif" title="158.gif"></a>',
'tb_path' => 'http://localhost/x25/uploads/tad_themes/school2013/bg/thumbs/158.gif',
'tb_url' => '<a href="/x25/modules/tad_themes/admin/main.php?op=tufdl&files_sn=116" title="158.gif" rel="lytebox">158.gif</a>',
'original_file_path' => 'http://localhost/x25/uploads/tadnews/file/nsn_20_5.mp4'

種類：img,file
資料表：
CREATE TABLE `模組名稱_files_center` (
`files_sn` smallint(5) unsigned NOT NULL AUTO_INCREMENT COMMENT '檔案流水號',
`col_name` varchar(255) NOT NULL default '' COMMENT '欄位名稱',
`col_sn` smallint(5) unsigned NOT NULL default 0 COMMENT '欄位編號',
`sort` smallint(5) unsigned NOT NULL default 0 COMMENT '排序',
`kind` enum('img','file') NOT NULL default 'img' COMMENT '檔案種類',
`file_name` varchar(255) NOT NULL default '' COMMENT '檔案名稱',
`file_type` varchar(255) NOT NULL default '' COMMENT '檔案類型',
`file_size` int(10) unsigned NOT NULL default 0 COMMENT '檔案大小',
`description` text NOT NULL COMMENT '檔案說明',
`counter` mediumint(8) unsigned NOT NULL default 0 COMMENT '下載人次',
`original_filename` varchar(255) NOT NULL default '' COMMENT '檔案名稱',
`hash_filename` varchar(255) NOT NULL default '' COMMENT '加密檔案名稱',
`sub_dir` varchar(255) NOT NULL default '' COMMENT '檔案子路徑',
`upload_date` datetime NOT NULL COMMENT '上傳時間',
`uid` mediumint(8) unsigned NOT NULL default 0 COMMENT '上傳者',
`tag` varchar(255) NOT NULL default '' COMMENT '註記',
PRIMARY KEY (`files_sn`)
) ENGINE=MyISAM;
 */

class TadUpFiles
{
    public $TadUpFilesTblName;
    public $TadUpFilesDir;
    public $TadUpFilesUrl;
    public $TadUpFilesImgDir;
    public $TadUpFilesImgUrl;
    public $TadUpFilesThumbDir;
    public $TadUpFilesThumbUrl;
    public $col_name = '';
    public $col_sn   = 0;
    public $sort;
    public $subdir = '';
    public $dir;
    public $db_prefix;
    public $hash;
    public $filename;
    public $force_filename;
    public $mysqli;
    public $mysqli_prefix = 'xx';

    public $file_dir   = '/file';
    public $image_dir  = '/image';
    public $thumbs_dir = '/image/.thumbs';
    public $permission = false;
    public $upname     = 'upfile';

    public $thumb_width     = '120px';
    public $thumb_height    = '70px';
    public $thumb_bg_color  = 'transparent';
    public $thumb_position  = 'center center';
    public $thumb_repeat    = 'no-repeat';
    public $thumb_size      = 'contain';
    public $show_width      = 120;
    public $show_height     = 120;
    public $desc_height     = 140;
    public $background_size = 'contain';
    public $show_number     = false;
    public $album_title;

    public $showFancyBox = true;
    public $download_url = '';
    public $files_sn;
    public $filename_size = '1em';

    public $show_tip = true;

    public $auto_charset;
    public $other_css;
    public $thumb_css;
    public $thumb_title;
    public $thumb_desc;

    public $tag                = '';
    public $require            = '';
    public $max_size           = '';
    public $pdf_force_dl       = false;
    public $reload             = false;
    public $show_path          = false;
    public $dl_function_name   = 'downloadFile';
    public $showDownloadFileJs = true;
    public $allow_guest        = false;
    public $del_error          = '';

    public function __construct($dir = '', $subdir = '', $file = '/file', $image = '/image', $thumbs = '/image/.thumbs')
    {
        if (!empty($dir)) {
            $this->set_prefix($dir);
        }

        if (!empty($subdir)) {
            $this->set_dir('subdir', $subdir);
        }

        if (empty($this->db_prefix)) {
            $this->set_db_prefix($dir);
        }

        $this->set_dir('file', $file);
        $this->set_dir('image', $image);
        $this->set_dir('thumbs', $thumbs);

        $TadToolsModuleConfig = Utility::getXoopsModuleConfig('tadtools');
        $this->auto_charset   = $TadToolsModuleConfig['auto_charset'];
        $this->pdf_force_dl   = $TadToolsModuleConfig['pdf_force_dl'];
    }

    //設定路徑
    public function set_path()
    {
        $this->TadUpFilesDir      = XOOPS_ROOT_PATH . "/uploads/{$this->dir}{$this->subdir}{$this->file_dir}";
        $this->TadUpFilesUrl      = XOOPS_URL . "/uploads/{$this->dir}{$this->subdir}{$this->file_dir}";
        $this->TadUpFilesImgDir   = XOOPS_ROOT_PATH . "/uploads/{$this->dir}{$this->subdir}{$this->image_dir}";
        $this->TadUpFilesImgUrl   = XOOPS_URL . "/uploads/{$this->dir}{$this->subdir}{$this->image_dir}";
        $this->TadUpFilesThumbDir = XOOPS_ROOT_PATH . "/uploads/{$this->dir}{$this->subdir}{$this->thumbs_dir}";
        $this->TadUpFilesThumbUrl = XOOPS_URL . "/uploads/{$this->dir}{$this->subdir}{$this->thumbs_dir}";
    }

    //取得路徑
    public function get_path($type = '', $kind = '')
    {
        $paths = [
            'file'  => ['dir' => $this->TadUpFilesDir, 'url' => $this->TadUpFilesUrl],
            'image' => ['dir' => $this->TadUpFilesImgDir, 'url' => $this->TadUpFilesImgUrl],
            'thumb' => ['dir' => $this->TadUpFilesThumbDir, 'url' => $this->TadUpFilesThumbUrl],
        ];

        if (!isset($paths[$type])) {
            return $paths;
        }

        if ($kind === 'dir' || $kind === 'url') {
            return $paths[$type][$kind];
        }

        return $paths[$type];
    }

    //設定縮圖背景
    public function set_thumb($width = '', $height = '', $bg_color = '', $position = '', $repeat = '', $size = '')
    {
        if (!empty($width)) {
            $this->thumb_width = $width;
        }

        if (!empty($height)) {
            $this->thumb_height = $height;
        }

        if (!empty($bg_color)) {
            $this->thumb_bg_color = $bg_color;
        }

        if (!empty($position)) {
            $this->thumb_position = $position;
        }

        if (!empty($repeat)) {
            $this->thumb_repeat = $repeat;
        }

        if (!empty($size)) {
            $this->thumb_size = $size;
        }
    }

    public function set_prefix($dir = '')
    {
        $this->dir = $dir;
        $this->set_path();
    }

    public function set_db_prefix($db_prefix = '')
    {
        global $xoopsDB;
        // 僅允許安全的 db_prefix（小寫英數與底線），避免注入資料表名稱
        $this->db_prefix = Utility::check_string(strtolower($db_prefix));
        if ($this->mysqli) {
            $this->TadUpFilesTblName = "{$this->mysqli_prefix}_{$db_prefix}_files_center";
        } else {
            $this->TadUpFilesTblName = $xoopsDB->prefix("{$db_prefix}_files_center");
        }
    }

    private function fetchRow($result)
    {
        global $xoopsDB;

        if ($this->mysqli && $result instanceof \mysqli_result) {
            return $result->fetch_row();
        } else {
            return $xoopsDB->fetchRow($result);
        }

        return null;
    }

    private function fetchArray($result)
    {
        global $xoopsDB;

        if ($this->mysqli && $result instanceof \mysqli_result) {
            return $result->fetch_assoc();
        } else {
            return $xoopsDB->fetchArray($result);
        }

        return null;
    }
    private function prefix($TblName)
    {
        global $xoopsDB;

        $TblName = Utility::check_string($TblName);
        return $this->mysqli ? "{$this->mysqli_prefix}_{$TblName}" : $xoopsDB->prefix($TblName);
    }
    private function query($sql)
    {
        global $xoopsDB;
        $result = $this->mysqli ? $this->mysqli->query($sql) : $xoopsDB->queryF($sql) or Utility::web_error($sql, __FILE__, __LINE__);
        return $result;
    }
    private function getInsertId()
    {
        global $xoopsDB;
        return $this->mysqli ? $this->mysqli->insert_id : $xoopsDB->getInsertId();
    }

    public function set_filename($filename = '', $force = false)
    {
        if ($force) {
            $this->force_filename = $filename;
        } else {
            $this->filename = $filename;
        }
    }
    //設定目錄
    public function set_dir($type, $dir = '')
    {
        $map = [
            'subdir' => 'subdir',
            'file'   => 'file_dir',
            'image'  => 'image_dir',
            'thumbs' => 'thumbs_dir',
        ];
        if (isset($map[$type])) {
            $prop        = $map[$type];
            $this->$prop = $dir;
        }
        $this->set_path();
    }

    public function set_var($name = '', $val = '')
    {
        $this->$name = $val;
    }

    public function set_col($col_name = '', $col_sn = '', $sort = '')
    {
        $this->col_name = Utility::check_string($col_name);
        $this->col_sn   = Utility::check_string($col_sn);
        $this->sort     = $sort;
    }

    public function set_files_sn($files_sn = '')
    {
        $this->files_sn = $files_sn;
    }

    //是否套用fancybox
    public function set_fancybox($show = true)
    {
        $this->showFancyBox = $show;
    }

    //自己設定檔案下載路徑
    public function set_download_url($url = '')
    {
        $this->download_url = $url;
    }

    //是否加密
    public function set_hash($hash = false)
    {
        $this->hash = $hash;
    }

    //上傳元件
    public function upform($show_edit = false, $upname = 'upfile', $maxlength = '', $show_list_del_file = true, $only_type = '', $thumb = true, $id = '', $show_filename = true)
    {
        $this->upname   = $upname;
        $maxlength_code = empty($maxlength) ? '' : "maxlength='{$maxlength}'";
        $accept         = ($only_type) ? "accept='{$only_type}'" : '';
        $list_del_file  = ($show_list_del_file) ? $this->list_del_file($show_edit, $thumb, null, $show_filename) : '';
        $jquery         = Utility::get_jquery(true);
        $id             = empty($id) ? $upname : $id;

        $multiple = ($maxlength == 1) ? $maxlength_code : "$maxlength_code multiple='multiple'";

        $permission = '';
        if ($this->permission) {
            $groups = $this->get_groups();

            $permission = _TUF_PERMISSION_NOTE;
            foreach ($groups as $groupid => $name) {
                $permission .= "<label><input type='checkbox' name='dl_group[new][]' value='{$groupid}'>{$name}</label> \n";
            }
        }

        $require = '';
        if ($this->require && $this->max_size) {
            $require = $list_del_file ? 'validate[custom[checkSize[' . $this->max_size . ']]]' : 'validate[required,custom[checkSize[' . $this->max_size . ']]]';
        } elseif ($this->require) {
            $require = $list_del_file ? '' : 'validate[required]';
        } elseif ($this->max_size) {
            $require = 'validate[custom[checkSize[' . $this->max_size . ']]]';
        }

        // title 為最低優先的無障礙名稱：呼叫端若有 <label for> 仍以其為準
        $title = defined('_TUF_SELECT_FILE') ? _TUF_SELECT_FILE : 'Choose files to upload';

        $main = "
            $jquery
            <input type='file' name='{$upname}[]' id='{$id}' title='{$title}' $multiple $accept class='form-control $require'>
            $permission
            {$list_del_file}
            ";

        return $main;
    }

    private function get_groups()
    {
        $sql    = "SELECT `groupid`, `name` FROM `" . $this->prefix('groups') . "` WHERE `group_type` != 'Anonymous' ORDER BY `groupid`";
        $result = Utility::query($sql, '', [], null, null, $this->mysqli) or Utility::web_error($sql, __FILE__, __LINE__);

        $groups = [];
        while ($row = $this->fetchRow($result)) {
            $groups[$row[0]] = $row[1];
        }

        return $groups;
    }

    //列出可刪除檔案，$show_edit=true(full),false(thumb),'list','none'
    public function list_del_file($show_edit = false, $thumb = true, $files_sn_arr = [], $show_filename = true, $show_tip = null, $filename_col = 'original_filename')
    {
        global $xoTheme;

        if ($show_edit === 'none') {
            return;
        }
        $permission = '';

        if ($show_tip !== null) {
            $this->show_tip = $show_tip;
        }

        if ($show_edit == 'list') {
            if ($xoTheme) {
                $xoTheme->addStylesheet('modules/tadtools/css/rounded-list.css');
            } else {
                $files = '<link rel="stylesheet" type="text/css" media="all" title="Style sheet" href="' . XOOPS_URL . '/modules/tadtools/css/rounded-list.css">';
            }
        }

        // 權限設定
        $groups = $this->permission ? $this->get_groups() : [];

        $all_file = '';
        $result   = $this->fetchListDelFilesResult($files_sn_arr);
        $i        = 0;

        if ($result) {
            while ($all = $this->fetchArray($result)) {
                $files_sn          = $all['files_sn'];
                $kind              = $all['kind'];
                $file_name         = $all['file_name'];
                $file_type         = $all['file_type'];
                $description       = htmlspecialchars((string) $all['description'], ENT_QUOTES, 'UTF-8');
                $original_filename = htmlspecialchars((string) $all['original_filename'], ENT_QUOTES, 'UTF-8');
                $hash_filename     = $all['hash_filename'];
                $uid               = $all['uid'];

                self::grantAcl('tadupfiles_acl', "{$this->TadUpFilesTblName}|{$this->file_dir}|{$this->image_dir}", (int) $files_sn);
                if ($this->allow_guest) {
                    self::grantAcl('tadupfiles_guest_acl', $this->TadUpFilesTblName, (int) $files_sn);
                }

                // 依 $filename_col 取得顯示檔名（沿用原邏輯，original_filename 與 description 皆已跳脫）
                if ($filename_col === 'original_filename') {
                    $show_file_name = $original_filename;
                } elseif ($filename_col === 'description') {
                    $show_file_name = $description;
                } else {
                    $show_file_name = $all[$filename_col] ?? '';
                }

                $uid_name       = $this->resolveUserName($uid);
                $file_name      = $this->hash ? $hash_filename : $file_name;
                $fext           = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $tooltip_toggle = (($_SESSION['bootstrap'] ?? '') == 5) ? 'data-bs-toggle="tooltip"' : 'data-toggle="tooltip"';

                [$thumb_style, $thumb_style2, $thumb_tool, $img_size, $w, $w2] = $this->buildDelFileThumbParts(
                    $thumb,
                    $kind,
                    $files_sn,
                    $file_name,
                    $file_type,
                    $original_filename,
                    $description,
                    $fext,
                    $uid_name,
                    $tooltip_toggle
                );

                if ($show_edit === true or $show_edit === 'full') {
                    if ($this->permission) {
                        $permission = $this->buildDelFilePermissionHtml($files_sn, $groups);
                    }
                    $filename_label = $show_filename ? "
                    <label class='checkbox' style='margin:5px 0px;'>
                    {$show_file_name}
                    </label>
                   " : '';

                    $all_file .= "
                <tr id='fdtr_{$files_sn}'>
                    <td style='{$w}'>
                        {$thumb_style}
                        {$thumb_tool}
                    </td>
                    <td>
                    {$img_size}{$filename_label}
                    <textarea name='{$this->upname}_save_description[$files_sn]' id='description_{$files_sn}' rows=2 class='form-control'>{$description}</textarea>
                    <input type='hidden' class='exist_files' data-files_sn='{$files_sn}' value='{$original_filename}'>
                    $permission
                    </td>
                </tr>";
                } elseif ($show_edit === 'list') {
                    //無編輯框，無圖示
                    $file_href = ($kind === 'file') ? "href='{$this->TadUpFilesUrl}/{$file_name}'" : "href='{$this->TadUpFilesImgUrl}/{$file_name}' class='fancybox_demo' rel='demo'";
                    $all_file .= "
                <li id='fdtr_{$files_sn}' name='{$files_sn}'>
                    <i class='fa fa-times-circle' aria-hidden='true' onClick=\"remove_file('{$files_sn}', '{$this->thumbs_dir}');\" style='color: red;position: relative; float:right; z-index:10;' {$tooltip_toggle} title=\"" . sprintf(_TM_FILE_DEL_BY, $uid_name, $uid_name) . "\"></i>
                    <a $file_href style='position: relative;z-index:9;'>{$show_file_name}</a>
                </li>
                ";
                } else {
                    //無編輯框，有圖示水平排列
                    $filename_label = $show_filename ? "
                    <label class='checkbox-inline' style='width:{$this->thumb_width}; height: 100px;font-size: 0.8em;word-wrap: break-word;'>
                    <!--input type='checkbox' name='del_file[]' value='{$files_sn}'-->
                    {$show_file_name}
                    </label>
                    " : '';

                    $all_file .= "
                <li style='list-style-type:none;{$w2}' id='fdtr_{$files_sn}'>
                    {$thumb_style2}
                    {$thumb_tool}
                    {$filename_label}
                </li>
                ";
                }
                $i++;
            }
        }

        if (empty($all_file)) {
            return;
        }
        self::grantAcl('tadupfiles_sort_acl', $this->TadUpFilesTblName, "{$this->col_name}:{$this->col_sn}");

        $glightbox = new GLightbox('.fancybox_demo', '1200', '800', true);
        $glightbox->render(false, false, false);

        $files     = $this->renderListDelFileScript($thumb);
        $del_alert = ($show_edit === 'list') ? TADTOOLS_CHECKBOX_TO_DEL : '';
        $sort_able = ($this->show_tip and $i > 1) ? "<div class='alert alert-info' id='df_save_msg'>{$del_alert}" . _TAD_SORTABLE . '</div>' : '';

        return $files . $this->wrapListDelFileOutput($show_edit, $all_file, $sort_able);
    }

    /** 編輯清單的授權，每一種最多保留的筆數 */
    private const ACL_LIMIT = 300;

    /**
     * 登記編輯清單的授權，每一種只保留最新的 300 筆。
     *
     * 授權存在登入資料裡，最多只能存 64 KB，存滿後使用者會突然被登出，因此內容要精簡。
     */
    private static function grantAcl(string $kind, string $group, int|string $id): void
    {
        $all  = is_array($_SESSION[$kind] ?? null) ? $_SESSION[$kind] : [];
        $list = $all[$group] ?? [];
        // 剛登記的排到最後
        unset($list[$id], $all[$group]);
        $list[$id]   = 1;
        $all[$group] = $list;
        while (array_sum(array_map('count', $all)) > self::ACL_LIMIT) {
            $oldest = array_key_first($all);
            unset($all[$oldest][array_key_first($all[$oldest])]);
            $all = array_filter($all);
        }
        $_SESSION[$kind] = $all;
    }

    /**
     * 編輯清單登記過的檔案，傳回 [一般檔案目錄, 圖片目錄]；沒有登記時傳回 null。
     */
    public static function grantedDirs(string $table, int $files_sn): ?array
    {
        $dirs = null;
        // 群組名稱是「資料表|一般檔案目錄|圖片目錄」；2026-12-25 以前的版本是資料表，目錄存在每個檔案裡。有多筆時以最後登記的為準
        foreach ($_SESSION['tadupfiles_acl'] ?? [] as $group => $list) {
            if (!empty($list[$files_sn])) {
                [$name, $file_dir, $image_dir] = is_array($list[$files_sn]) ? [$group, ...array_values($list[$files_sn])] : explode('|', $group);
                $dirs = $name === $table ? [$file_dir, $image_dir] : $dirs;
            }
        }

        return $dirs;
    }

    /**
     * 檔案的授權是否可能已被較新的擠掉：沒有登記，而且登記的數量已達上限。
     */
    public static function grantExpired(string $table, int $files_sn): bool
    {
        return self::grantedDirs($table, $files_sn) === null
            && array_sum(array_map('count', $_SESSION['tadupfiles_acl'] ?? [])) >= self::ACL_LIMIT;
    }

    /**
     * 附件的實體檔案是否在目前設定的目錄。
     */
    public function hasFile(int $files_sn): bool
    {
        $file = $this->get_one_file($files_sn);
        if (!$file) {
            return false;
        }
        $dir = XOOPS_ROOT_PATH . "/uploads/{$this->dir}{$file['sub_dir']}" . ($file['kind'] === 'img' ? $this->image_dir : $this->file_dir);

        return is_file("{$dir}/{$file['file_name']}") || (!empty($file['hash_filename']) && is_file("{$dir}/{$file['hash_filename']}"));
    }

    /**
     * 圖片是否在編輯清單登記過可以旋轉，編號、原圖與縮圖的實際路徑都要相符。
     */
    public static function canRotate(int $files_sn, string $pic, string $thumb): bool
    {
        return !empty($_SESSION['tadupfiles_rotate_acl']['img'][self::rotateKey($files_sn, $pic, $thumb)]);
    }

    /**
     * 旋轉授權的代碼。只存代碼，不存完整路徑，登入資料才不會太大。
     */
    private static function rotateKey(int $files_sn, string $pic, string $thumb): string
    {
        return substr(base64_encode(hash('sha256', "{$files_sn}|{$pic}|{$thumb}", true)), 0, 22);
    }

    /**
     * 依 uid 取得使用者名稱（優先真實姓名，無則回傳帳號）。
     */
    private function resolveUserName($uid)
    {
        $uid_name = \XoopsUser::getUnameFromId($uid, 1);
        if (empty($uid_name)) {
            $uid_name = \XoopsUser::getUnameFromId($uid, 0);
        }

        return $uid_name;
    }

    /**
     * 查詢 list_del_file 所需的附件清單結果集。
     */
    private function fetchListDelFilesResult($files_sn_arr)
    {
        $and_tag = $this->tag ? " AND `tag`='{$this->tag}'" : '';
        if (!empty($files_sn_arr) && is_array($files_sn_arr)) {
            $all_files_sn = implode(',', array_map('addslashes', $files_sn_arr));
            if (!empty($all_files_sn)) {
                $sql = 'SELECT * FROM `' . $this->TadUpFilesTblName . '` WHERE `files_sn` IN (' . $all_files_sn . ') ORDER BY `sort`';

                return $this->query($sql);
            }

            return null;
        }

        $sql    = 'SELECT * FROM `' . $this->TadUpFilesTblName . '` WHERE `col_name` = ? AND `col_sn` = ?' . $and_tag . ' ORDER BY `sort`';
        $result = Utility::query($sql, 'ss', [$this->col_name, $this->col_sn], null, null, $this->mysqli) or Utility::web_error($sql, __FILE__, __LINE__);

        return $result;
    }

    /**
     * 組裝單筆附件在 list_del_file 中的縮圖、操作工具列與尺寸標籤。
     */
    private function buildDelFileThumbParts($thumb, $kind, $files_sn, $file_name, $file_type, $original_filename, $description, $fext, $uid_name, $tooltip_toggle)
    {
        $img_size = '';
        if (!$thumb) {
            $thumb_tool = "<a href=\"javascript:remove_file('{$files_sn}', '{$this->thumbs_dir}');\" style='font-size: 0.8rem;' class='text-danger' {$tooltip_toggle} title=\"" . sprintf(_TM_FILE_DEL_BY, $uid_name, $uid_name) . "\">
                                <i class=\"fa fa-trash\"></i> " . _TAD_DEL . '</a>';

            return ['', '', $thumb_tool, $img_size, '', 'list-style-position: outside;'];
        }

        if ($kind === 'file') {
            if (file_exists(XOOPS_ROOT_PATH . "/modules/tadtools/images/mimetype/{$fext}.png")) {
                $thumb_pic = XOOPS_URL . "/modules/tadtools/images/mimetype/{$fext}.png";
            } else {
                $thumb_pic = XOOPS_URL . '/modules/tadtools/images/downloads.png';
            }
            $thumb_tool = "
                        <div class='row'>
                            <div class='col-sm-3 text-left text-start'>
                            </div>
                            <div class='col-sm-6 text-center'>
                                <a href=\"javascript:remove_file('{$files_sn}', '{$this->thumbs_dir}');\" style='font-size: 0.8rem;' class='text-danger' {$tooltip_toggle} title=\"" . sprintf(_TM_FILE_DEL_BY, $uid_name, $uid_name) . "\">
                                    <i class=\"fa fa-trash\"></i> " . _TAD_DEL . "
                                </a></div>
                            <div class='col-sm-3 text-right text-end'>
                            </div>
                        </div>";

            //有編輯框
            $thumb_style = "<div style='text-align: center;'><a href='" . htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8') . "?op=tufdl&amp;files_sn=$files_sn&amp;fn=" . rawurlencode(rawurlencode(htmlspecialchars_decode($original_filename, ENT_QUOTES))) . "'><img src='{$thumb_pic}' alt='{$file_name}'></a></div>";
            //無編輯框
            $thumb_style2 = "<a class='thumbnail $fext' style='display:inline-block; width:{$this->thumb_width};height:{$this->thumb_height};overflow:hidden;background-color: transparent; background-image:url({$thumb_pic});background-position:{$this->thumb_position};background-repeat:{$this->thumb_repeat};background-size:{$this->thumb_size}; margin-bottom: 4px;' title='{$description}'></a>";
        } else {
            $thumb_pic = "{$this->TadUpFilesThumbUrl}/{$file_name}";
            $img_path  = "{$this->TadUpFilesImgDir}/{$file_name}";
            if (file_exists($img_path)) {
                $size_info = getimagesize($img_path);
                if ($size_info) {
                    $img_size = "<span class='badge badge-success bg-success text-white' style='margin-right: 5px; font-weight: normal;'>{$size_info[0]} x {$size_info[1]}</span>";
                }
            }

            // 登記旋轉授權：imagerotate.php 以 canRotate() 比對 files_sn 與實際路徑，路徑組法須與該檔一致
            $rotate_pic   = realpath(XOOPS_ROOT_PATH . "/uploads/{$this->dir}{$this->subdir}{$this->image_dir}/{$file_name}");
            $rotate_thumb = realpath(XOOPS_ROOT_PATH . "/uploads/{$this->dir}{$this->subdir}{$this->thumbs_dir}/{$file_name}");
            if ($rotate_pic !== false && $rotate_thumb !== false) {
                self::grantAcl('tadupfiles_rotate_acl', 'img', self::rotateKey((int) $files_sn, $rotate_pic, $rotate_thumb));
            }

            $thumb_tool = "
                        <table class='table'>
                            <tr>
                            <td class='text-right text-end'>
                                <a href=\"javascript:rotate_img('left','{$files_sn}','{$this->dir}{$this->subdir}','{$this->image_dir}','{$this->thumbs_dir}','{$file_name}','{$file_type}')\" id='left90'><i class=\"fa fa-undo text-success\" title='" . TADTOOLS_ROTATE_LEFT . "'></i></a>
                            </td>
                            <td class='text-center'>
                                <a href=\"javascript:remove_file('{$files_sn}', '{$this->thumbs_dir}');\" style='font-size: 0.8rem;' class='text-danger' {$tooltip_toggle} title=\"" . sprintf(_TM_FILE_DEL_BY, $uid_name, $uid_name) . "\">
                                    <i class=\"fa fa-times text-danger\" title=\"" . _TAD_DEL . "\"></i>
                                </a>
                            </td>
                            <td class='text-left text-start'>
                                <a href=\"javascript:rotate_img('right','{$files_sn}','{$this->dir}{$this->subdir}','{$this->image_dir}','{$this->thumbs_dir}','{$file_name}','{$file_type}')\" id='right90'><i class=\"fa fa-repeat text-info\" title='" . TADTOOLS_ROTATE_RIGHT . "'></i></a>
                            </td>
                            </tr>
                        </table>";

            $thumb_style  = "<a name='{$files_sn}' id='thumb{$files_sn}' href='{$this->TadUpFilesImgUrl}/{$file_name}' style='display: block; width: 120px; height: 80px; overflow: hidden; background-color: {$this->thumb_bg_color}; background-image: url({$thumb_pic}),url(" . XOOPS_URL . "/modules/tadtools/images/transparent.png); background-position: center center; background-repeat: no-repeat; background-size: contain; border: 1px solid gray; margin: 0px auto;' title='{$description}' class='fancybox_demo' rel='demo'></a>";
            $thumb_style2 = "<a class='thumbnail $fext' id='thumb{$files_sn}' style='display:inline-block; width:{$this->thumb_width};height:{$this->thumb_height};overflow:hidden;background-color:{$this->thumb_bg_color};background-image:url({$thumb_pic});background-position:{$this->thumb_position};background-repeat:{$this->thumb_repeat};background-size:{$this->thumb_size}; margin-bottom: 4px;' title='{$description}'></a>";
        }

        return [$thumb_style, $thumb_style2, $thumb_tool, $img_size, 'width:130px; word-break: break-word;', "width:{$this->thumb_width}; float:left; margin-right:10px;"];
    }

    /**
     * 產生單筆附件的群組下載權限勾選框 HTML。
     */
    private function buildDelFilePermissionHtml($files_sn, $groups)
    {
        $sql     = 'SELECT `gperm_groupid` FROM `' . $this->prefix('group_permission') . '` WHERE `gperm_name` = ? AND `gperm_itemid` = ? ORDER BY `gperm_groupid`';
        $result2 = Utility::query($sql, 'si', ['dl_group', $files_sn], null, null, $this->mysqli) or Utility::web_error($sql, __FILE__, __LINE__);

        $gperm_groupid_arr = [];
        while ($fetch_row = $this->fetchRow($result2)) {
            list($gperm_groupid) = $fetch_row;
            $gperm_groupid_arr[] = $gperm_groupid;
        }
        $permission = _TUF_PERMISSION_NOTE;
        foreach ($groups as $groupid => $name) {
            $checked = in_array($groupid, $gperm_groupid_arr) ? 'checked' : '';
            $permission .= "<label><input type='checkbox' name='dl_group[$files_sn][]' value='{$groupid}' {$checked}>{$name}</label> \n";
        }

        return $permission;
    }

    /**
     * 產生 list_del_file 所需的排序、刪除與旋轉圖片前端腳本。
     */
    private function renderListDelFileScript($thumb)
    {
        global $xoTheme;

        xoops_loadLanguage('main', 'tadtools');

        $reload            = $this->reload ? "location.reload();" : '';
        $allow_guest_js    = $this->allow_guest ? ', allow_guest: 1' : '';
        // 改用同源路徑，避免網址與 XOOPS_URL 的 http/https 或 www 差異導致 301 轉址或未帶 Session Cookie 而出現 Invalid token
        $tadtools_url_path = rtrim((string) parse_url(XOOPS_URL, PHP_URL_PATH), '/') . '/modules/tadtools';
        // 刪除與排序都是 AJAX，token 驗證時不作廢，同一頁可連續操作
        $token = $GLOBALS['xoopsSecurity']->createToken();

        $swal2_assets = '';
        if ($xoTheme) {
            $xoTheme->addStylesheet('modules/tadtools/sweet-alert/sweetalert2.min.css');
            $xoTheme->addScript('modules/tadtools/sweet-alert/sweetalert2.all.min.js');
        } else {
            static $swal2_loaded = false;
            if (!$swal2_loaded) {
                $swal2_loaded = true;
                $swal2_assets = "
                <link rel='stylesheet' type='text/css' href='" . XOOPS_URL . "/modules/tadtools/sweet-alert/sweetalert2.min.css' />
                <script type='text/javascript' src='" . XOOPS_URL . "/modules/tadtools/sweet-alert/sweetalert2.all.min.js'></script>";
            }
        }

        $del_confirm_title = json_encode(_TAD_DEL_CONFIRM_TITLE, JSON_UNESCAPED_UNICODE);
        $del_confirm_text  = json_encode(_TAD_DEL_CONFIRM_TEXT, JSON_UNESCAPED_UNICODE);
        $del_confirm_btn   = json_encode(_TAD_DEL_CONFIRM_BTN, JSON_UNESCAPED_UNICODE);
        $del_cancel_btn    = json_encode(_TAD_CANCEL, JSON_UNESCAPED_UNICODE);
        $del_fail_title    = json_encode(_TUF_DEL_FAIL, JSON_UNESCAPED_UNICODE);
        $del_unknown_error = json_encode(_TUF_DEL_UNKNOWN_ERROR, JSON_UNESCAPED_UNICODE);
        $expired           = json_encode(_TADFILES_ERR_EXPIRED, JSON_UNESCAPED_UNICODE);

        $files = "{$swal2_assets}
        <script type='text/javascript'>
            $(document).ready(function(){
                $('#list_del_file_sort_{$this->col_name}').sortable({ opacity: 0.6, cursor: 'move', update: function() {
                    var order = $(this).sortable('serialize');
                    $.post('{$tadtools_url_path}/save_sort.php',order+'&col_name={$this->col_name}&col_sn={$this->col_sn}&db_prefix=" . $this->db_prefix . "&XOOPS_TOKEN_REQUEST={$token}', function(theResponse){
                        $('#df_save_msg').html(theResponse);
                    }).fail(tuf_expired);
                    }
                });
            });
            function tuf_expired(){
                Swal.fire({icon: 'error', title: {$expired}});
            }
            function remove_file(files_sn, thumbs_dir){
                Swal.fire({
                    title: {$del_confirm_title},
                    text: {$del_confirm_text},
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#DD6B55',
                    cancelButtonColor: '#8c8c8c',
                    confirmButtonText: {$del_confirm_btn},
                    cancelButtonText: {$del_cancel_btn},
                    allowOutsideClick: true
                }).then(function(result){
                    if (result.isConfirmed) {
                        $.post('{$tadtools_url_path}/ajax_file.php', {op: 'remove_file', mod_name: '{$this->dir}', db_prefix: '{$this->db_prefix}', files_sn: files_sn, thumbs_dir: thumbs_dir, XOOPS_TOKEN_REQUEST: '{$token}'{$allow_guest_js}}, function(data){
                            var msg = (typeof data === 'string') ? data.trim() : '';
                            if(msg === '1'){
                                $('#fdtr_' + files_sn).html('<li>已刪除</li>');
                                $('#fdtr_' + files_sn).remove();
                                {$reload}
                            }else{
                                Swal.fire({
                                    icon: 'error',
                                    title: {$del_fail_title},
                                    text: msg || {$del_unknown_error}
                                });
                            }
                        }).fail(function(xhr, textStatus, errorThrown){
                            var errMsg = (xhr.responseText || '').trim();
                            if (!errMsg) {
                                errMsg = errorThrown || textStatus || {$del_unknown_error};
                                if (xhr.status) {
                                    errMsg = 'HTTP ' + xhr.status + '：' + errMsg;
                                }
                            }
                            Swal.fire({
                                icon: 'error',
                                title: {$del_fail_title},
                                text: errMsg
                            });
                        });
                    }
                });
            }";
        if ($thumb) {
            $files .= "
            function rotate_img(op, files_sn, subdir, image_dir, thumbs_dir, filename, type){
                $.post('{$tadtools_url_path}/imagerotate.php', {op: op, files_sn:files_sn , subdir: subdir , image_dir: image_dir , thumbs_dir: thumbs_dir , filename:filename ,type:type}, function(data){
                    $('#thumb' + files_sn).css('background-image', 'url(\''+data+'?timestamp=' + new Date().getTime()+'\')' ).css('border', '1px solid red' );
                    console.log(data+'?timestamp=' + new Date().getTime());
                }).fail(tuf_expired);
            }
            ";
        }
        $files .= "
        </script>";

        return $files;
    }

    /**
     * 依顯示模式包覆 list_del_file 的清單外層容器。
     */
    private function wrapListDelFileOutput($show_edit, $all_file, $sort_able)
    {
        if ($show_edit === true or $show_edit === 'full') {
            return "
            {$sort_able}
                <table class='table table-striped table-hover' style='width:100%; margin-top:10px;'>
                    <tbody id='list_del_file_sort_{$this->col_name}' >
                        $all_file
                    </tbody>
                </table>
            ";
        }

        if ($show_edit === 'list') {
            return "
            <div style='margin-top:10px;'>
                <ol class='rectangle-list' style=\"counter-reset: li; list-style: none; *list-style: decimal; font: " . $this->filename_size . " 'trebuchet MS', 'lucida sans'; padding: 0; text-shadow: 0 1px 0 rgba(255,255,255,.5);\" id='list_del_file_sort_{$this->col_name}'>
                    {$all_file}
                </ol>
            </div>
            {$sort_able}";
        }

        return "
                <div style='margin-top:10px;'>
                    <ul class='thumbnails' id='list_del_file_sort_{$this->col_name}'>
                        {$all_file}
                    </ul>
                </div>
                {$sort_able}
                ";
    }

    //上傳圖檔，$this->col_name=對應欄位名稱,$col_sn=對應欄位編號,$種類：img,file,$sort=圖片排序,$files_sn="更新編號"
    public function upload_file($upname = 'upfile', $main_width = '1920', $thumb_width = '240', $files_sn = '', $desc = null, $safe_name = false, $hash = false, $return_col = 'file_name', $allow = TadUpFilesMime::DEFAULT_ALLOW_EXTS, $deny = TadUpFilesMime::DEFAULT_DENY_EXTS)
    {
        global $xoopsUser;

        if (!$xoopsUser && !$this->allow_guest) {
            exit;
        }

        $this->upname = $upname;

        if ($hash) {
            $this->set_hash($hash);
        }

        if (empty($main_width)) {
            $main_width = '1920';
        }

        if (empty($thumb_width)) {
            $thumb_width = '240';
        }

        //新增限制允許／不允許檔案類型
        [$allow_arr, $deny_arr] = TadUpFilesMime::buildMimeRules($allow, $deny, function ($ext) {
            return $this->ext2mime($ext);
        });

        //引入上傳物件
        include_once XOOPS_ROOT_PATH . '/modules/tadtools/upload/class.upload.php';

        //取消上傳時間限制
        set_time_limit(0);
        //設置上傳大小
        ini_set('memory_limit', '240M');

        // 更新權限所需模組編號
        $mod_id = $this->permission ? $this->getCurrentModuleId() : 0;

        // 儲存檔案描述與權限、刪除勾選檔案
        $save_description = $this->saveDescriptionsAndPermissions($mod_id);
        $this->deleteCheckedFiles();

        $files = $this->normalizeUploadedFiles($upname);

        // die(var_dump($files));
        $all_files_sn = $all_original_filename = [];
        foreach ($files as $file) {
            if (isset($file['tmp_name']) && !empty($file['tmp_name'])) {
                $this->detect360Exif($file['tmp_name'], $main_width, $thumb_width, true);
            }
            $randStr = Utility::randStr(3);

            //先刪除舊檔
            if (!empty($files_sn)) {
                $this->del_files($files_sn);
            }

            //自動排序
            if (empty($this->sort)) {
                $this->sort = $this->auto_sort();
            }

            //取得檔案
            $file_handle = new \Verot\Upload\Upload($file, 'zh_TW');

            if ($file_handle->uploaded) {
                //檢查副檔名（不可只依賴 MIME 判斷，避免上傳可執行檔）
                if (!$this->is_allowed_upload_name($file['name'], $allow, $deny)) {
                    redirect_header($_SERVER['HTTP_REFERER'] ?? $_SERVER['PHP_SELF'], 3, 'Error: 不允許上傳此類型的檔案 (' . htmlspecialchars((string) $file['name'], ENT_QUOTES, 'UTF-8') . ')');
                    exit;
                }

                //取得副檔名
                $file_ext = $file_handle->file_src_name_ext;
                $ext      = mb_strtolower($file_ext);

                //判斷檔案種類
                $kind = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) ? 'img' : 'file';

                $hash_name    = md5(Utility::randStr(8) . $file['name'] . time());
                $new_filename = $this->resolveUploadBodyName($file_handle->file_src_name_body, $hash_name, $safe_name, $randStr, true);

                //若是圖片才縮圖
                $resize_width = ($kind === 'img' && !empty($main_width)) ? $main_width : 0;
                $this->configureUploadHandle($file_handle, $ext, $new_filename, $allow_arr, $deny_arr, $resize_width, true);

                $path   = ($kind === 'img') ? $this->TadUpFilesImgDir : $this->TadUpFilesDir;
                $readme = ($this->hash) ? "{$path}/{$hash_name}_info.txt" : '';

                $file_handle->process($path);
                $file_handle->auto_create_dir = true;

                $upload_date = date('Y-m-d H:i:s');
                $uid         = is_object($xoopsUser) ? $xoopsUser->uid() : 0;

                //若是圖片才製作小縮圖
                if ($kind === 'img') {
                    $this->configureUploadHandle($file_handle, $ext, $new_filename, $allow_arr, $deny_arr, $thumb_width, false);
                    $file_handle->process($this->TadUpFilesThumbDir);
                    $file_handle->auto_create_dir = true;
                }

                //上傳檔案
                if ($file_handle->processed) {
                    $file_handle->clean();

                    if ($this->hash) {
                        $this->writeHashInfoFile($readme, $file['name']);
                    }

                    $file_name   = $this->resolveStoredFileName($file['name'], $ext, $safe_name, $randStr, true);
                    $description = $desc === null ? $file['name'] : $desc;

                    chmod("{$path}/{$file_name}", 0755);
                    if ($kind === 'img') {
                        chmod("{$this->TadUpFilesThumbDir}/{$file_name}", 0755);
                    }

                    $hash_name = ($this->hash) ? "{$hash_name}.{$ext}" : '';

                    if (empty($files_sn)) {
                        $sql = 'REPLACE INTO `' . $this->TadUpFilesTblName . '` (`col_name`, `col_sn`, `sort`, `kind`, `file_name`, `file_type`, `file_size`, `description`, `counter`, `original_filename`, `sub_dir`, `hash_filename`, `upload_date`, `uid`, `tag`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?, ?)';
                        Utility::query($sql, 'ssisssisssssis', [$this->col_name, $this->col_sn, $this->sort, $kind, $file_name, $file['type'], $file['size'], $description, $file['name'], $this->subdir, $hash_name, $upload_date, $uid, $this->tag], null, null, $this->mysqli) or Utility::web_error($sql, __FILE__, __LINE__);

                        //取得最後新增資料的流水編號
                        $insert_files_sn = $this->getInsertId();

                        // 加入權限
                        if ($this->permission) {
                            $dl_group = Request::getArray('dl_group');
                            foreach ($dl_group['new'] as $groupid) {
                                $gperm_groupid = (int) $groupid;
                                $sql           = 'INSERT INTO `' . $this->prefix('group_permission') . '` (`gperm_groupid`, `gperm_itemid`, `gperm_modid`, `gperm_name`) VALUES (?, ?, ?, ?)';
                                Utility::query($sql, 'iiis', [$gperm_groupid, $insert_files_sn, $mod_id, 'dl_group'], null, null, $this->mysqli) or Utility::web_error($sql, __FILE__, __LINE__);
                            }
                        }
                    } else {
                        $description = isset($save_description[$files_sn]) ? $save_description[$files_sn] : $description;
                        $sql         = 'REPLACE INTO `' . $this->TadUpFilesTblName . '` (`files_sn`, `col_name`, `col_sn`, `sort`, `kind`, `file_name`, `file_type`, `file_size`, `description`, `original_filename`, `sub_dir`, `hash_filename`, `upload_date`, `uid`, `tag`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
                        Utility::query($sql, 'ississsisssssis', [$files_sn, $this->col_name, $this->col_sn, $this->sort, $kind, $file_name, $file['type'], $file['size'], $description, $file['name'], $this->subdir, $hash_name, $upload_date, $uid, $this->tag], null, null, $this->mysqli) or Utility::web_error($sql, __FILE__, __LINE__);
                        $insert_files_sn = $files_sn;
                    }

                    $all_files_sn[]                          = $insert_files_sn;
                    $all_original_filename[$insert_files_sn] = $file['name'];
                } else {
                    redirect_header($_SERVER["HTTP_REFERER"], 3, 'Error:' . $file_handle->error);
                }
            }
            $this->sort = '';
        }

        if ($return_col === 'files_sn') {
            return $all_files_sn;
        } elseif ($return_col === 'original_filename') {
            return $all_original_filename;
        }

        return $file_name;
    }

    /**
     * 取得目前模組的 mid。
     */
    private function getCurrentModuleId()
    {
        $modhandler = xoops_getHandler('module');
        $theModule  = $modhandler->getByDirname($this->dir);

        return is_object($theModule) ? (int) $theModule->mid() : 0;
    }

    /**
     * 更新目前項目既有附件的描述與下載群組權限，並回傳表單送出的描述陣列。
     */
    private function saveDescriptionsAndPermissions($mod_id)
    {
        $save_description = Request::getArray("{$this->upname}_save_description");
        $dl_group         = Request::getArray('dl_group');

        if (empty($save_description)) {
            return $save_description;
        }

        // 只更新屬於目前 col_name／col_sn 的檔案；files_sn 來自表單，不可直接信任
        $own_files_sn = [];
        $sql          = 'SELECT `files_sn` FROM `' . $this->TadUpFilesTblName . '` WHERE `col_name` = ? AND `col_sn` = ?';
        $result       = Utility::query($sql, 'ss', [$this->col_name, $this->col_sn], null, null, $this->mysqli) or Utility::web_error($sql, __FILE__, __LINE__);
        while ($row = $this->fetchRow($result)) {
            $own_files_sn[] = (int) $row[0];
        }

        foreach ($save_description as $save_files_sn => $files_desc) {
            if (!in_array((int) $save_files_sn, $own_files_sn, true)) {
                continue;
            }
            $this->update_col_val($save_files_sn, 'description', $files_desc);
            // 順便更新權限
            if ($this->permission) {
                $sql = 'DELETE FROM `' . $this->prefix('group_permission') . '` WHERE `gperm_itemid` = ? AND `gperm_name` = ?';
                Utility::query($sql, 'is', [$save_files_sn, 'dl_group'], null, null, $this->mysqli) or Utility::web_error($sql, __FILE__, __LINE__);

                foreach ($dl_group[$save_files_sn] as $groupid) {
                    $gperm_groupid = (int) $groupid;
                    $sql           = 'INSERT INTO `' . $this->prefix('group_permission') . '` (`gperm_groupid`, `gperm_itemid`, `gperm_modid`, `gperm_name`) VALUES (?, ?, ?, ?)';
                    Utility::query($sql, 'iiis', [$gperm_groupid, $save_files_sn, $mod_id, 'dl_group'], null, null, $this->mysqli) or Utility::web_error($sql, __FILE__, __LINE__);
                }
            }
        }

        return $save_description;
    }

    /**
     * 刪除表單勾選的附件。
     */
    private function deleteCheckedFiles()
    {
        $del_file = Request::getArray('del_file');
        if (!empty($del_file)) {
            foreach ($del_file as $del_files_sn) {
                $this->del_files($del_files_sn);
            }
        }
    }

    /**
     * 將 $_FILES[$upname] 轉置為單一檔案陣列清單。
     */
    private function normalizeUploadedFiles($upname)
    {
        $files = [];
        foreach ($_FILES[$upname] as $k => $l) {
            foreach ($l as $i => $v) {
                if (!array_key_exists($i, $files)) {
                    $files[$i] = [];
                }
                $files[$i][$k] = $v;
            }
        }

        return $files;
    }

    /**
     * 偵測 360 度相機 EXIF 並設定 tag（必要時調整寬度）。
     */
    private function detect360Exif($file_path, &$main_width = null, &$thumb_width = null, $adjust_size = false)
    {
        if (!function_exists('exif_read_data')) {
            return;
        }
        $exif     = exif_read_data($file_path, null, true);
        $Model360 = ['LG-R105', 'RICOH THETA S'];
        if (in_array($exif['IFD0']['Model'], $Model360)) {
            $this->tag = '360';
            if ($adjust_size) {
                $thumb_width = $thumb_width * 2;
                $main_width  = 0;
            }
        }
    }

    /**
     * 決定上傳檔案儲存時的主檔名（不含副檔名）。
     */
    private function resolveUploadBodyName($src_name_body, $hash_name, $safe_name, $randStr, $apply_custom_and_charset = false)
    {
        if ($this->hash) {
            $new_filename = $hash_name;
        } else {
            $new_filename = ($safe_name) ? "{$this->col_name}_{$this->col_sn}_{$this->sort}_{$randStr}" : $src_name_body;
        }

        if ($apply_custom_and_charset) {
            if ($this->filename != '') {
                $new_filename = $this->filename . '-' . $this->sort;
            }
            if ($this->force_filename != '') {
                $new_filename = $this->force_filename;
            }

            $os_charset = $this->getOsCharset();
            if ($os_charset != _CHARSET) {
                $new_filename = iconv(_CHARSET, $os_charset, $new_filename);
            }
        }

        return $new_filename;
    }

    /**
     * 決定寫入資料庫的檔名（含副檔名）。
     */
    private function resolveStoredFileName($original_name, $ext, $safe_name, $randStr, $apply_custom = false)
    {
        $file_name = ($safe_name) ? "{$this->col_name}_{$this->col_sn}_{$this->sort}_{$randStr}.{$ext}" : $original_name;

        if ($apply_custom) {
            if ($this->filename != '') {
                $file_name = $this->filename . '-' . $this->sort . ".{$ext}";
            }
            if ($this->force_filename != '') {
                $file_name = $this->force_filename . ".{$ext}";
            }
        }

        return $file_name;
    }

    /**
     * 統一設定 Verot Upload 物件的檔名、縮圖與 MIME 限制參數。
     */
    private function configureUploadHandle($file_handle, $ext, $new_filename, $allow_arr, $deny_arr, $resize_width = 0, $disable_no_script = false)
    {
        $file_handle->file_safe_name = false;
        $file_handle->mime_check     = true;
        $file_handle->file_overwrite = true;
        if ($disable_no_script) {
            $file_handle->no_script = false;
        }
        $file_handle->file_new_name_ext  = $ext;
        $file_handle->file_new_name_body = $new_filename;

        if (!empty($resize_width) && $file_handle->image_src_x > $resize_width) {
            $file_handle->image_resize  = true;
            $file_handle->image_x       = $resize_width;
            $file_handle->image_ratio_y = true;
        }

        if (!empty($allow_arr)) {
            $file_handle->allowed = $allow_arr;
        }
        if (!empty($deny_arr)) {
            $file_handle->forbidden = $deny_arr;
        }
    }

    /**
     * 寫入加密檔名對應的原始檔名說明檔。
     */
    private function writeHashInfoFile($readme, $original_name)
    {
        $fp = fopen($readme, 'wb');
        fwrite($fp, $original_name);
        fclose($fp);
    }

    /**
     * 匯入時依設定建立軟連結或複製實體檔案。
     */
    private function copyOrLinkFile($from, $destination, $link, $only_import2db)
    {
        if ($only_import2db) {
            return true;
        }

        return $link ? symlink($from, $destination) : copy($from, $destination);
    }

    //複製、匯入單一檔案，$this->col_name=對應欄位名稱,$col_sn=對應欄位編號,$種類：img,file,$sort=圖片排序,$files_sn="更新編號"
    public function import_one_file($from = '', $filename_new = '', $main_width = '1920', $thumb_width = '240', $files_sn = '', $desc = '', $safe_name = false, $hash = false, $link = false, $only_import2db = false)
    {
        global $xoopsUser;

        if (!$xoopsUser && !$this->allow_guest) {
            exit;
        }
        //取消上傳時間限制
        set_time_limit(0);
        //設置上傳大小
        ini_set('memory_limit', '1024M');

        //自動排序
        if (empty($this->sort)) {
            $this->sort = $this->auto_sort();
        }

        if (is_array($from)) {
            $ext      = substr(strrchr($from['name'], '.'), 1);
            $filename = empty($filename_new) ? $from['name'] : "{$filename_new}.{$ext}";
            $type     = $from['type'];
            $size     = $from['size'];
            $from     = $from['tmp_name'];
        } else {
            $filename = empty($filename_new) ? Utility::get_basename($from) : $filename_new;
            $type     = $this->mime_content_type($filename);
            $size     = filesize($from);
            $ext      = substr(strrchr($filename, '.'), 1);
        }

        //取得副檔名
        // $ext_arr = explode('.', $filename);
        // foreach ($ext_arr as $val) {
        //     $ext = mb_strtolower($val);
        // }

        //判斷檔案種類
        if ($ext === 'jpg' or $ext === 'jpeg' or $ext === 'png' or $ext === 'gif') {
            $kind = 'img';
        } else {
            $kind = 'file';
        }

        if (empty($main_width)) {
            $main_width = '1920';
        }

        if (empty($thumb_width)) {
            $thumb_width = '240';
        }

        if ($hash) {
            $this->set_hash($hash);
        }

        if (!$only_import2db) {
            //先刪除舊檔
            if (!empty($files_sn)) {
                $this->del_files($files_sn);
            }
        }

        $randStr      = Utility::randStr(3);
        $path         = ($kind === 'img') ? $this->TadUpFilesImgDir : $this->TadUpFilesDir;
        $new_filename = ($safe_name) ? "{$this->col_name}_{$this->col_sn}_{$this->sort}_{$randStr}.{$ext}" : $filename;

        Utility::mk_dir($path);

        $readme    = '';
        $hash_name = md5(Utility::randStr(8) . $filename . time());
        if ($this->hash) {
            $hash_filename = $hash_name . '.' . $ext;
            $readme        = "{$path}/{$hash_name}_info.txt";
            $this->writeHashInfoFile($readme, $filename);
        } else {
            $hash_filename = $new_filename;
        }

        $upload_date = date('Y-m-d H:i:s');
        $uid         = is_object($xoopsUser) ? $xoopsUser->uid() : 0;

        //若是圖片才縮圖
        if ($kind === 'img' and !empty($main_width)) {
            $filename  = Utility::auto_charset($filename);
            $new_thumb = $this->TadUpFilesThumbDir . '/' . $hash_filename;

            if (!$only_import2db && file_exists($path . '/' . $hash_filename)) {
                unlink($path . '/' . $hash_filename);
            }

            $this->detect360Exif($from);

            //複製檔案
            Utility::generateThumbnail($from, $new_thumb, $thumb_width);

            $copy_or_link = $this->copyOrLinkFile($from, $path . '/' . $hash_filename, $link, $only_import2db);

            if ($copy_or_link or $only_import2db) {
                if ($desc === false) {
                    $description = '';
                } else {
                    $description = (empty($files_sn) and empty($desc)) ? $filename : $desc;
                }
                if (empty($files_sn)) {
                    $sql = 'REPLACE INTO `' . $this->TadUpFilesTblName . '` (`col_name`, `col_sn`, `sort`, `kind`, `file_name`, `file_type`, `file_size`, `description`, `counter`, `original_filename`, `sub_dir`, `hash_filename`, `upload_date`, `uid`, `tag`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?, ?)';
                    Utility::query($sql, 'ssisssisssssis', [$this->col_name, $this->col_sn, $this->sort, $kind, $new_filename, $type, $size, $description, $filename, $this->subdir, $hash_name . '.' . $ext, $upload_date, $uid, $this->tag], true, false, $this->mysqli) or Utility::web_error($sql, __FILE__, __LINE__);
                    //取得最後新增資料的流水編號
                    $files_sn = $this->getInsertId();
                } else {
                    $sql = 'REPLACE INTO `' . $this->TadUpFilesTblName . '` (`files_sn`, `col_name`, `col_sn`, `sort`, `kind`, `file_name`, `file_type`, `file_size`, `description`, `counter`, `original_filename`, `sub_dir`, `hash_filename`, `upload_date`, `uid`, `tag`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
                    Utility::query($sql, 'ississsisissssis', [$files_sn, $this->col_name, $this->col_sn, $this->sort, $kind, $new_filename, $type, $size, $description, 0, $filename, $this->subdir, $hash_name . '.' . $ext, $upload_date, $uid, $this->tag], true, false, $this->mysqli) or Utility::web_error($sql, __FILE__, __LINE__);
                }
                $this->sort = '';
            }
        } else {
            $copy_or_link = $this->copyOrLinkFile($from, $path . '/' . $hash_filename, $link, $only_import2db);
            if ($copy_or_link or $only_import2db) {
                $filename    = Utility::auto_charset($filename);
                $description = (empty($files_sn) or empty($desc)) ? $filename : $desc;

                if (empty($files_sn)) {
                    $sql = 'INSERT INTO `' . $this->TadUpFilesTblName . '` (`col_name`, `col_sn`, `sort`, `kind`, `file_name`, `file_type`, `file_size`, `description`, `original_filename`, `sub_dir`, `hash_filename`, `upload_date`, `uid`, `tag`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
                    Utility::query($sql, 'ssisssisssssis', [$this->col_name, $this->col_sn, $this->sort, $kind, $new_filename, $type, $size, $description, $filename, $this->subdir, $hash_name . '.' . $ext, $upload_date, $uid, $this->tag], true, false, $this->mysqli) or Utility::web_error($sql, __FILE__, __LINE__);
                    //取得最後新增資料的流水編號
                    $files_sn = $this->getInsertId();
                } else {
                    $sql = 'REPLACE INTO `' . $this->TadUpFilesTblName . '` (`files_sn`, `col_name`, `col_sn`, `sort`, `kind`, `file_name`, `file_type`, `file_size`, `description`, `original_filename`, `sub_dir`, `hash_filename`, `upload_date`, `uid`, `tag`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
                    Utility::query($sql, 'ississsisssssis', [$files_sn, $this->col_name, $this->col_sn, $this->sort, $kind, $new_filename, $type, $size, $description, $filename, $this->subdir, $hash_name . '.' . $ext, $upload_date, $uid, $this->tag], true, false, $this->mysqli) or Utility::web_error($sql, __FILE__, __LINE__);
                }

                $this->sort = '';
            }
        }

        //die('new_thumb:'.$new_thumb);

        return $files_sn;
    }

    //檔案格式
    protected function mime_content_type($filename)
    {
        return TadUpFilesMime::mimeContentType($filename);
    }

    //上傳單一檔案，$this->col_name=對應欄位名稱,$col_sn=對應欄位編號,$種類：img,file,$sort=圖片排序,$files_sn="更新編號"
    public function upload_one_file($name = '', $tmp_name = '', $type = '', $size = '', $main_width = '1280', $thumb_width = '120', $files_sn = '', $desc = '', $safe_name = false, $hash = false, $allow = TadUpFilesMime::DEFAULT_ALLOW_EXTS, $deny = TadUpFilesMime::DEFAULT_DENY_EXTS)
    {
        global $xoopsUser;
        if (!$xoopsUser && !$this->allow_guest) {
            exit;
        }
        if (empty($main_width)) {
            $main_width = '1280';
        }

        if (empty($thumb_width)) {
            $thumb_width = '120';
        }

        if ($hash) {
            $this->set_hash($hash);
        }

        //引入上傳物件
        include_once XOOPS_ROOT_PATH . '/modules/tadtools/upload/class.upload.php';

        //取消上傳時間限制
        set_time_limit(0);
        //設置上傳大小
        ini_set('memory_limit', '200M');

        //先刪除舊檔
        if (!empty($files_sn)) {
            $this->del_files($files_sn);
        }

        //自動排序
        if (empty($this->sort)) {
            $this->sort = $this->auto_sort();
        }

        //新增限制允許／不允許檔案類型
        [$allow_arr, $deny_arr] = TadUpFilesMime::buildMimeRules($allow, $deny, function ($ext) {
            return $this->ext2mime($ext);
        });

        // 寫入資料庫時已用 prepared statement 綁定，不可再跳脫（否則含引號的檔名會多出反斜線）
        $file['name']     = $name;
        $file['tmp_name'] = $tmp_name;
        $file['type']     = $type;
        $file['size']     = $size;

        //取得檔案
        $file_handle = new \Verot\Upload\Upload($file, 'zh_TW');

        if ($file_handle->uploaded) {
            //檢查副檔名（不可只依賴 MIME 判斷，避免上傳可執行檔）
            if (!$this->is_allowed_upload_name($name, $allow, $deny)) {
                redirect_header($_SERVER['HTTP_REFERER'] ?? $_SERVER['PHP_SELF'], 3, 'Error: 不允許上傳此類型的檔案 (' . htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') . ')');
                exit;
            }

            //取得副檔名
            $ext  = mb_strtolower($file_handle->file_src_name_ext);
            $kind = in_array($ext, ['jpg', 'jpeg', 'png', 'gif'], true) ? 'img' : 'file';

            $hash_name    = md5(Utility::randStr(8) . $name . time());
            $randStr      = Utility::randStr(3);
            $new_filename = $this->resolveUploadBodyName($file_handle->file_src_name_body, $hash_name, $safe_name, $randStr, false);

            //若是圖片才縮圖
            $resize_width = ($kind === 'img' && !empty($main_width)) ? $main_width : 0;
            $this->configureUploadHandle($file_handle, $ext, $new_filename, $allow_arr, $deny_arr, $resize_width, false);

            $path   = ($kind === 'img') ? $this->TadUpFilesImgDir : $this->TadUpFilesDir;
            $readme = ($this->hash) ? "{$path}/{$hash_name}_info.txt" : '';

            $file_handle->process($path);
            $file_handle->auto_create_dir = true;

            $upload_date = date('Y-m-d H:i:s');
            $uid         = is_object($xoopsUser) ? $xoopsUser->uid() : 0;

            //若是圖片才製作小縮圖
            if ($kind === 'img') {
                $this->configureUploadHandle($file_handle, $ext, $new_filename, $allow_arr, $deny_arr, $thumb_width, false);
                $file_handle->process($this->TadUpFilesThumbDir);
                $file_handle->auto_create_dir = true;
                $this->detect360Exif($file['tmp_name']);
            }

            //上傳檔案
            if ($file_handle->processed) {
                $file_handle->clean();

                if ($this->hash) {
                    $this->writeHashInfoFile($readme, $name);
                }

                $file_name = $this->resolveStoredFileName($name, $ext, $safe_name, $randStr, false);

                chmod("{$path}/{$file_name}", 0755);
                if ($kind === 'img') {
                    chmod("{$this->TadUpFilesThumbDir}/{$file_name}", 0755);
                }

                $description  = (empty($files_sn) or empty($desc)) ? $file['name'] : $desc;
                $db_hash_name = $this->hash ? "{$hash_name}.{$ext}" : '';
                if (empty($files_sn)) {
                    if ($this->col_name && $this->col_sn) {
                        $sql = 'INSERT INTO `' . $this->TadUpFilesTblName . '` (`col_name`, `col_sn`, `sort`, `kind`, `file_name`, `file_type`, `file_size`, `description`, `original_filename`, `sub_dir`, `hash_filename`, `upload_date`, `uid`, `tag`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
                        Utility::query($sql, 'ssisssisssssis', [$this->col_name, $this->col_sn, $this->sort, $kind, $file_name, $file['type'], $file['size'], $description, $file['name'], $this->subdir, $db_hash_name, $upload_date, $uid, $this->tag], null, null, $this->mysqli) or Utility::web_error($sql, __FILE__, __LINE__);
                        $files_sn = $this->getInsertId();
                    } else {
                        redirect_header($_SERVER['PHP_SELF'], 3, 'Error: empty $this->col_name(' . $this->col_name . ') || $this->col_sn(' . $this->col_sn . ')');
                    }
                } else {
                    $sql = 'REPLACE INTO `' . $this->TadUpFilesTblName . '` (`files_sn`, `col_name`, `col_sn`, `sort`, `kind`, `file_name`, `file_type`, `file_size`, `description`, `original_filename`, `sub_dir`, `hash_filename`, `upload_date`, `uid`, `tag`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
                    Utility::query($sql, 'ississsisssssis', [$files_sn, $this->col_name, $this->col_sn, $this->sort, $kind, $file_name, $file['type'], $file['size'], $description, $file['name'], $this->subdir, $db_hash_name, $upload_date, $uid, $this->tag], null, null, $this->mysqli) or Utility::web_error($sql, __FILE__, __LINE__);
                }
            } else {
                redirect_header($_SERVER['PHP_SELF'], 3, 'Error:' . $file_handle->error);
            }
        }
        $this->sort = '';

        if ($desc !== null) {
            $this->update_col_val($files_sn, 'description', $desc);
        }

        return $files_sn;
    }

    //自動編號
    public function auto_sort()
    {
        $sql    = 'SELECT MAX(sort) FROM `' . $this->TadUpFilesTblName . '` WHERE `col_name` = ? AND `col_sn` = ?';
        $result = Utility::query($sql, 'ss', [$this->col_name, $this->col_sn], null, null, $this->mysqli) or Utility::web_error($sql, __FILE__, __LINE__);

        $max = $this->fetchRow($result)[0] ?? null;

        return ++$max;
    }

    //更新某個欄位值
    public function update_col_val($files_sn = '', $col = '', $val = '')
    {
        $col = Utility::check_string($col);

        $sql = 'UPDATE `' . $this->TadUpFilesTblName . '` SET `' . $col . '` = ? WHERE `files_sn` = ?';
        Utility::query($sql, 'si', [$val, $files_sn], null, null, $this->mysqli) or Utility::web_error($sql, __FILE__, __LINE__);
        return true;
    }

    //取得最後一次刪除失敗原因
    public function get_del_error()
    {
        return $this->del_error;
    }

    //刪除實體檔案
    public function del_files($files_sn = '', $trash_can_table = '', $force = false, $thumb_dir = '')
    {
        global $xoopsUser;

        xoops_loadLanguage('main', 'tadtools');
        $this->del_error = '';

        if (!$xoopsUser && !$this->allow_guest) {
            $this->del_error = _TUF_DEL_NEED_LOGIN;

            return 0;
        }
        $mod_id  = $this->getCurrentModuleId();
        $isAdmin = ($xoopsUser && $mod_id > 0) ? $xoopsUser->isAdmin($mod_id) : ($xoopsUser ? $xoopsUser->isAdmin() : false);
        $my_uid  = $xoopsUser ? $xoopsUser->uid() : 0;

        $del_what = '';
        $params   = [];
        $types    = '';

        if (!empty($files_sn)) {
            $del_what = '`files_sn`=?';
            $params[] = $files_sn;
            $types .= 'i';
        } elseif (!empty($this->col_name) && !empty($this->col_sn)) {
            $del_what = '`col_name`=? AND `col_sn`=?';
            $params[] = $this->col_name;
            $params[] = $this->col_sn;
            // col_sn 可能是 "5-16-4" 這類字串，不可用整數綁定（會變成 5 而誤刪）
            $types .= 'ss';

            if (!empty($this->sort)) {
                $del_what .= ' AND `sort`=?';
                $params[] = $this->sort;
                $types .= 'i';
            }
        }

        if (empty($del_what)) {
            $this->del_error = _TUF_DEL_INVALID_PARAM;

            return 0;
        }

        $sql    = "SELECT * FROM `{$this->TadUpFilesTblName}` WHERE {$del_what}";
        $result = Utility::query($sql, $types, $params, null, null, $this->mysqli) or die($sql);

        $del_amount    = 0;
        $matched_rows  = 0;
        $denied_uid    = 0;
        while ($all = $this->fetchArray($result)) {
            $matched_rows++;
            $row_files_sn  = $all['files_sn'];
            $uid           = $all['uid'];
            $can_delete    = $isAdmin || ($my_uid > 0 && (int) $uid === (int) $my_uid) || ($this->allow_guest && empty($uid)) || $force;
            if (!$can_delete) {
                $denied_uid = (int) $uid;
                continue;
            }

            $this->set_col($all['col_name'], $all['col_sn'], $all['sort']);

            if (!empty($trash_can_table)) {
                $sql = 'REPLACE INTO `' . $this->prefix($trash_can_table) . '` SELECT * FROM `' . $this->TadUpFilesTblName . '` WHERE `files_sn` = ?';
                Utility::query($sql, 'i', [$row_files_sn], null, null, $this->mysqli) or die($sql);
            }
            $del_sql = 'DELETE FROM `' . $this->TadUpFilesTblName . '` WHERE `files_sn` = ?';
            Utility::query($del_sql, 'i', [$row_files_sn], null, null, $this->mysqli) or die($del_sql);

            $this->unlinkPhysicalFiles($all['kind'], $all['sub_dir'], $thumb_dir, $all['file_name'], $all['hash_filename'], $row_files_sn);
            $del_amount++;
        }

        if ($del_amount === 0) {
            if ($matched_rows === 0) {
                $this->del_error = _TUF_DEL_NOT_FOUND;
            } elseif ($denied_uid > 0) {
                $uploader_name   = $this->resolveUserName($denied_uid);
                $this->del_error = !empty($uploader_name) ? sprintf(_TM_FILE_DEL_BY, $uploader_name, $uploader_name) : _TAD_PERMISSION_DENIED;
            } else {
                $this->del_error = _TAD_PERMISSION_DENIED;
            }
        }

        return $del_amount;
    }

    /**
     * 刪除指定附件對應的實體檔案、縮圖、加密說明檔與暫存目錄。
     */
    private function unlinkPhysicalFiles($kind, $sub_dir, $thumb_dir, $file_name, $hash_filename, $files_sn)
    {
        // sub_dir 是上傳時的子目錄（與 add_file_counter() 的 set_dir('subdir') 相同），
        // 實體檔位於「子目錄＋file／image 目錄」之下
        $sub_dir = (string) $sub_dir;
        $unlink  = function ($path) {
            if (is_file($path)) {
                unlink($path);
            }
        };
        if ($kind === 'img') {
            $image_dir = $sub_dir . $this->image_dir;
            if (empty($thumb_dir)) {
                $thumbs_dir = $sub_dir . $this->thumbs_dir;
            } else {
                // 以斜線開頭時相對於子目錄（ajax_file.php 傳入的 thumbs_dir），否則相對於圖片目錄
                $thumbs_dir = $thumb_dir[0] === '/' ? $sub_dir . $thumb_dir : $image_dir . '/' . $thumb_dir;
            }
            $unlink(XOOPS_ROOT_PATH . "/uploads/{$this->dir}{$image_dir}/{$file_name}");
            $unlink(XOOPS_ROOT_PATH . "/uploads/{$this->dir}{$thumbs_dir}/{$file_name}");
            if (!empty($hash_filename)) {
                $unlink(XOOPS_ROOT_PATH . "/uploads/{$this->dir}{$image_dir}/{$hash_filename}");
                $unlink(XOOPS_ROOT_PATH . "/uploads/{$this->dir}{$thumbs_dir}/{$hash_filename}");
            }
        } else {
            $file_dir = $sub_dir . $this->file_dir;
            $unlink(XOOPS_ROOT_PATH . "/uploads/{$this->dir}{$file_dir}/{$file_name}");
            if (!empty($hash_filename)) {
                $unlink(XOOPS_ROOT_PATH . "/uploads/{$this->dir}{$file_dir}/{$hash_filename}");
            }
        }

        $f = explode('.', $hash_filename);
        if (file_exists("{$this->TadUpFilesDir}/{$f[0]}_info.txt")) {
            unlink("{$this->TadUpFilesDir}/{$f[0]}_info.txt");
        }

        $tmp_dir = XOOPS_ROOT_PATH . "/uploads/{$this->dir}/tmp/{$files_sn}";
        Utility::delete_directory($tmp_dir);
    }

    //改檔名
    public function rename_file($files_sn = '', $new_name = '')
    {
        if (empty($files_sn)) {
            return;
        }

        $file = $this->get_file($files_sn);

        if ($file[$files_sn]['kind'] === 'img') {
            //die('asss');
            $file = $this->get_pic_file('images', 'dir', $files_sn);

            rename($file, $this->TadUpFilesImgDir . "/{$new_name}");

            $file = $this->get_pic_file('thumb', 'dir', $files_sn);
            rename($file, $this->TadUpFilesThumbDir . "/{$new_name}");
        } else {
            $file = $this->get_pic_file('file', 'dir', $files_sn);
            rename($file, $this->TadUpFilesDir . "/{$new_name}");
        }
        $this->update_col_val($files_sn, 'file_name', $new_name);
    }

    // 取得檔案網址
    public function get_files_url($files_sn = '', $limit = null, $path = null, $hash = false, $desc_as_name = false, $keyword = '', $only_keyword = false, $target = '_self', $my_where = '', $file_sn_key = true)
    {
        $files_url = null;
        $files     = $this->get_file($files_sn, $limit, $path, $hash, $desc_as_name, $keyword, $only_keyword, $target, $my_where, $file_sn_key);
        $i         = 0;
        foreach ($files as $files_sn => $file) {
            $files_url['image'][$i]    = $file['path'];
            $files_url['thumb'][$i]    = $file['tb_path'];
            $files_url['files_sn'][$i] = (int) $files_sn;
            $i++;
        }
        return $files_url;
    }

    //取得檔案
    public function get_file($files_sn = '', $limit = null, $path = null, $hash = false, $desc_as_name = false, $keyword = '', $only_keyword = false, $target = '_self', $my_where = '', $file_sn_key = true)
    {
        $files     = [];
        $types     = '';
        $params    = [];
        $and_sort  = (!empty($this->sort)) ? " and `sort`='{$this->sort}'" : '';
        $andLimit  = (!empty($limit)) ? "limit 0 , {$limit}" : '';
        $link_path = $path === null ? htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8') : $path; // PHP_SELF 可被 path info 夾帶引號

        if ($hash) {
            $this->set_hash($hash);
        }

        if (empty($files_sn) and !empty($this->files_sn)) {
            $files_sn = $this->files_sn;
        }

        if ($my_where) {
            $where = "where $my_where";
        } elseif (is_array($files_sn)) {
            $sn_ids = array_values(array_filter(array_map('intval', $files_sn), static function ($sn) {
                return $sn > 0;
            }));
            if (empty($sn_ids)) {
                return [];
            }
            $where = "where `files_sn` in(" . implode(',', $sn_ids) . ")";
        } elseif (!empty($files_sn)) {
            $sn_ids = array_values(array_filter(array_map('intval', explode(',', (string) $files_sn)), static function ($sn) {
                return $sn > 0;
            }));
            if (empty($sn_ids)) {
                return [];
            }
            $where = (count($sn_ids) === 1) ? "where `files_sn`='{$sn_ids[0]}'" : "where `files_sn` in(" . implode(',', $sn_ids) . ")";
        } else {
            $types   = 'ss';
            $params  = [(string) $this->col_name, (string) $this->col_sn];
            $and_tag = '';
            if ($this->tag) {
                $and_tag  = 'and `tag`=?';
                $types   .= 's';
                $params[] = (string) $this->tag;
            }
            $where = "where `col_name`=? and `col_sn`=? $and_sort $and_tag order by sort $andLimit";
        }

        $sql = "SELECT * FROM `{$this->TadUpFilesTblName}` $where";
        if (empty($params)) {
            // 自訂條件（$my_where）可能含有問號，不走參數綁定
            $result = $this->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);
        } else {
            $result = Utility::query($sql, $types, $params, null, null, $this->mysqli) or Utility::web_error($sql, __FILE__, __LINE__);
        }

        $i = 0;
        while ($all = $this->fetchArray($result)) {
            $item = $this->buildGetFileItem($all, $link_path, $desc_as_name, $keyword, $only_keyword, $target);
            if ($item === null) {
                continue;
            }
            $key         = $file_sn_key ? $all['files_sn'] : $i;
            $files[$key] = $item;
            $i++;
        }

        return $files;
    }

    /**
     * 將單筆資料列組裝為 get_file() 回傳陣列格式（關鍵字過濾不符時回傳 null）。
     */
    private function buildGetFileItem($all, $link_path, $desc_as_name, $keyword, $only_keyword, $target)
    {
        $files_sn          = $all['files_sn'];
        $kind              = $all['kind'];
        $sort              = $all['sort'];
        $file_name         = $all['file_name'];
        $file_type         = $all['file_type'];
        $file_size         = $all['file_size'];
        $counter           = $all['counter'];
        $description       = $all['description'];
        $original_filename = $all['original_filename'];
        $hash_filename     = $all['hash_filename'];
        $upload_date       = $all['upload_date'];
        $uid               = $all['uid'];
        $tag               = $all['tag'];

        $show_file_name = ($desc_as_name and !empty($description)) ? $description : $original_filename;
        // 說明與檔名由使用者輸入：$h_desc、$h_name 是拼進下面 HTML 用的跳脫版本，陣列裡的原始欄位維持原值
        $h_desc = htmlspecialchars((string) $description, ENT_QUOTES, 'UTF-8');
        $h_name = htmlspecialchars((string) $show_file_name, ENT_QUOTES, 'UTF-8');
        if (!empty($keyword)) {
            if (mb_strrpos($show_file_name, $keyword) !== false) {
                $h_keyword      = htmlspecialchars((string) $keyword, ENT_QUOTES, 'UTF-8');
                $h_name         = str_replace($h_keyword, "<span class='keyword'>{$h_keyword}</span>", $h_name);
                $show_file_name = str_replace($keyword, "<span class='keyword'>{$keyword}</span>", $show_file_name);
            } elseif ($only_keyword) {
                return null;
            }
        }

        $ext_arr = explode('.', $original_filename);
        $item    = [
            'show_file_name'    => $show_file_name,
            'files_sn'          => $files_sn,
            'kind'              => $kind,
            'sort'              => $sort,
            'file_name'         => $file_name,
            'file_type'         => $file_type,
            'file_size'         => $file_size,
            'counter'           => $counter,
            'description'       => $description,
            'original_filename' => $original_filename,
            'hash_filename'     => $hash_filename,
            'upload_date'       => $upload_date,
            'uid'               => $uid,
            'ext'               => $original_filename ? mb_strtolower(array_pop($ext_arr)) : '',
            'uid_name'          => $this->resolveUserName($uid),
            'tag'               => $tag,
        ];

        $mark = strpos($link_path, '?') !== false ? '&' : '?';

        // 2025/09/25 為無障礙修改
        $js_dl_url = empty($this->download_url) ? "javascript:void(0)" : $this->download_url . "&files_sn=$files_sn";

        // fn 經 $_GET 與 add_file_counter() urldecode 解碼兩次，所以編碼兩次；編碼後檔名裡的引號、&、# 不會破壞網址或屬性
        $fn          = rawurlencode(rawurlencode((string) $original_filename));
        $dl_url      = empty($this->download_url) ? "{$link_path}{$mark}op=tufdl&files_sn=$files_sn&fn=$fn" : $this->download_url . "&files_sn=$files_sn&fn=$fn";
        $full_dl_url = $dl_url;

        if ($kind === 'img') {
            $stored_name = $this->hash ? $hash_filename : $file_name;
            $pic_name    = $this->TadUpFilesImgUrl . "/{$stored_name}";
            $thumb_pic   = $this->TadUpFilesThumbUrl . "/{$stored_name}";

            if (!file_exists($this->TadUpFilesThumbDir . "/{$stored_name}")) {
                Utility::mk_dir($this->TadUpFilesThumbDir);
                Utility::generateThumbnail($this->TadUpFilesImgDir . "/{$stored_name}", $this->TadUpFilesThumbDir . "/{$stored_name}", $this->thumb_width);
            }

            $fancyboxset   = "fancybox_{$this->col_name} fancybox_{$this->col_name}{$this->col_sn} $tag";
            $rel           = ($tag == '360') ? "data-fancybox-type='iframe'" : "rel='f{$this->col_name}'";
            $h_dl_url      = htmlspecialchars($dl_url, ENT_QUOTES, 'UTF-8');
            $show_dl_url   = $this->show_path ? "($h_dl_url)" : '';
            $show_pic_name = $this->show_path ? "($pic_name)" : '';

            $item['link']               = "<a href='{$h_dl_url}' title='{$h_desc}{$show_dl_url}' {$rel} class='{$fancyboxset}'><img src='{$pic_name}' alt='{$h_desc}' title='{$h_desc}'></a>";
            $item['path']               = $pic_name;
            $item['url']                = "<a href='{$pic_name}' title='{$h_desc}{$show_pic_name}' {$rel} class='{$fancyboxset}'>{$h_name}</a>";
            $item['tb_link']            = "<a href='{$h_dl_url}' title='{$h_desc}{$show_dl_url}' {$rel} class='{$fancyboxset}'><img src='$thumb_pic' alt='{$h_desc}' title='{$h_desc}'></a>";
            $item['tb_path']            = $thumb_pic;
            $item['tb_url']             = "<a href='{$h_dl_url}' title='{$h_desc}{$show_dl_url}' {$rel} class='{$fancyboxset}'>{$h_desc}</a>";
            $item['original_file_path'] = $this->TadUpFilesImgUrl . "/{$stored_name}";
            $item['physical_file_path'] = $this->TadUpFilesImgDir . "/{$stored_name}";

            //將附檔強制轉小寫
            $thumb_pic_ext     = mb_strtolower(mb_substr($thumb_pic, -3));
            $item['thumb_pic'] = mb_substr($thumb_pic, 0, -3) . $thumb_pic_ext;
        } else {
            $fext        = strtolower(pathinfo($original_filename, PATHINFO_EXTENSION));
            $is_inline   = ($fext == 'pdf' and !$this->pdf_force_dl);
            $fancyboxset = $is_inline ? "fancybox_{$this->col_name} fancybox_{$this->col_name}{$this->col_sn}" : '';
            $rel         = $is_inline ? "rel='f{$this->col_name}'" : '';
            $dl_url      = $is_inline ? $dl_url : $js_dl_url;
            $h_dl_url    = htmlspecialchars($dl_url, ENT_QUOTES, 'UTF-8');
            $of          = \urlencode($original_filename);
            $onclick     = $is_inline ? '' : "onclick=\"{$this->dl_function_name}($files_sn, '$of')\"";
            $stored_name = $this->hash ? $hash_filename : $file_name;

            $item['thumb_pic']          = XOOPS_URL . "/modules/tadtools/images/mimetype/{$fext}.png";
            // 2025/09/25 為無障礙修改
            $item['url']                = "<a href='{$h_dl_url}' class='$fext' $onclick title='{$h_desc}' {$rel} class='{$fancyboxset}' data-fancybox-type='iframe'>{$h_name}</a>";
            $title                      = "title='{$fext}格式下載'";
            $item['link']               = "<a href='{$h_dl_url}' class='$fext' $onclick target='{$target}' $title>{$h_name}</a>";
            $item['path']               = "{$dl_url}";
            $item['dl_url']             = $dl_url;
            $item['original_file_path'] = $this->TadUpFilesUrl . "/{$stored_name}";
            $item['physical_file_path'] = $this->TadUpFilesDir . "/{$stored_name}";
        }

        $item['original_filename'] = $original_filename;
        $item['full_dl_url']       = $full_dl_url;
        $item['show_file_name']    = $show_file_name;
        $item['text_link']         = "{$show_file_name} : {$full_dl_url}";
        $h_full_dl_url             = htmlspecialchars($full_dl_url, ENT_QUOTES, 'UTF-8');
        $item['html_link']         = "{$h_name} : <a href=\"{$h_full_dl_url}\">{$h_full_dl_url}</a>";

        return $item;
    }

    //取得smarty用的檔案陣列
    public function get_file_for_smarty($files_sn = '', $limit = null, $path = null, $remove_blank = false)
    {
        $and_sort = (!empty($this->sort)) ? " and `sort`='{$this->sort}'" : '';
        $andLimit = (!empty($limit)) ? "limit 0 , {$limit}" : '';

        // 2025/09/25 為無障礙修改
        $link_path = $path === null ? htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8') : $path; // PHP_SELF 可被 path info 夾帶引號

        if (empty($files_sn) and !empty($this->files_sn)) {
            $files_sn = $this->files_sn;
        }

        if (is_array($files_sn)) {
            $where = 'WHERE `files_sn` IN (' . implode(',', array_fill(0, count($files_sn), '?')) . ')';
        } else {
            $where = ($files_sn) ? 'WHERE `files_sn`=?' : 'WHERE `col_name`=? AND `col_sn`=? ' . $and_sort . ' ORDER BY sort ' . $andLimit;
        }

        $sql    = 'SELECT * FROM `' . $this->TadUpFilesTblName . '` ' . $where;
        $params = is_array($files_sn) ? $files_sn : ($files_sn ? [$files_sn] : [$this->col_name, $this->col_sn]);
        $result = Utility::query($sql, is_array($files_sn) ? str_repeat('s', count($files_sn)) : ($files_sn ? 'i' : 'ss'), $params, null, null, $this->mysqli) or Utility::web_error($sql, __FILE__, __LINE__);

        $i     = 0;
        $files = [];
        while ($all = $this->fetchArray($result)) {
            $row_sn            = $all['files_sn'];
            $kind              = $all['kind'];
            $file_name         = $all['file_name'];
            $description       = $all['description'];
            $original_filename = $all['original_filename'];

            // 移除實體檔案不存在的紀錄
            $check_dir = ($kind === 'img') ? $this->TadUpFilesImgDir : $this->TadUpFilesDir;
            if ($remove_blank and !file_exists("{$check_dir}/{$file_name}")) {
                $sql = 'DELETE FROM `' . $this->TadUpFilesTblName . '` WHERE `files_sn` = ?';
                Utility::query($sql, 'i', [$row_sn], null, null, $this->mysqli) or Utility::web_error($sql, __FILE__, __LINE__);

                continue;
            }
            $files[$i]['files_sn']          = $row_sn;
            $files[$i]['kind']              = $kind;
            $files[$i]['sort']              = $all['sort'];
            $files[$i]['file_name']         = $file_name;
            $files[$i]['file_type']         = $all['file_type'];
            $files[$i]['file_size']         = $all['file_size'];
            $files[$i]['counter']           = $all['counter'];
            $files[$i]['description']       = $description;
            $files[$i]['original_filename'] = $original_filename;

            // 2025/09/25 為無障礙修改
            $fn     = rawurlencode(rawurlencode((string) $original_filename));
            $dl_url = empty($this->download_url) ? "{$link_path}?op=tufdl&files_sn=$row_sn&fn=$fn" : $this->download_url . "&files_sn=$row_sn&fn=$fn";
            // 說明與檔名由使用者輸入，拼進 HTML 前跳脫；陣列裡的原始欄位維持原值
            $h_dl_url = htmlspecialchars($dl_url, ENT_QUOTES, 'UTF-8');
            $h_desc   = htmlspecialchars((string) $description, ENT_QUOTES, 'UTF-8');
            $h_name   = htmlspecialchars((string) $original_filename, ENT_QUOTES, 'UTF-8');

            if ($kind === 'img') {
                $pic_name  = $this->TadUpFilesImgUrl . "/{$file_name}";
                $thumb_pic = $this->TadUpFilesThumbUrl . "/{$file_name}";

                $files[$i]['link']    = "<a href='{$h_dl_url}' title='{$h_desc}' rel='lytebox'><img src='{$pic_name}' alt='{$h_desc}' title='{$h_desc}' rel='lytebox'></a>";
                $files[$i]['path']    = $pic_name;
                $files[$i]['url']     = "<a href='{$h_dl_url}' title='{$h_desc} (另開新視窗)' target='_blank'>{$h_desc}</a>";
                $files[$i]['tb_link'] = "<a href='{$h_dl_url}' title='{$h_desc}' rel='lytebox'><img src='$thumb_pic' alt='{$h_desc}' title='{$h_desc}'></a>";
                $files[$i]['tb_path'] = $thumb_pic;
                $files[$i]['tb_url']  = "<a href='{$h_dl_url}' title='{$h_desc}' rel='lytebox'>{$h_desc}</a>";
            } else {
                // 2025/09/25 為無障礙修改
                $fext              = strtolower(pathinfo((string) $original_filename, PATHINFO_EXTENSION));
                $of                = \urlencode($original_filename);
                $files[$i]['link'] = "<a href='{$h_dl_url}' class='$fext' onclick=\"{$this->dl_function_name}($row_sn, '$of');\">{$h_name}</a>";
                $files[$i]['path'] = "{$dl_url}";
            }
            $i++;
        }

        return $files;
    }

    //取得單一圖片 $kind=images（大圖）,thumb（小圖）,file（檔案）$kind="url","dir"
    public function get_pic_file($showkind = 'images', $show_kind = 'url', $files_sn = '', $hash = false)
    {
        if ((empty($this->col_sn) or empty($this->col_name)) and empty($files_sn)) {
            return;
        }
        if ($hash) {
            $this->set_hash($hash);
        }

        $and_sort = !empty($this->sort) ? ' AND `sort`=?' : '';
        $and_kind = $showkind == 'file' ? " AND `kind`='file'" : " AND `kind`='img'";

        if ($files_sn) {
            $where  = 'WHERE `files_sn`=?' . $and_kind . ' ORDER BY sort LIMIT 0,1';
            $params = [$files_sn];
            $types  = 'i';
        } else {
            $where  = 'WHERE `col_name`=? AND `col_sn`=?' . $and_sort . $and_kind . ' ORDER BY sort LIMIT 0,1';
            $params = [$this->col_name, $this->col_sn];
            $types  = 'ss';

            if (!empty($this->sort)) {
                $params[] = $this->sort;
                $types .= 'i';
            }
        }

        $sql    = 'SELECT * FROM `' . $this->TadUpFilesTblName . '` ' . $where;
        $result = Utility::query($sql, $types, $params, null, null, $this->mysqli) or Utility::web_error($sql, __FILE__, __LINE__);

        $files = '';
        while ($all = $this->fetchArray($result)) {
            $file_name = $this->hash ? $all['hash_filename'] : $all['file_name'];
            if ($showkind === 'thumb') {
                $path  = ($show_kind === 'dir') ? $this->TadUpFilesThumbDir : $this->TadUpFilesThumbUrl;
                $files = (file_exists("{$this->TadUpFilesThumbDir}/{$file_name}")) ? "{$path}/{$file_name}" : '';
            } elseif ($showkind === 'file') {
                $path  = ($show_kind === 'dir') ? $this->TadUpFilesDir : $this->TadUpFilesUrl;
                $files = (file_exists("{$this->TadUpFilesDir}/{$file_name}")) ? "{$path}/{$file_name}" : '';
            } else {
                $path  = ($show_kind === 'dir') ? $this->TadUpFilesImgDir : $this->TadUpFilesImgUrl;
                $files = (file_exists("{$this->TadUpFilesImgDir}/{$file_name}")) ? "{$path}/{$file_name}" : '';
            }
        }

        return $files;
    }

    //取得檔案數
    public function get_file_amount()
    {
        $sql    = 'SELECT COUNT(*) FROM `' . $this->TadUpFilesTblName . '` WHERE `col_name` = ? AND `col_sn` = ?';
        $result = Utility::query($sql, 'ss', [$this->col_name, $this->col_sn], null, null, $this->mysqli) or Utility::web_error($sql, __FILE__, __LINE__);

        $amount = $this->fetchRow($result)[0] ?? null;

        return $amount;
    }

    //取得附檔或附圖 $show_mode=filename , small,playSpeed=3000 or 0
    public function show_files($upname = '', $thumb = true, $show_mode = '', $show_description = false, $show_dl = false, $limit = null, $path = null, $hash = false, $playSpeed = 0, $desc_as_name = false, $keyword = '', $only_keyword = false, $target = '_self')
    {
        $this->upname = $upname;
        $all_files    = $this->loadShowModeStylesheet($show_mode);

        if ($hash) {
            $this->set_hash($hash);
        }
        $playSpeed = empty($playSpeed) ? 0 : $playSpeed;
        $autoPlay  = !empty($playSpeed);

        if ($this->showFancyBox) {
            $glightbox = new GLightbox(".fancybox_{$this->col_name}", '1920', '1080');
            $all_files .= ($show_mode === 'file_text_url' or $show_mode === 'file_url') ? '' : $glightbox->render(false, false, $autoPlay, $playSpeed);
        }

        $file_arr = $this->get_file(null, $limit, $path, $hash, $desc_as_name, $keyword, $only_keyword, $target);

        Utility::test($file_arr, 'file_arr', 'dd');
        if (empty($file_arr)) {
            return;
        }

        $file_arr_amount = count($file_arr);
        $describedby     = $this->thumb_desc ? "aria-describedby='{$this->thumb_desc}'" : '';
        $i               = 1;

        if ($show_mode === 'app') {
            $all_files = [];
        } elseif ($show_mode === 'file_url') {
            $all_files .= '<ul class="tuf-icon" ' . $describedby . '>';
        } elseif ($show_mode === 'file_text_url' or $show_mode === 'small') {
            $all_files .= '';
        } elseif ($show_mode === 'filename') {
            $all_files .= "<ol class='rectangle-list' style=\"counter-reset: li; list-style: none; *list-style: decimal; font: " . $this->filename_size . " 'trebuchet MS', 'lucida sans'; padding: 0; text-shadow: 0 1px 0 rgba(255,255,255,.5);\">";
        } else {
            $all_files .= '<ul class="tuf-icon" ' . $describedby . '>';
        }

        foreach ($file_arr as $files_sn => $file_info) {
            if ($show_mode === 'app') {
                $all_files[] = ['url' => $file_info['original_file_path'], 'file_name' => $file_info['show_file_name'], 'dl_url' => $file_info['full_dl_url']];
            } elseif ($show_mode === 'filename') {
                $all_files .= $this->renderShowFilesFilenameItem($file_info);
            } elseif ($show_mode === 'file_url') {
                $all_files .= "<li>{$file_info['html_link']}</li>";
            } elseif ($show_mode === 'file_text_url') {
                $all_files .= htmlspecialchars((string) $file_info['text_link'], ENT_QUOTES, 'UTF-8') . ',';
            } else {
                $all_files .= $this->renderShowFilesThumbItem($file_info, $files_sn, $i, $file_arr_amount, $thumb, $show_mode, $show_description, $show_dl, $target);
            }
            $i++;
        }

        $download_file_js = $this->showDownloadFileJs ? $this->downloadFileJs($path) : '';

        return $this->wrapShowFilesFooter($show_mode, $all_files, $download_file_js);
    }

    /**
     * 依 show_mode 載入對應 CSS（若無 $xoTheme 則回傳 <link> 標籤）。
     */
    private function loadShowModeStylesheet($show_mode)
    {
        global $xoTheme;

        $cssMap = [
            'small'    => 'modules/tadtools/css/iconize.css',
            'filename' => 'modules/tadtools/css/rounded-list.css',
        ];
        if (!isset($cssMap[$show_mode])) {
            return '';
        }

        if ($xoTheme) {
            $xoTheme->addStylesheet($cssMap[$show_mode]);

            return '';
        }

        return '<link rel="stylesheet" type="text/css" media="all" title="Style sheet" href="' . XOOPS_URL . '/' . $cssMap[$show_mode] . '">';
    }

    /**
     * 渲染 show_mode='filename' 單筆項目。
     */
    private function renderShowFilesFilenameItem($file_info)
    {
        if ($file_info['kind'] === 'file') {
            return "<li> {$file_info['link']} </li>";
        }

        if ($file_info['tag'] == '360') {
            $linkto = XOOPS_URL . "/modules/tadtools/360.php?photo={$file_info['path']}";

            return "<li> <a href='{$linkto}' class='fancybox_{$this->col_name}' data-fancybox-type='iframe'>" . htmlspecialchars((string) $file_info['original_filename'], ENT_QUOTES, 'UTF-8') . "</a> </li>";
        }

        return "<li> {$file_info['url']}</li>";
    }

    /**
     * 解析 show_files 縮圖／小圖示模式下的連結、燈箱 class、縮圖路徑與 CSS。
     */
    private function resolveShowFileMediaAttrs($file_info, $files_sn, $fext, $thumb, $js_filename, $linkto)
    {
        if ($file_info['kind'] === 'file') {
            $thumb_pic = XOOPS_URL . "/modules/tadtools/images/mimetype/{$fext}.png";
            if (!\file_exists(XOOPS_ROOT_PATH . "/modules/tadtools/images/mimetype/{$fext}.png")) {
                $thumb_pic = XOOPS_URL . "/modules/tadtools/images/mimetype/none.png";
            }

            if ($fext === 'mp4' or $fext === 'flv' or $fext === '3gp' or $fext === 'mp3' or $fext === 'm4a') {
                if ($this->showFancyBox) {
                    $fancyboxset = "fancybox_{$this->col_name} fancybox_{$this->col_name}{$this->col_sn}";
                    $rel         = "data-fancybox-type='iframe'";
                } else {
                    $fancyboxset = '';
                    $rel         = 'onclick="' . $this->dl_function_name . '(' . $files_sn . ', ' . $js_filename . ')"';
                }
                $linkto = XOOPS_URL . "/modules/tadtools/video.php?file_name={$file_info['original_file_path']}";
            } elseif ($fext === 'pdf' && $this->pdf_force_dl != 1) {
                $fancyboxset = "fancybox_{$this->col_name} fancybox_{$this->col_name}{$this->col_sn}";
                $rel         = "data-fancybox-type='iframe'";
                $linkto      = $file_info['path'];
            } elseif ($fext === 'jpg' or $fext === 'gif' or $fext === 'png' or $fext === 'jpeg') {
                $fancyboxset = "fancybox_{$this->col_name} fancybox_{$this->col_name}{$this->col_sn}";
                if ($file_info['tag'] == '360') {
                    $rel    = "data-fancybox-type='iframe'";
                    $linkto = XOOPS_URL . "/modules/tadtools/360.php?photo={$file_info['path']}";
                } else {
                    $rel = "rel='f{$this->col_name}'";
                }
            } else {
                $fancyboxset = '';
                $rel         = 'onclick="' . $this->dl_function_name . '(' . $files_sn . ', ' . $js_filename . ')"';
            }
            $thumb_css = $this->thumb_css == '' ? 'background-color: transparent;' : $this->thumb_css;

            return [$thumb_pic, $linkto, $fancyboxset, $rel, $thumb_css];
        }

        $thumb_pic = ($thumb) ? $file_info['tb_path'] : $file_info['path'];
        if ($this->showFancyBox) {
            $fancyboxset = "fancybox_{$this->col_name} fancybox_{$this->col_name}{$this->col_sn}";
            if ($file_info['tag'] == '360') {
                $rel    = "data-fancybox-type='iframe'";
                $linkto = XOOPS_URL . "/modules/tadtools/360.php?photo={$file_info['path']}";
            } else {
                $rel = "rel='f{$this->col_name}'";
            }
        } else {
            $fancyboxset = $rel = '';
        }
        //將附檔強制轉小寫
        $thumb_pic_ext = mb_strtolower(mb_substr($thumb_pic, -3));
        $thumb_pic     = mb_substr($thumb_pic, 0, -3) . $thumb_pic_ext;
        $linkto_ext    = mb_strtolower(mb_substr($linkto, -3));
        $linkto        = mb_substr($linkto, 0, -3) . $linkto_ext;
        $thumb_css     = $this->thumb_css == '' ? 'background-color: #cfcfcf; background-size: contain;border-radius: 5px;' : $this->thumb_css;

        return [$thumb_pic, $linkto, $fancyboxset, $rel, $thumb_css];
    }

    /**
     * 渲染 show_files 預設縮圖或 small 模式的單筆項目。
     */
    private function renderShowFilesThumbItem($file_info, $files_sn, $i, $file_arr_amount, $thumb, $show_mode, $show_description, $show_dl, $target)
    {
        $linkto      = $file_info['path'];
        $description = empty($file_info['description']) ? $file_info['original_filename'] : $file_info['description'];
        // 說明與原始檔名由使用者輸入，下面會拼進 HTML 屬性、內文與 onclick，先跳脫
        $description = htmlspecialchars((string) $description, ENT_QUOTES, 'UTF-8');
        $js_filename = htmlspecialchars(json_encode((string) $file_info['original_filename'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');
        $fext        = strtolower(pathinfo($file_info['physical_file_path'], PATHINFO_EXTENSION));

        [$thumb_pic, $linkto, $fancyboxset, $rel, $thumb_css] = $this->resolveShowFileMediaAttrs($file_info, $files_sn, $fext, $thumb, $js_filename, $linkto);

        //下載次數顯示
        $show_dl_txt = ($show_dl) ? "<span class='label label-info'>{$file_info['counter']}</span>" : '';

        //描述顯示
        if ($show_description) {
            $show_description_txt = $this->show_number ? "圖{$i}" : "<div class='file_description' style='font-weight: normal; font-size: 0.8em; word-break: break-all; line-height: 1.2; margin: 4px auto 4px 0px; text-align: left;'>{$i}) {$description} {$show_dl_txt}</div>";
        } else {
            $show_description_txt = (string) ($show_dl_txt);
        }

        $wcag_txt    = $i == 1 ? " ({$this->album_title}照片，共{$file_arr_amount}張)" : '';
        $description = $this->show_number ? "{$this->thumb_title}圖{$i}/{$file_arr_amount}{$wcag_txt}" : $description;

        $w          = (int) $this->show_width;
        $h          = (int) $this->show_height;
        $bgs        = $this->background_size;
        $item_h     = !empty($show_description) ? $h + $this->desc_height : $h;
        $dl_or_view = $fancyboxset ? '於彈跳視窗觀看：' : '下載：';
        $bs_data    = $_SESSION['bootstrap'] == 5 ? "data-bs-toggle='tooltip' data-bs-placement='top' data-bs-original-title='{$description}'" : "data-toggle='tooltip' data-placement='top' data-original-title='{$description}'";

        if ($fext === 'jpg' or $fext === 'gif' or $fext === 'png' or $fext === 'jpeg') {
            $title = "aria-label='{$dl_or_view}{$description}'";
        } else {
            $filename = htmlspecialchars(str_replace(".{$fext}", "", (string) $file_info['original_filename']), ENT_QUOTES, 'UTF-8');
            $title    = "title='{$filename} ({$fext}格式)'";
        }

        if ($show_mode === 'small') {
            return "<a href='{$linkto}#{$description}' {$bs_data} class='iconize $fext {$fancyboxset}' {$rel}><span class='sr-only visually-hidden'>{$dl_or_view}{$description}</span></a> ";
        }

        return "
                        <li class='tuf-icon-item' style='width:{$w}px;height:{$item_h}px;float:left;list-style:none;{$this->other_css}'>
                        <a href='{$linkto}' class='thumbnail $fext {$fancyboxset}' target='{$target}' $title {$rel} style=\"display:inline-block; width: {$w}px; height: {$h}px; overflow: hidden; margin-bottom: 4px; {$thumb_css}\"><img src='{$thumb_pic}' alt='{$description}' style='width: 100%; height: 100%; object-fit: {$bgs};'>
                        </a>{$show_description_txt}
                        </li>";
    }

    /**
     * 依 show_mode 補上結尾標籤與下載 JS。
     */
    private function wrapShowFilesFooter($show_mode, $all_files, $download_file_js)
    {
        if ($show_mode === 'file_url') {
            return $all_files . '</ul>';
        }
        if ($show_mode === 'file_text_url' or $show_mode === 'app') {
            return $all_files;
        }
        if ($show_mode === 'small') {
            return $all_files . $download_file_js;
        }
        if ($show_mode === 'filename') {
            return $all_files . "</ol><div style='clear:both;'></div>$download_file_js";
        }

        return $all_files . "</ul><div style='clear:both;'></div>$download_file_js";
    }

    public function downloadFileJs($path = null)
    {
        $link_path        = $path === null ? htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8') : $path; // PHP_SELF 可被 path info 夾帶引號
        $mark             = strpos($link_path, '?') !== false ? '&' : '?';
        $download_url     = empty($this->download_url) ? "{$link_path}{$mark}" : $this->download_url;
        $download_file_js = "<script>
            function {$this->dl_function_name}(sn, filname) {
                const link = document.createElement('a');

                // 後端給 filname（已 urlencode）
                // 前端用 decodeURIComponent() 還原成人類可讀的檔名
                const decodedName = decodeURIComponent(filname);
                link.href = '{$download_url}op=tufdl&files_sn='+sn+'&fn='+filname;
                link.download = decodedName;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            }
            </script>";
        return $download_file_js;
    }

    //取得單一檔案資料
    public function get_one_file($files_sn = '')
    {
        $sql    = 'SELECT * FROM `' . $this->TadUpFilesTblName . '` WHERE `files_sn` = ?';
        $result = Utility::query($sql, 'i', [(int) $files_sn], null, null, $this->mysqli) or Utility::web_error($sql, __FILE__, __LINE__);
        $all    = $this->fetchArray($result);
        return $all;
    }

    protected function filesize2bytes($str)
    {
        return TadUpFilesMime::filesizeToBytes($str);
    }

    // 檢查上傳檔名的副檔名是否允許：須在允許清單內、不可在禁止清單內，主檔名也不可夾帶可執行副檔名（如 shell.php.jpg）
    protected function is_allowed_upload_name($filename, $allow = '', $deny = '')
    {
        return TadUpFilesMime::isAllowedUploadName($filename, $allow, $deny);
    }

    protected function ext2mime($ext)
    {
        return TadUpFilesMime::ext2mime($ext);
    }

    public function files_count($where = '')
    {
        if (!empty($where)) {
            $sql    = "select count(*) from `{$this->TadUpFilesTblName}`  where $where";
            $result = $this->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);
        } else {
            $sql    = 'SELECT COUNT(*) FROM `' . $this->TadUpFilesTblName . '` WHERE `col_name`=? AND `col_sn`=?';
            $result = Utility::query($sql, 'ss', [$this->col_name, $this->col_sn], null, null, $this->mysqli) or Utility::web_error($sql, __FILE__, __LINE__);
        }
        $row   = $this->fetchRow($result);
        $count = $row[0];

        return $count;
    }

    //下載並新增計數器
    public function add_file_counter($files_sn = '', $hash = false, $force = false, $path = '', $can_groupid = [], $can_uid = [], $prefix = '', $fn = '')
    {
        // 下載頁不一定載入過 tadtools 語言檔，檔案不存在等訊息會用到
        xoops_loadLanguage('main', 'tadtools');

        if (empty($fn)) {
            $fn = Request::getString('fn');
        }
        $fn = \urldecode($fn);

        $this->checkDownloadPermission($files_sn, $can_groupid, $can_uid);

        $file = $this->get_one_file($files_sn);

        Utility::test($file, 'file', 'dd');

        if ($file['original_filename'] != $fn) {
            redirect_header($_SERVER['PHP_SELF'], 3, "下載檔名錯誤");
            return;
        }

        $this->set_dir('subdir', $file['sub_dir']);
        if ($hash) {
            $this->set_hash($hash);
        }

        $mimetype      = $file['file_type'];
        $real_filename = $file['original_filename'] ? $file['original_filename'] : $file['description'];
        $dl_name       = ($this->hash) ? $file['hash_filename'] : str_replace(['/', '|', '\\', '?', '"', '*', ':', '<', '>'], '', $file['file_name']);

        // 瀏覽 PDF 或影音時會分段讀取，只在第一段計次
        if (Downloader::isFirstRequest()) {
            $sql = 'UPDATE `' . $this->TadUpFilesTblName . '` SET `counter` = `counter` + 1 WHERE `files_sn` = ?';
            Utility::query($sql, 'i', [(int) $files_sn], null, null, $this->mysqli) or Utility::web_error($sql, __FILE__, __LINE__);
        }

        $file_hd_saved = ($file['kind'] === 'img') ? "{$this->TadUpFilesImgDir}/{$dl_name}" : "{$this->TadUpFilesDir}/{$dl_name}";
        $os_charset    = $this->getOsCharset();

        if (function_exists('mb_http_output')) {
            mb_http_output('pass');
        }

        // 為了無礙，改成下載
        $force_arr = $this->pdf_force_dl ? ['application/pdf', 'audio/mp3', 'video/mp4', 'audio/mp4'] : [];
        $force     = ($file['kind'] == 'img' or in_array($mimetype, $force_arr)) ? true : $force;

        if ($force) {
            $this->streamDownloadFile($file_hd_saved, $real_filename, $mimetype, $os_charset, $prefix);
        } else {
            $this->sendOrCopyDownloadFile($file, $file_hd_saved, $real_filename, $os_charset, $path);
        }
    }

    /**
     * 檢查目前使用者是否具下載權限。
     */
    private function checkDownloadPermission(&$files_sn, $can_groupid, $can_uid)
    {
        global $xoopsUser;

        if ($this->permission) {
            $files_sn = (int) $files_sn;
            $sql      = 'SELECT `gperm_groupid` FROM `' . $this->prefix('group_permission') . '` WHERE `gperm_name` = ? AND `gperm_itemid` = ? ORDER BY `gperm_groupid`';
            $result   = Utility::query($sql, 'si', ['dl_group', $files_sn], null, null, $this->mysqli) or Utility::web_error($sql, __FILE__, __LINE__);

            $gperm_groupid_arr = [];
            while ($fetch_row = $this->fetchRow($result)) {
                list($gperm_groupid) = $fetch_row;
                $gperm_groupid_arr[] = $gperm_groupid;
            }

            if (!empty($gperm_groupid_arr)) {
                //取得目前使用者的群組編號
                $groups = $xoopsUser ? $xoopsUser->getGroups() : [XOOPS_GROUP_ANONYMOUS];

                if (!array_intersect($groups, $gperm_groupid_arr)) {
                    redirect_header(XOOPS_URL, 3, '無權限，不在可讀群組中');
                }
            }
        } elseif (!empty($can_groupid)) {
            $groups = $xoopsUser ? $xoopsUser->getGroups() : [XOOPS_GROUP_ANONYMOUS];
            if (!array_intersect($groups, (array) $can_groupid)) {
                redirect_header(XOOPS_URL, 3, '無權限，不在可讀群組中');
            }
        } elseif (!empty($can_uid)) {
            $now_uid = $xoopsUser ? $xoopsUser->uid() : 0;
            if (!in_array($now_uid, $can_uid)) {
                redirect_header(XOOPS_URL, 3, '無權限，不在可讀使用者中');
            }
        }
    }

    /**
     * 以 HTTP 串流方式強制下載實體檔案。
     */
    private function streamDownloadFile($file_hd_saved, $real_filename, $mimetype, $os_charset, $prefix)
    {
        if (!\file_exists($file_hd_saved)) {
            redirect_header($_SERVER['PHP_SELF'], 3, _TUF_FILE_DOES_NOT_EXIST);
        }

        if ($os_charset != _CHARSET) {
            $file_display  = mb_convert_encoding($real_filename, $os_charset, _CHARSET);
            $file_hd_saved = mb_convert_encoding($file_hd_saved, $os_charset, _CHARSET);
        } else {
            $file_display = $real_filename;
        }
        if ($prefix) {
            $file_display = $prefix . '-' . $file_display;
        }

        $file_display = str_replace(['/', '|', '\\', '?', '"', '*', ':', '<', '>'], '', $file_display);
        while (ob_get_level()) {
            ob_end_clean();
        }
        header('Expires: 0');
        header('Content-Type: ' . $mimetype);
        header('HTTP/1.1 200 OK');
        if (preg_match("/MSIE ([0-9]\.[0-9]{1,2})/", $_SERVER['HTTP_USER_AGENT'])) {
            header('Content-Disposition: inline; filename="' . $file_display . '"');
            header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
            header('Pragma: public');
        } else {
            header('Content-Disposition: attachment; filename="' . $file_display . '"');
            header('Pragma: no-cache');
        }
        header('Content-Transfer-Encoding: binary');
        header('Content-Length: ' . filesize($file_hd_saved));

        ob_clean();
        $handle = fopen($file_hd_saved, 'rb');

        set_time_limit(0);
        while (!feof($handle)) {
            echo fread($handle, 4096);
            flush();
        }
        fclose($handle);
        exit;
    }

    /**
     * 直接輸出檔案，PDF 與影音可在瀏覽器內開啟；有指定路徑時改為複製到該路徑。
     */
    private function sendOrCopyDownloadFile($file, $file_hd_saved, $real_filename, $os_charset, $path)
    {
        $tmp_dir = XOOPS_ROOT_PATH . "/uploads/{$this->dir}/tmp/{$file['files_sn']}";

        if (empty($path)) {
            if (!is_file($file_hd_saved)) {
                redirect_header($_SERVER['PHP_SELF'], 3, _TUF_FILE_DOES_NOT_EXIST);
                exit;
            }
            // 舊版會複製到公開目錄再轉址，留下的副本不受下載權限管制，順便清除
            Utility::delete_directory($tmp_dir);
            Downloader::send($file_hd_saved, $real_filename, $this->mime_content_type($real_filename), true);
        }

        if ($os_charset != _CHARSET) {
            //若網站和主機編碼不同，則將 $file_display (真實檔名) 轉為主機編碼，以便等一下建立檔案
            $file_display  = iconv(_CHARSET, $os_charset, $real_filename);
            $file_hd_saved = iconv(_CHARSET, $os_charset, $file_hd_saved);
        } else {
            $file_display = $real_filename;
        }
        $file_display = str_replace(['/', '|', '\\', '?', '"', '*', ':', '<', '>'], '', $file_display);

        Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/{$this->dir}");
        Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/{$this->dir}/tmp");
        Utility::mk_dir($tmp_dir);
        $tmp_file = $tmp_dir . '/' . $file_display;

        if (!file_exists($tmp_file)) {
            if (!copy($file_hd_saved, $tmp_file)) {
                redirect_header($_SERVER['PHP_SELF'], 10, "COPY ERROR: copy $file_hd_saved to $tmp_file fail!");
            }
        }

        if (mb_substr($path, -1) === '/') {
            $path = mb_substr($path, 0, -1);
        }
        if (!is_dir($path)) {
            Utility::mk_dir($path);
        }
        rename($tmp_file, $path . '/' . $file_display);
        exit;
    }

    /**
     * 取得檔案系統使用的編碼（PHP 7.1 起 Windows 原生支援 UTF-8 檔名 API，不再轉為 Big5）。
     */
    private function getOsCharset()
    {
        if (PHP_VERSION_ID >= 70100 || PATH_SEPARATOR === ':') {
            return 'UTF-8';
        }

        return 'Big5';
    }
}
