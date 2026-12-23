# 工作交接

## 目標
- 依 xoops-module-check 稽核 tadtools，修正資安與相容性問題；問題追蹤見 `MODULE-CHECK.md`。
- 使用者另要求一併修正 actreg 在測試中發現的問題（追蹤見 `../actreg/MODULE-CHECK.md`）。

## 已完成
- tadtools：MC-001～MC-016、MC-018～MC-022 都已修正並在本機 2.7.4 實測（瀏覽器、curl、匯出檔）；全部已 commit（最新 23bb1815）。README 4.1.1 記到第 22 項。
- actreg：MC-017（新增活動頁 TypeError）、MC-018（答案 XSS，含 file_col_id、uploads 預設值）已修正並實測；README 2.1 記到第 11 項。尚未 commit。
- 使用者決定：不需在 XOOPS 2.5.x 測試；MC-014 不處理舊資料；MC-004 刪除 `pdf_addfont.php`。

## 下一步（照優先順序）
1. 提醒使用者 commit actreg（本次動到 `README`、`class/Tools.php`、`class/Actreg_signs.php`、`class/Actreg_complaints.php`、`class/Actreg_events.php`、`excel.php`、`pdf.php`、兩個 `sub_custom_county*_index.tpl`；工作區另有其他工作階段未 commit 的修改，`templates/op_actreg_signs_index.tpl.bak` 可考慮刪除）。
2. 提醒使用者 commit `../xoops_center`（`index.php`、`README` 第 10 項）；需在 Linux 主機實際換站確認 `*_setup.json` 被刪除。
3. tadtools 僅剩 MC-017（themes5_tpl 殘留 BS3/4 寫法），依規範只提醒，等使用者決定。
4. actreg 其他「已修正但未驗證」項目（MC-001～MC-016）可用本機測試資料實測；actreg 的 `HANDOFF.md` 屬另一任務，未更動。

## 動過的檔案（本輪，tadtools 已 commit）
- `class/TadDataCenter.php` — saveData 去重複跳脫；排序 token；getCustomAns 改用 `ansToHtml()`；刪除鈕改回舊版 SweetAlert＋POST
- `class/SweetAlert.php`、`class/SweetAlert2.php` — `$method` POST；兩版混用時改用 `Swal.fire`
- `class/Utility.php` — `get_core_jquery_major()`、`smarty_substr()`
- `preloads/core.php` — 註冊 substr 修飾器、Migrate 依版本選用、廣播快取 10 分鐘
- `ajax_file.php` — save_dcq_sort 要求 POST＋`check(false)`
- 新增 `jquery/jquery-migrate-4.0.2.js`；刪除 `pdf_addfont.php`（`include/onUpdate.php` 更新時刪舊檔）

## 已做的決策
- TadDataCenter 刪除鈕用舊版 SweetAlert：避免在呼叫端頁面混用兩版；舊版產生的函式在 `swal` 被新版覆寫時改用 `Swal.fire`。
- ckeditor 類型答案用 HTMLPurifier 過濾（無則跳脫）；其他類型一律跳脫。
- actreg 答案只在 `$show === true` 且非 pdf/excel 模式跳脫（單筆 Excel 傳 show=true）。
- 廣播不能直接 include（各站 broadcast.php 內容不同且會 die），改用 XoopsCache。

## 試過但行不通的方法
- `$xoops->path('Frameworks/...')` 會對應到網站根目錄 → 改用 `XOOPS_PATH`。
- 以為舊版 sweet-alert.js 在 DOMContentLoaded 才設定 swal → 實際是載入時同步設定，後載入者覆寫。
- ego-browser 點到 `confirm()` 會卡住頁面 → 先在頁面覆寫 `window.confirm`；舊版 SweetAlert 對話框要等動畫約 800ms 再點。
- jQuery UI sortable 從輸入框開始拖曳不會觸發 → 搬動 DOM 後呼叫 `sortable("option","update")`。
- PowerShell 執行 mysql 會拆壞 `-h127.0.0.1` → 用 Bash，`--host=127.0.0.1`。

## 長期有效的知識
- 本機測試資料：actreg（模組 ID 21）活動 1、2，報名 1，申訴答案 1；資料表前綴 `xx_`。
- XOOPS 頁面快取（xoops_cache）會保存 script 清單；改 preload 載入的 JS 或切換 jquery_migrate 後，用後台「系統維護」清除 xoops_cache（改註冊外掛時另清 smarty_compile）。
- 佈景設定快取在 `../../../xoops_data/data/{theme}_setup.json`；本機 curl 測導覽列要帶瀏覽器 UA。
