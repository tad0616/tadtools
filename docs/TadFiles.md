# TadFiles 使用說明與遷移指引

`TadFiles` 負責模組附件的上傳、顯示、下載、排序與刪除，用來取代 `TadUpFiles`。tadtools 4.1.3 起提供，需要 PHP 8.3 以上，同時支援 XOOPS 2.5.x 與 2.7.x。

- **資料不用轉換**：沿用原本的 `{模組}_files_center` 資料表與 `uploads/{模組}` 目錄，兩個類別可以讀寫同一批檔案。
- **一次換一個模組**：還沒換的模組照常使用 `TadUpFiles`。換過的模組要還原時，把程式改回原本的版本就好。
- **`TadUpFiles` 會保留**：只修正錯誤，不再增加功能。新模組請直接使用 `TadFiles`。

## 目錄

1. [快速開始](#1-快速開始)
2. [模組設定](#2-模組設定)
3. [常用寫法](#3-常用寫法)
4. [轉移步驟](#4-轉移步驟)
5. [方法對照](#5-方法對照)
6. [參數對照](#6-參數對照)
7. [樣板與前端名稱對照](#7-樣板與前端名稱對照)
8. [與舊類別不同的地方](#8-與舊類別不同的地方)
9. [錯誤處理](#9-錯誤處理)

已經改用 `TadFiles` 的模組可以當範例：

| 模組 | 可以參考的寫法 |
|---|---|
| dinfo | 最基本的上傳與顯示 |
| tad_form | 一張表單有多個上傳欄位、`3-9-4` 這種複合編號、下載前檢查權限 |
| tad_uploader | 加密檔名、每個檔案存成不同項目、換檔、匯入主機上的檔案 |
| tad_themes | 自訂目錄、沿用舊樣板的陣列鍵名、匯入已在目錄內的圖檔 |

---

## 1. 快速開始

```php
use XoopsModules\Tadtools\TadFiles;

$attach = TadFiles::module('tadnews')->item('nsn', $nsn);

// 表單頁：上傳欄位，以及既有檔案的編輯清單（表單要設 enctype="multipart/form-data"）
$xoopsTpl->assign('upform', $attach->form('upfile'));

// 儲存：先驗證 token，主資料存好、取得編號後再呼叫
$attach->saveFormOrRedirect('upfile');

// 內容頁
$xoopsTpl->assign('files', $attach->render(mode: 'filename'));

// 下載：op=tufdl
TadFiles::module('tadnews')->downloadOrRedirect(Request::getInt('files_sn'));

// 刪除內容時一併刪除附件（已自行檢查權限）
$attach->deleteAll(force: true);
```

- 建議使用具名參數，例如 `render(mode: 'filename', limit: 5)`，只寫需要改的項目，不用依序填滿。
- `form()`、`editList()`、`render()` 回傳 HTML，樣板直接輸出 `<{$upform}>`，不要加 `|escape`。
- `item()` 的編號一律當成字串，`5`、`'5'`、`'3-9-4'` 都可以。新增資料時還沒有編號，傳空值就會顯示空白的上傳欄位。

---

## 2. 模組設定

目錄、檔名加密等設定集中在 `TadFiles::module()`，不用每次呼叫時重複設定。

| 參數 | 預設 | 說明 | 舊寫法 |
|---|---|---|---|
| `dirname` | 必填 | 模組目錄名稱 | `new TadUpFiles('模組')` |
| `subdir` | `''` | 子目錄，例如 `"/{$sn}"` | `set_dir('subdir', …)` |
| `fileDir` | `/file` | 一般檔案的目錄 | `set_dir('file', …)` |
| `imageDir` | `/image` | 圖片的目錄 | `set_dir('image', …)` |
| `thumbDir` | `/image/.thumbs` | 縮圖的目錄 | `set_dir('thumbs', …)` |
| `tablePrefix` | 同 `dirname` | 附件資料表前綴 | `set_db_prefix()` |
| `hashed` | `false` | 實體檔以加密檔名存放 | `set_hash(true)`、各方法的 `$hash` |
| `guests` | `false` | 允許訪客上傳，以及刪除訪客上傳的檔案 | `set_var('allow_guest', true)` |
| `groupPermission` | `false` | 逐檔設定可下載的群組 | `set_var('permission', true)` |
| `tag` | `''` | 只讀取此註記的檔案，新增時寫入此註記 | `set_var('tag', …)` |
| `downloadPage` | 目前頁面 | 處理下載的頁面 | `set_download_url()`、各方法的 `$path` |
| `forceDownload` | `false` | 一律下載，PDF 不在瀏覽器或燈箱內開啟 | `add_file_counter()` 的 `$force` |
| `connection` | 本站 | 外部資料庫連線（mysqli），只能觀看 | `set_var('mysqli', …)` |
| `connectionPrefix` | `xx` | 外部資料庫的資料表前綴 | `set_var('mysqli_prefix', …)` |

**目錄設定要照抄原本的值。** 路徑是把各段文字直接接起來，原本沒有開頭斜線的，新的也不要加。例如 dinfo 原本寫 `'1/123456'`，檔案就在 `uploads/dinfo1/123456/file`，加上斜線反而會找不到舊檔案。

只想改其中一項時使用 `with()`，原本的物件不會變：

```php
$files = TadFiles::module('tad_form')->with(guests: true);
```

### 在模組內集中設定

在 `class/Tools.php` 加一個方法，全模組都從這裡取得附件物件。這裡也檢查 tadtools 版本，因為手動上傳更新模組時，不會檢查 tadtools 是否已升級。

```php
use XoopsModules\Tadtools\TadFiles;

//附件工具，tadtools 版本不足時提示升級
public static function tad_files($subdir = '')
{
    if (!class_exists(TadFiles::class)) {
        xoops_loadLanguage('main', '模組');
        redirect_header(XOOPS_URL . '/', 5, _MD_模組_NEED_TADTOOLS);
    }

    return TadFiles::module('模組', $subdir);
}
```

```php
// xoops_version.php
$modversion['min_tadtools'] = '4.1.3';

// language/tchinese_utf8/main.php
define('_MD_模組_NEED_TADTOOLS', '此功能需要 TadTools 4.1.3 以上版本，請先升級 TadTools 模組。');
```

**區塊不能只靠這個檢查。** 區塊可能放在首頁，版本不足時會從首頁導向首頁，整個網站都打不開。會用到附件的區塊要先自行判斷，不符合時改顯示簡單內容或回傳空陣列（範例見 `tad_form/blocks/tad_one_form.php`）：

```php
if (!class_exists('XoopsModules\Tadtools\TadFiles')) {
    return [];
}
```

---

## 3. 常用寫法

以下範例的 `$attach` 都是 `Tools::tad_files()->item('nsn', $nsn)`。

### 上傳表單

```php
$attach->form(
    'upfile',
    edit: 'list',              // 既有檔案的樣式：full（預設，含說明）、list（檔名）、thumb（縮圖）、none（不顯示）
    maxFiles: 1,               // 一次最多選幾個檔案，0 為不限
    accept: '.pdf,.jpg',       // 選檔視窗的篩選，伺服器端仍要在 saveForm() 設定 allow
    required: true,            // 沒有既有檔案時必須選檔，搭配 FormValidator
    maxSize: 10,               // 單一檔案上限（MB）
);
```

其他參數：`thumbs`（清單顯示縮圖）、`names`（清單顯示檔名）、`hint`（排序說明）、`reload`（刪除後重新整理）、`id`（欄位 id）。

只要顯示既有檔案的編輯清單時，使用 `editList()`。

> **能看到編輯清單的人就能刪除、排序與旋轉清單內的檔案。** 請先確認使用者可以管理這筆資料，再呼叫 `editList()` 或 `edit` 不是 `none` 的 `form()`。

### 儲存

```php
// 失敗時顯示原因並返回上一頁
$result = $attach->saveFormOrRedirect('upfile', maxWidth: 1280, allow: 'pdf;jpg;png');

$result->ids();             // 這次上傳的 files_sn
$result->last();            // 最後一個檔案（FileRecord），沒有上傳時為 null
$result->lastFileName();    // 最後一個檔案的檔名，沒有上傳時為空字串
```

`saveForm()` 會依序更新說明與下載權限、刪除勾選的檔案、儲存上傳的檔案。**不會驗證 token**，請在呼叫前自行驗證。

| 選項 | 預設 | 說明 |
|---|---|---|
| `maxWidth` | 1920 | 圖片寬度上限，0 為不縮小 |
| `thumbWidth` | 240 | 縮圖寬度 |
| `description` | `null` | `null` 用原始檔名當說明，`''` 不填說明 |
| `keepName` | `false` | 以原始檔名存放；預設使用不會重複的安全檔名 |
| `fileName` | `''` | 指定存放的主檔名，可用 `{sort}` 代表排序 |
| `replace` | `null` | 要取代的 files_sn，保留原編號 |
| `allow` | 一般文件、圖片、影音 | 允許的副檔名，以分號隔開 |
| `deny` | 可執行檔等 | 禁止的副檔名，以分號隔開 |

**同時還要儲存其他資料時，不要用 `saveFormOrRedirect()`**，否則檔案不合格會讓後面的資料沒有存到。先把資料都存好，最後再顯示檔案的錯誤：

```php
use XoopsModules\Tadtools\TadFiles\TadFilesException;

$errors = [];
foreach ($cols as $csn) {
    try {
        Tools::tad_files()->item('csn', $csn)->saveForm("upload{$csn}");
    } catch (TadFilesException $e) {
        $errors[] = $e->getMessage();
    }
}
// …儲存其他欄位…
if ($errors) {
    redirect_header($url, 5, implode('<br>', array_map(TadFiles::escape(...), $errors)));
}
```

合格的檔案仍會儲存，只有不合格的檔案會列在錯誤訊息裡。

### 顯示

```php
$attach->render('filename');                                    // 編號檔名清單
$attach->render('thumb', description: true, width: 200);        // 縮圖加說明
$attach->render('small');                                       // 小圖示
```

| `mode` | 外觀 |
|---|---|
| `thumb`（預設） | 縮圖牆，非圖片顯示檔案類型圖示 |
| `filename` | 編號檔名清單 |
| `small` | 一排小圖示 |
| `url` | 檔名與網址 |
| `text` | 純文字的檔名與網址，以逗號隔開 |

沒有檔案時回傳空字串，樣板可以用 `<{if $files}>` 判斷。

### 自行排版

內建樣式不合用時，用 `list()` 取得資料陣列，不需要自己寫 SQL：

```php
$xoopsTpl->assign('photos', $attach->list(kind: 'img'));
```

```smarty
<{foreach $photos as $photo}>
    <a href="<{$photo.url|escape}>"><img src="<{$photo.thumb_url|escape}>" alt="<{$photo.name|escape}>"></a>
<{/foreach}>
```

陣列內都是原始值，**輸出時要加 `|escape`**。可用的欄位：

`files_sn`、`name`、`kind`（img／file）、`ext`、`description`、`original_filename`、`file_name`、`file_type`、`file_size`、`size_text`（例如 1.5 MB）、`sort`、`counter`、`upload_date`、`uid`、`uid_name`、`tag`、`exists`（實體檔是否存在）、`url`、`thumb_url`、`icon_url`、`download_url`、`view_url`（只能下載的檔案為空字串）、`lightbox`（image／iframe／空字串）

在 PHP 端處理單一檔案時，用 `first()`、`find()` 取得 `FileRecord` 物件：

```php
$cover = $attach->first()?->thumbUrl() ?? '';          // 第一張圖的縮圖，沒有圖時為空字串
$path  = Tools::tad_files()->find($files_sn)?->path(); // 實體路徑
```

### 列表頁

一次查詢多個項目，避免每筆資料各查一次。回傳的陣列以項目編號為鍵，沒有附件的項目不會出現：

```php
$covers = Tools::tad_files()->items('nsn', $nsn_arr)->first();
$url    = isset($covers[$nsn]) ? $covers[$nsn]->thumbUrl() : '';
```

另有 `files()`、`list()`、`counts()`（各項目的檔案數）與 `deleteAll()`（例如刪除整個分類）。

### 下載

```php
case 'tufdl':
    Tools::tad_files()->downloadOrRedirect(
        Request::getInt('files_sn'),
        force: true,          // 這次改為下載；預設 PDF、影音與純文字檔可在瀏覽器內開啟
        groups: [1, 2],       // 限制可下載的群組
        uids: [$uid],         // 限制可下載的使用者；同時設定群組時，符合一項即可
    );
```

網址會帶檔名（`fn`），與資料表不符時不提供下載，避免有人逐一猜編號。

### 刪除

```php
$attach->deleteAll(force: true);        // 這個項目的所有檔案
$attach->delete($files_sn);             // 這個項目的指定檔案，不屬於此項目的編號會略過
Tools::tad_files()->delete($files_sn);  // 只憑編號刪除
```

- 預設只有上傳者與模組管理員可以刪除。`force: true` 會略過這個檢查，模組要自行確認權限。
- 回傳 `DeleteResult`：`count()` 為刪除筆數，`ok()` 為是否全部刪除，`message` 為失敗原因。
- `deleteAll()` 遇到空的編號或 `0` 不會執行，避免漏傳編號而刪掉共用檔案。確定要刪除編號 0 的檔案時，用 `delete(array_keys($attach->files()), force: true)`。

### 每個檔案存成不同項目

```php
foreach (TadFiles::uploadedFiles('upfile') as $file) {
    $sn = …;    // 為每個檔案新增一筆資料
    Tools::tad_files()->item('cfsn', $sn)->store($file, description: '');
}
```

### 匯入主機上的檔案

```php
$attach->import($path);                      // 複製
$attach->import($path, mode: 'link');        // 建立軟連結
$attach->import($path, mode: 'record');      // 檔案已在附件目錄，只新增紀錄
$attach->import($path, name: '原始檔名.pdf'); // 指定下載時顯示的檔名
```

`import()` 預設不縮小原圖，也不限制允許的副檔名（可執行檔仍一律禁止）。

---

## 4. 轉移步驟

以下指令都在網站根目錄執行。

**1. 比對現有附件。** 這個指令只讀取資料，不會修改資料庫與檔案：

```powershell
php modules\tadtools\tests\tadfiles_compare.php <模組目錄>
```

「不同」必須是 0 才能繼續。最右邊會列出實際的目錄配置，用來核對 `module()` 的目錄參數。「檔案不存在」是實體檔原本就不在，與轉移無關。

**2. 找出要修改的地方：**

```powershell
Get-ChildItem .\modules\<模組目錄> -Recurse -Include *.php,*.tpl,*.js |
    Select-String 'TadUpFiles|remove_file|downloadFile|fdtr_|exist_files'
```

也要搜尋其他模組與佈景，是否有人直接呼叫這個模組的附件方法。

**3. 加入 `Tools::tad_files()`**、語言常數與 `min_tadtools`（見[第 2 節](#在模組內集中設定)）。

**4. 依第 5、6 節改寫呼叫。** 同一段程式若連續 `set_dir()`、`set_col()` 多次，改成各自的物件變數，不會再互相影響。

**5. 處理樣板。** 樣板用到 `tb_path`、`thumb_pic` 這類舊鍵名時，先改用 `legacy()` 或 `legacyForSmarty()`，樣板就不用動。之後改版時再換成 `list()`。

**6. 測試：**

- 換之前上傳的檔案：顯示、縮圖、下載
- 新增：多檔、中文檔名、不允許的類型、超過大小
- 編輯：改說明、換順序、旋轉、刪除一個檔案、換檔
- 刪除整筆資料後，附件目錄（含縮圖）沒有殘留
- 用一般使用者與訪客確認不能刪除或下載不該看到的檔案
- 直接以 SQL 讀寫附件資料表的程式仍正常

---

## 5. 方法對照

### 常用方法

| 舊方法 | 新寫法 | 說明 |
|---|---|---|
| `new TadUpFiles($dir, $subdir, $file, $image, $thumbs)` | `TadFiles::module($dir, $subdir, $file, $image, $thumbs)` | 順序相同 |
| `set_col($name, $sn, $sort)` | `->item($name, $sn, $sort)` | 回傳新物件，不改變原物件；`$sort` 為 0 同樣代表不指定 |
| `set_dir()` | `module()` 的目錄參數 | 見第 2 節 |
| `set_var()` | 各方法的具名參數 | 見 [6.8](#68-set_var) |
| `upform()` | `->form()` | 欄位名稱不變 |
| `list_del_file()` | `->editList()` | |
| `upload_file()` | `->saveForm()`、`->saveFormOrRedirect()` | |
| `upload_one_file()` | `->store($file)` | `$file` 取自 `TadFiles::uploadedFiles()` |
| `import_one_file()` | `->import()` | |
| `show_files()` | `->render()` | |
| `get_file()` | `->list()`，或沿用舊鍵名的 `->legacy()` | |
| `get_file_for_smarty()` | `->list()`，或沿用舊鍵名的 `->legacyForSmarty()` | |
| `get_pic_file()` | `->first()` | 見 [6.6](#66-get_pic_file) |
| `del_files()` | `->deleteAll()`、`->delete($files_sn)` | 分成兩個方法 |
| `add_file_counter()` | `->download()`、`->downloadOrRedirect()` | 不必先 `item()` |

### 少用方法

| 舊方法 | 新寫法 |
|---|---|
| `get_file_amount()`、`files_count()` | `->item(…)->count()`；多個項目用 `->items(…)->counts()` |
| `files_count($where)` | 沒有對應，直接下 SQL |
| `get_one_file($files_sn)` | `->find($files_sn)`，欄位改為物件屬性，見下方 |
| `get_files_url()` | `->list()` 的 `url`、`thumb_url`、`files_sn` |
| `rename_file($files_sn, $name)` | `->rename($files_sn, $name)`，副檔名須與原檔相同 |
| `update_col_val($files_sn, $col, $val)` | `->update($files_sn, [$col => $val])` |
| `set_files_sn($ids)` | `->findMany($ids)`，或 `render()`、`list()`、`editList()` 的 `only: $ids`（只能指定同一項目的檔案）。舊類別把空陣列當成不指定，會顯示全部；`only: []` 則不會取得任何檔案 |
| `set_filename($name, true)` | 儲存時 `fileName: $name` |
| `set_filename($name)` | 儲存時 `fileName: $name . '-{sort}'` |
| `set_hash()` | `module(hashed: true)` |
| `set_db_prefix()` | `module(tablePrefix: …)` |
| `set_download_url()` | `module(downloadPage: …)` |
| `set_fancybox(false)` | `render(lightbox: false)` |
| `set_thumb()` | 編輯清單的縮圖改由 `tad_files.css` 控制，不需要設定 |
| `get_del_error()` | `DeleteResult` 的 `message` |
| `get_path()` | `->dir('file')`、`->url('file')`，參數為 `file`、`image` 或 `thumb` |
| `auto_sort()`、`set_path()`、`set_prefix()` | 自動處理，不需要呼叫 |
| `downloadFileJs()` | 不需要，見[第 7 節](#7-樣板與前端名稱對照) |

`FileRecord` 的屬性：`id`、`itemName`（col_name）、`itemSn`（col_sn）、`sort`、`kind`、`fileName`、`mimeType`、`size`、`description`、`counter`、`originalName`、`hashName`、`subdir`、`uploadedAt`、`uid`、`tag`。常用方法：`path()`、`url()`、`thumbPath()`、`thumbUrl()`、`downloadUrl()`、`exists()`、`isImage()`、`extension()`、`sizeText()`、`uploaderName()`。

---

## 6. 參數對照

### 6.1 upform

`upform($show_edit, $upname, $maxlength, $show_list_del_file, $only_type, $thumb, $id, $show_filename)`

| 舊參數 | `form()` |
|---|---|
| `$show_edit` | `edit`：`true` → `'full'`（預設）、`false` → `'thumb'`、`'list'` 與 `'none'` 不變 |
| `$upname` | `field` |
| `$maxlength` | `maxFiles` |
| `$show_list_del_file = false` | `edit: 'none'` |
| `$only_type` | `accept` |
| `$thumb` | `thumbs` |
| `$id` | `id` |
| `$show_filename` | `names` |

注意舊方法不傳參數時是縮圖樣式，`upform()` 要改成 `form(edit: 'thumb')`。

### 6.2 upload_file、upload_one_file

`upload_file($upname, $main_width, $thumb_width, $files_sn, $desc, $safe_name, $hash, $return_col, $allow, $deny)`

| 舊參數 | `saveForm()`、`store()` |
|---|---|
| `$upname` | `field` |
| `$main_width` | `maxWidth` |
| `$thumb_width` | `thumbWidth` |
| `$files_sn` | `replace` |
| `$desc` | `description` |
| `$safe_name` | 預設就是安全檔名，不用設定；要用原始檔名存放才加 `keepName: true` |
| `$hash` | `module(hashed: true)` |
| `$return_col` | 從 `SaveResult` 取得：`'files_sn'` → `ids()`、`'original_filename'` → `originalNames()`、預設 → `lastFileName()` |
| `$allow`、`$deny` | `allow`、`deny` |

- `$main_width` 傳 `null` 或空字串時，`upload_file()` 用 1920／240，**`upload_one_file()` 用 1280／120**。改用 `store()` 時請明確寫出寬度。
- `$desc` 傳空字串代表不填說明，要寫成 `description: ''`。沒有寫的話會用原始檔名當說明。
- `set_col()` 有指定 `$sort` 時，結果要看模組的附件表，與舊方法相同：有 `col_name, col_sn, sort` 唯一索引的（ceag、esurvey、esurvey_ceag、school、survey、tad_themes、tad_web、tainan_survey），新檔案會取代該位置原本的檔案，實體檔也一併刪除；沒有的會兩個都留著，只想保留一個檔案時，請用 `replace` 指定要取代的 `files_sn`。

### 6.3 import_one_file

`import_one_file($from, $filename_new, $main_width, $thumb_width, $files_sn, $desc, $safe_name, $hash, $link, $only_import2db)`

| 舊參數 | `import()` |
|---|---|
| `$from` | `path` |
| `$filename_new` | `name` |
| `$main_width` | 不用設定；舊方法實際上不會縮小原圖。要縮小才加 `maxWidth` |
| `$thumb_width` | `thumbWidth` |
| `$files_sn` | `replace` |
| `$desc` | `description`；圖片傳 `false` 時改成 `''` |
| `$safe_name = false` | `keepName: true` |
| `$link = true` | `mode: 'link'` |
| `$only_import2db = true` | `mode: 'record'` |

### 6.4 list_del_file

`list_del_file($show_edit, $thumb, $files_sn_arr, $show_filename, $show_tip, $filename_col)`

依序對應 `editList()` 的 `edit`、`thumbs`、`only`、`names`、`hint`、`nameBy`。`$show_edit` 的值同 6.1。

`$files_sn_arr` 傳空陣列或 `null` 時代表全部，改寫時直接省略 `only`。`only: []` 不會列出任何檔案，避免編號清單剛好是空的時候，反而列出全部檔案讓人刪除。

說明欄位的名稱取決於 `field`，須與儲存時相同：`editList(field: 'upfile')` 搭配 `saveForm('upfile')`。

### 6.5 show_files

`show_files($upname, $thumb, $show_mode, $show_description, $show_dl, $limit, $path, $hash, $playSpeed, $desc_as_name, $keyword, $only_keyword, $target)`

| 舊參數 | `render()` |
|---|---|
| `$upname` | 不需要 |
| `$thumb = false` | `fullImage: true` |
| `$show_mode` | `mode`：空值與 `'thumb'` → `'thumb'`、`'filename'` 與 `'small'` 不變、`'file_url'` → `'url'`、`'file_text_url'` → `'text'`；`'app'` 改用 `->links()` |
| `$show_description` | `description` |
| `$show_dl` | `counter` |
| `$limit` | `limit` |
| `$path` | `module(downloadPage: …)` |
| `$hash` | `module(hashed: true)` |
| `$playSpeed` | `slideshow` |
| `$desc_as_name` | `descriptionAsName` |
| `$keyword`、`$only_keyword` | `keyword`、`onlyMatched` |
| `$target` | `target` |

`mode` 只接受表列的值。舊方法遇到不認得的樣式會顯示縮圖，`render()` 則會丟出 `ValueError`；樣式若來自設定值，請先轉換。

### 6.6 get_pic_file

| 舊寫法 | 新寫法 |
|---|---|
| `get_pic_file()`、`get_pic_file('images')` | `->first()?->url() ?? ''` |
| `get_pic_file('thumb')` | `->first()?->thumbUrl() ?? ''` |
| `get_pic_file('file')` | `->first('file')?->url() ?? ''` |
| 第二個參數為 `'dir'` | 改用 `path()`、`thumbPath()` |
| 第三個參數指定 `$files_sn` | 改用 `->find($files_sn)?->url()` |

### 6.7 get_file、del_files、add_file_counter

| 舊寫法 | 新寫法 |
|---|---|
| `get_file()` | `->list()` 或 `->legacy()` |
| `get_file($files_sn)` | `->find($files_sn)`、`->findMany($ids)` |
| `get_file('', 1)` | `->list(limit: 1)`、`->legacy(limit: 1)` |
| `get_file(…, $file_sn_key = false)` | `->list()`，或 `->legacy(keyById: false)` |
| `get_file(…, $my_where)` | 沒有對應；用 `->list()` 取回後在 PHP 篩選 |
| `del_files()` | `->deleteAll()` |
| `del_files($files_sn)` | `->delete($files_sn)` |
| `del_files('', '', true)` | `->deleteAll(force: true)` |
| `del_files('', $trash_can_table, …)` | `->deleteAll(trash: $trash_can_table)` |
| `del_files()` 的 `$thumb_dir` | 不需要，依 `module()` 的設定 |
| `add_file_counter($files_sn, $hash, $force, $path, $can_groupid, $can_uid, $prefix, $fn)` | `->download($files_sn, force:, groups:, uids:, prefix:, fn:)`，`$hash` 改在 `module()` 設定。`$force` 固定為 `true` 時改用 `module(forceDownload: true)`，否則點 PDF 縮圖除了下載，還會多出空白燈箱 |
| `add_file_counter()` 的 `$path`（把檔案複製到主機的指定目錄） | `->copyTo($files_sn, $dir)`，不計下載次數 |

### 6.8 set_var

| 舊名稱 | 新寫法 |
|---|---|
| `show_tip` | `form()`、`editList()` 的 `hint` |
| `require` | `form()` 的 `required` |
| `max_size` | `form()` 的 `maxSize`（MB） |
| `reload` | `form()`、`editList()` 的 `reload` |
| `tag`、`allow_guest`、`permission` | `module()` 的 `tag`、`guests`、`groupPermission` |
| `mysqli`、`mysqli_prefix` | `module()` 的 `connection`、`connectionPrefix` |
| `show_width`、`show_height` | `render()` 的 `width`、`height`（只寫數字，單位 px） |
| `background_size` | `render()` 的 `fit` |
| `other_css`、`thumb_css` | `render()` 的 `itemStyle`、`thumbStyle` |
| `filename_size` | `render()` 的 `fontSize` |
| `show_number`、`album_title`、`thumb_title` | `render()` 的 `numbered`、`albumTitle`、`itemTitle` |
| `thumb_desc` | `render()` 的 `describedBy` |
| `show_path` | `render()`、`legacy()` 的 `showPath` |
| `desc_height`、`dl_function_name`、`showDownloadFileJs` | 不需要 |

---

## 7. 樣板與前端名稱對照

### 陣列鍵名

`legacy()` 與 `legacyForSmarty()` 的鍵名和舊方法相同，可以先不改樣板。要改用 `list()` 時：

| 舊鍵名 | `list()` |
|---|---|
| `path`、`original_file_path`（圖片） | `url` |
| `path`、`dl_url`、`full_dl_url`（檔案） | `download_url` |
| `tb_path`、`thumb_pic` | `thumb_url`（非圖片為檔案類型圖示） |
| `show_file_name` | `name` |
| `physical_file_path` | 不提供，在 PHP 端用 `FileRecord::path()` |
| `link`、`url`、`tb_link`、`tb_url`（舊鍵名的內容是 HTML） | 改用 `url`、`download_url` 自行組成連結 |
| 其他（`files_sn`、`description`、`counter`…） | 相同 |

舊的 `url` 是整段 HTML 連結，`list()` 的 `url` 是檔案網址，改寫時要特別注意。

`show_file_name`、`original_filename` 與 `description` 是使用者輸入的純文字，樣板要加 `|escape`。唯一的例外是 `legacy(keyword: …)` 有標示到關鍵字時，`show_file_name` 已是跳脫過的 HTML，直接輸出即可。

### 前端名稱

| 舊名稱 | 說明 |
|---|---|
| `downloadFile(sn, name)` | 不再輸出這個全域函式。樣板自行呼叫時，改用一般連結 `<a href="<{$file.download_url\|escape}>">`，或加上 `data-tf-download` 的按鈕（見下方） |
| `remove_file(sn)` | 不再輸出。刪除按鈕由編輯清單處理，自訂畫面請用自己的刪除流程 |
| `#fdtr_{files_sn}` | 改為 `[data-tf-item="{files_sn}"]` |
| `{欄位}_save_description[…]`、`del_file[]`、`dl_group[…]` | 表單欄位名稱不變 |

```smarty
<button type="button" data-tf-download="<{$file.download_url|escape}>"><{$file.name|escape}></button>
```

使用 `data-tf-download` 時，頁面要載入 `tad_files.js`。頁面上已有 `form()`、`editList()`、`render()` 或 `legacy()` 就會自動載入；都沒有時，在 PHP 端呼叫 `XoopsModules\Tadtools\TadFiles\Assets::load()`。

元件樣式的 class 都以 `tad-files` 開頭。需要調整外觀時，在模組自己的 CSS 覆寫，或用 `render(class: '…')` 加上自己的 class。

---

## 8. 與舊類別不同的地方

**上傳**

- 檔案內容不是圖片卻使用圖片副檔名時會拒絕，不會存入。
- 一次上傳多個檔案時，不合格的檔案不影響其他檔案。舊類別遇到第一個不合格的檔案就會中斷。
- 超過 PHP 上傳限制的檔案會顯示原因。舊類別會直接略過，不顯示訊息。
- 資料表的 `file_type` 記錄實際偵測的類型，`file_size` 記錄縮小後的大小。舊類別記錄的是瀏覽器提供的類型與原始大小。
- `webp` 視為圖片。
- 加密檔名時不再產生 `{hash}_info.txt`，刪除時仍會清掉舊的。

**刪除與排序**

- 表單勾選刪除（`del_file[]`）只處理目前的項目。表單若列出其他項目的檔案，要另外呼叫該項目的 `deleteChecked()`。
- 實體檔還有其他紀錄使用時會保留，只刪除該筆紀錄。

**畫面**

- `form()` 不會載入 jQuery UI。頁面上其他程式需要時，自行呼叫 `Utility::get_jquery(true)`。
- 排序除了拖曳，也能用上下箭頭按鈕，可以只用鍵盤操作。
- 使用外部資料庫（`connection`）時，編輯清單只能觀看。

**下載**

- 直接輸出檔案，不會在 `uploads` 留下可公開存取的複本。
- PDF、影音與純文字檔以外的檔案一律下載，不在瀏覽器開啟，避免上傳的內容在本站網址下被執行。圖片和舊類別一樣是下載。
- 續傳與分段播放只計算一次下載次數。

**沒有改變的地方**

- 說明欄位一樣會移除 HTML 標籤。
- 電子郵件不能直接使用 `render()` 的結果，因為檔案的下載按鈕需要 JavaScript。請改用網址：先以 `with(downloadPage: XOOPS_URL . '/modules/模組/index.php')` 設定完整的下載頁面，再用 `list()` 的 `download_url` 組成連結，圖片可用 `url`。下載網址含有核對用的檔名，不要自行拼湊。收件人點下載網址時，仍會經過模組下載頁的權限檢查，未登入的人可能無法下載。範例見 tad_form 的 `Tad_form_value::mail_files()`。

---

## 9. 錯誤處理

`saveForm()`、`store()`、`import()`、`download()`、`rename()`、`copyTo()` 失敗時會丟出 `TadFilesException`，訊息可以直接顯示給使用者（輸出到 HTML 時要跳脫）。

| `getCode()` | 意義 |
|---|---|
| `TadFilesException::NEED_LOGIN`（401） | 未登入 |
| `TadFilesException::DENIED`（403） | 沒有權限 |
| `TadFilesException::NOT_FOUND`（404） | 找不到檔案 |
| `TadFilesException::FAILED`（500） | 主機無法寫入檔案 |
| 其他（400） | 檔案或參數不符合規定 |

`saveForm()` 丟出的是子類別 `UploadException`，可以從 `$e->result` 取得同一次已經存好的檔案。

`saveFormOrRedirect()`、`downloadOrRedirect()` 已經處理這些例外，會顯示訊息並返回。`delete()`、`deleteAll()` 不會丟出例外，請看回傳的 `DeleteResult`。

目錄或參數寫錯屬於程式錯誤，會丟出 `InvalidArgumentException` 或 `ValueError`，不要攔截，請直接修正程式。
