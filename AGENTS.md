# TadTools 開發指引

## 模組概述

- 用途：提供給其他 Tad 系列模組與佈景共用的工具模組（表單、上傳、分頁、編輯器、燈箱、輪播、導覽列等），本身沒有前台頁面（`hasMain = 0`），只有後台設定。
- 重要入口與目錄：
  - `class/`：命名空間 `XoopsModules\Tadtools` 的共用類別（如 `Utility`、`Tools`、`TadFiles`、`TadUpFiles`、`PageBar`、`CkEditor`、`Wcag`、`AccessibilityFixer`），由 `preloads/autoloader.php` 載入
  - `tadtools_header.php`、`tad_function.php`：舊式入口，其他模組仍會 include
  - `themes3_tpl/`、`themes4_tpl/`、`themes5_tpl/`、`themes_common/`：給佈景引用的共用樣板（BS3/4/5）；`tad_nav/`：導覽列 JS 與 CSS
  - 其餘子目錄（`bootstrap*`、`CodeMirror`、`elFinder`、`ckeditor`、`tcpdf`、`vendor` 等）大多是內含的第三方套件

## 上層 XOOPS 開發指引

- 網站層共用規範：`../../CLAUDE.md`（相對於本檔）。已在 context 中就不重讀；否則在修改程式／樣板／資料表或安排測試前先讀。
- 讀不到時明確回報；與本檔規則衝突時先指出，不自行取捨。

## 開工前讀什麼

| 任務主題 | 先讀文件 |
|---|---|
| 無障礙自動修正 | `class/README.md`（AccessibilityFixer 使用說明） |
| 附件上傳、顯示、下載、刪除 | `docs/TadFiles.md`（`TadFiles` 用法與 `TadUpFiles` 轉移對照；新功能只加在 `TadFiles`，`TadUpFiles` 只修正錯誤） |
| 版本與更新記錄 | `README`、`xoops_version.php` |
| 資料表異動 | `sql/mysql.sql`、`include/onUpdate.php` |

## 編碼慣例

- 本模組被全站所有 Tad 模組與佈景依賴：`class/` 的公開類別名稱、方法簽章、常數與 `tad_function.php` 的函式要維持向下相容，不要改名或刪除；要調整行為時用新增參數（給預設值）或新方法。
- 內含的第三方套件不要局部修改，升級時整包替換，並在 `README` 記錄版本。`vendor/` 由 `composer.json` 管理。
- `themes5_tpl/` 改用 Bootstrap 5 寫法；`themes3_tpl/`、`themes4_tpl/` 是舊版佈景用的，除非被要求，不要順手改成 BS5。
- 修改被樣板以 `?t=YYYYMMDD` 引用的 CSS／JS（例如 `tad_nav/tadnav.css`）時，同步更新所有引用處的日期參數，避免瀏覽器快取舊檔。
- 檔案多為 CRLF 換行、UTF-8 無 BOM。不要用 Git Bash 的 `sed -i` 改檔（會把 CRLF 轉成 LF）；改完用 `git diff --stat` 確認只動到預期的行。

## 邊界

- 無障礙由 FreeGo 等機器掃描檢測，無法人工申覆。修改表單或樣板時，要同時符合掃描規則（例如 HM1130104C：`<label>` 須在 `<input>` 之前）並維持原本的 Bootstrap 外觀；兩者衝突時用 CSS 解決，不要直接拿掉樣式。

## 驗證

- PHP：依上層指引用 PHP 8.3 與 8.5 執行 `php -l`。
- 共用樣板與 CSS：到 `http://localhost/` 使用 Tad 系列佈景的頁面實際載入（例如導覽列登入選單），在 XOOPS 2.5.x 與 2.7.x 各檢查一次，確認沒有 Smarty 錯誤、畫面正常。
- 後台：`http://localhost/modules/tadtools/admin/index.php`。

## 瀏覽網站

需要瀏覽或操作網頁時使用 ego-browser skill。需要登入時記下 TaskSpace ID，呼叫 `handOff()` 後停下（不呼叫 `finish()`），等我回覆「已登入」或「登入完成」再接回同一個 TaskSpace。

## 修補追蹤與交接

若模組根目錄有 `MODULE-CHECK.md`，接手稽核或修補前先讀問題清單與最近一筆紀錄（最新在最上方），再依問題編號核對原始碼及驗證結果。「已修正但未驗證」不等於結案。追蹤檔不是開發指引，也不構成修改授權。
