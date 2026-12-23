# 重構計畫：TadUpFiles

> 目標：在不改變任何既有外部行為、公開 API、公開屬性、回傳陣列結構、HTML/JS 輸出與 Session ACL 鍵值的前提下，重構 `class/TadUpFiles.php`（原 3,777 行），提升可讀性與可維護性。
>
> 相容要求：XOOPS 2.5.x / 2.7.x、PHP 8.3 / 8.4 / 8.5、CRLF / UTF-8 無 BOM。

## 公開 API 與相容邊界（不可改名、不可改參數簽章）

- 類別：`XoopsModules\Tadtools\TadUpFiles`
- `public` 屬性：50+ 個既有屬性全部保留（含外部直接讀寫的 `$TadUpFilesTblName`、`$TadUpFilesDir`、`$TadUpFilesImgDir` 等與 `set_var()` 目標）。
- `public` 方法（34 個）：`__construct`、`set_path`、`get_path`、`set_thumb`、`set_prefix`、`set_db_prefix`、`set_filename`、`set_dir`、`set_var`、`set_col`、`set_files_sn`、`set_fancybox`、`set_download_url`、`set_hash`、`upform`、`list_del_file`、`upload_file`、`import_one_file`、`upload_one_file`、`auto_sort`、`update_col_val`、`del_files`、`rename_file`、`get_files_url`、`get_file`、`get_file_for_smarty`、`get_pic_file`、`get_file_amount`、`show_files`、`downloadFileJs`、`get_one_file`、`files_count`、`add_file_counter`。
- `protected` 方法（4 個，保留簽章作為 wrapper 以相容子類別）：`mime_content_type`、`filesize2bytes`、`is_allowed_upload_name`、`ext2mime`。
- Session ACL 鍵值：`$_SESSION['tadupfiles_acl']`、`$_SESSION['tadupfiles_guest_acl']`、`$_SESSION['tadupfiles_rotate_acl']`、`$_SESSION['tadupfiles_sort_acl']`。

## 安全網

- [x] 建立 CLI 特徵測試腳本（置於暫存 scratch，不汙染模組目錄），覆蓋路徑組裝、檔名檢查、MIME 查詢、大小轉換、`downloadFileJs`、`upform`、`show_files`、`list_del_file`、`get_file`、`get_file_for_smarty` 等輸出。
- [x] PHP 8.3 與 PHP 8.5 `php -l` 語法檢查全部通過。

## 階段 1：抽離 MIME 表與驗證／白名單邏輯（低風險瘦身）

- [x] #30 抽離 `class/TadUpFilesMime.php`：集中管理 1,223 筆副檔名→MIME 對照表（`ext2mime`）、`mimeContentType`、`isAllowedUploadName`、`filesizeToBytes`、`buildMimeRules`、`DEFAULT_ALLOW_EXTS`、`DEFAULT_DENY_EXTS`。
- [x] #43 `TadUpFiles` 保留 `protected` 方法（`ext2mime`、`mime_content_type`、`is_allowed_upload_name`、`filesize2bytes`）轉呼叫 `TadUpFilesMime`。
- [x] #02/#05 抽離 `upload_file()` 與 `upload_one_file()` 重複的 allow/deny MIME 展開邏輯與預設清單常數。

## 階段 2：拆解上傳與匯入大函式（檔案內重構）

- [x] #26 拆解 `upload_file()`（318 行）：抽出 `saveDescriptionsAndPermissions()`、`deleteCheckedFiles()`、`normalizeUploadedFiles()`、`detect360Exif()`、`resolveUploadBodyName()`、`resolveStoredFileName()`、`configureUploadHandle()`、`writeHashInfoFile()`。
- [x] #26 拆解 `upload_one_file()`（227 行）：共用 `buildMimeRules()`、`configureUploadHandle()`、`detect360Exif()`、`writeHashInfoFile()`。
- [x] #26 拆解 `import_one_file()`（166 行）：共用 `detect360Exif()`、`writeHashInfoFile()`、`copyOrLinkFile()`。

## 階段 3：拆解顯示與編輯列表大函式（檔案內重構）

- [x] #26 拆解 `show_files()`（203 行）：依 `show_mode` 拆出 `loadShowModeStylesheet()`、`renderShowFilesFilenameItem()`、`resolveShowFileMediaAttrs()`、`renderShowFilesThumbItem()`、`wrapShowFilesFooter()`。
- [x] #26 拆解 `list_del_file()`（308 行）：抽出 `fetchListDelFilesResult()`、`resolveUserName()`、`buildDelFileThumbParts()`、`buildDelFilePermissionHtml()`、`renderListDelFileScript()`、`wrapListDelFileOutput()`，並去除迴圈內 `$$k = $v` 動態變數。
- [x] #60 簡化 `get_path()` 與 `set_dir()` 冗長分支。

## 階段 4：拆解查詢與下載大函式（檔案內重構）

- [x] #26 拆解 `get_file()`（161 行）與 `get_file_for_smarty()`（91 行）：抽出 `buildGetFileItem()`、共用 `resolveUserName()`，去除 `get_file()`、`get_file_for_smarty()`、`get_pic_file()` 迴圈內的 `$$k = $v`。
- [x] #26 拆解 `del_files()`（88 行）：去除 `$$k = $v`，共用 `getCurrentModuleId()`，抽出實體檔案清理 `unlinkPhysicalFiles()`。
- [x] #26 拆解 `add_file_counter()`（170 行）：抽出 `checkDownloadPermission()`、`streamDownloadFile()`、`redirectTempDownloadFile()`。

## 階段 5：總驗證與收尾

- [x] 執行 PHP 8.3 與 PHP 8.5 `php -l` 檢查所有異動與新增檔案。
- [x] 執行 CLI 特徵測試（PHP 8.3 與 PHP 8.5）確認全部 100% 通過。
- [x] 檢查 `git diff --stat` 與換行格式（CRLF、UTF-8 無 BOM）。

## 已修正項目（獨立於純重構之外的 Bug 與安全性修正）

- [x] 1. `del_files()`／`unlinkPhysicalFiles()`：刪除圖片 `$hash_filename` 時改為分別刪除 `$image_dir/$hash_filename` 與 `$thumbs_dir/$hash_filename`。
- [x] 2. `get_files_url()`：修正呼叫 `$this->get_file()` 時誤將參數覆寫為預設值的問題。
- [x] 3. `upload_file()`：修正更新分支 `$description` 的 `isset()` 反轉條件。
- [x] 4. `upload_file()`：更新既有 `$files_sn` 時正確指定 `$insert_files_sn = $files_sn`。
- [x] 5. `get_file_for_smarty()`：非圖片分支補上 `$fext` 計算，消除未定義變數。
- [x] 6. `list_del_file()`／`buildDelFileThumbParts()`：移除 `$thumb = false` 時尾端多餘的 `</div>`。
- [x] 7. `add_file_counter()`／`checkDownloadPermission()`：補齊 `$can_groupid` 群組下載權限檢查。
- [x] 8. `import_one_file()`：修正 `detect360Exif()` 改傳入實際來源路徑 `$from`。
- [x] 9. `show_files()`／`resolveShowFileMediaAttrs()`：修正 CSS 拼字 `transparent`。
- [x] 10. `TadUpFilesMime::ext2mime()`：不存在的副檔名安全回傳 `[]`，避免 PHP 8 Undefined array key 警告。
- [x] 11. `get_one_file()`、`add_file_counter()`、`checkDownloadPermission()`：改用 `Utility::query()` 參數化查詢。
