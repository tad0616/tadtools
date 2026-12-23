# XOOPS 模組修補追蹤（封存紀錄）

### 2026-12-05｜MC-004 刪除；安裝 actreg 實測 MC-001、MC-002，修正 MC-002 回歸

- 新發現：MC-020（save_dcq_sort 無 token）、MC-021（SweetAlert2 的 `swal.fire` 被舊版覆蓋）
- 重新開啟：MC-002（actreg 頁面刪除鈕失效，見問題清單），已重新修正
- 已修正：MC-004（刪除 `pdf_addfont.php`、`include/onUpdate.php` 刪舊檔、README 第 15 項）；MC-002 回歸（`class/SweetAlert.php` 新增 `$method`，`class/TadDataCenter.php` 改回舊版 SweetAlert）
- 已驗證：兩檔 PHP 8.3、8.5 lint 通過；MC-001 成功路徑與拒絕情境；del_dcq_col、del_dcq_ans 瀏覽器點選成功；舊版 SweetAlert GET 輸出不變；`pdf_addfont.php` 回 404
- 測試環境異動：本機安裝 actreg（模組 ID 21）；新增測試活動 event_id=1、報名 id=1、自訂欄位「測試欄位A」「申訴理由」，保留供 2.5.x 測試
- 附帶發現（actreg，範圍外）：新增活動頁 `Tools.php:975` 對 null 呼叫 `in_array()` 出現 TypeError；剛安裝時第一次載入找不到 TadDataCenter，重新整理後正常
- 未執行的驗證與原因：XOOPS 2.5.x；更新模組時刪除 `pdf_addfont.php`（本機檔案已刪）
- 建議接手順序：MC-014（先決定舊資料處理方式）→ MC-020、MC-021 等使用者決定 → MC-015、016、018 → 2.5.x 整體測試

### 2026-12-05｜瀏覽器點測 MC-002、MC-003

- 新發現：無（附帶觀察：`TadUpFiles` 每列旋轉鈕都用 `id="left90"`／`id="right90"`，同頁 id 重複，屬無障礙／HTML 驗證問題，未編號）
- 已驗證（ego-browser，school2022 佈景）：
  - 重取設定：訪客隱藏表單無 token，點選後設定檔重建並顯示「已重取佈景設定！」；60 秒內再點不重建並顯示稍候訊息；登入者表單有 token，點選後重建且不受冷卻限制
  - TadUpFiles（tad_themes 後台 theme_id=6 滑動圖片）：右轉、左轉各成功；拖曳排序兩次都回「排序完成！」（同頁 token 可重複使用），順序已還原；上傳測試圖後刪除，回傳 `1`，原圖與縮圖都已刪除
  - 測試後 slide01 原圖、縮圖以原檔覆蓋還原，MD5 與測試前相同
- 注意：第一次以訪客點選時沒看到 jGrowl 訊息，之後重測（含 curl 帶 cookie）都正常，無法重現；訊息由核心 `system/preloads/core.php` 透過 session 顯示
- 注意：ego-browser 點到觸發 `confirm()` 的按鈕會卡住頁面，測試時先在頁面內覆寫 `window.confirm`
- 未執行的驗證與原因：TadDataCenter 刪除畫面與 MC-001 成功路徑（只有 actreg 使用，本站未安裝）；XOOPS 2.5.x

### 2026-12-05｜修正並驗證 MC-019

- 已修正：MC-019（`ajax_file.php`）；README 4.1.1 新增第 14 項
- 已驗證：PHP 8.3、8.5 lint 通過；curl 實測外站與本站 Referer 的導回結果
- 未執行的驗證與原因：XOOPS 2.5.x

### 2026-12-05｜MC-002 開放訪客重取設定；查明訪客登入選單消失原因

- 新發現：MC-019（刪除後導回時的本站判斷不嚴謹）
- 已修正：MC-002 調整訪客規則（見問題清單）；`remove_json` 導回網址改為嚴格比對
- 已驗證：訪客 GET、外站 Origin、無來源、外站 Referer 都被拒；本站 Origin 可執行；60 秒內再按顯示稍候訊息；登入者無 token 被拒、帶 token 可執行且不受冷卻限制；訪客頁面有表單但不含 token
- 訪客登入選單消失：不是程式問題。`school2022_setup.json` 內 `openid_login` 為 3（不顯示登入），而 tad_themes 偏好設定已是 1；改偏好設定不會清除佈景設定檔。重建後訪客已可看到登入選單
- 未執行的驗證與原因：瀏覽器點選；XOOPS 2.5.x

### 2026-12-05｜實測 MC-006～MC-013

- 新發現：無（`admin/main.php` 表單內有兩個 token，第二個由後台佈景的 `tad_simple_token` JS 注入，不影響功能）
- 已驗證：MC-006（CLI 載入 XOOPS，以 PHP 8.3、8.5 呼叫 `get_group_users`、`get_user_groups`、`get_perm`、`del_perm`、`add_user_to_group`／`del_user_from_group`（測試 uid 999999，已移除）、訪客 `get_gperm_cate_arr`，結果正確無錯誤）；MC-007（`get_version` theme／module 正確，首頁載入正常）；MC-008（無 token 儲存被拒、資料不變；帶 token 可儲存；測試前備份 `tadtools_setup`，測後已還原）；MC-009（`thumbs_dir=../../mainfile` 回 400，`/thumbs` 正常）；MC-010（`photo` 的 `&`、`"`、`'` 轉成 \u 編碼，`</script>` 被濾除）；MC-011（字型不在清單時回到一覽頁，無 CSS 注入；標題 HTML 被移除）；MC-012（未知 op、type 回 400）；MC-013（後台首頁只有一個頁尾、無警告；`app_api.php?op=web_modules` 正常）
- 重新開啟：無
- 未執行的驗證與原因：未在 XOOPS 2.5.x 測試；瀏覽器點測尚未進行

### 2026-12-05｜修正 MC-002

- 新發現：無
- 已修正：MC-002（`ajax_file.php`、`save_sort.php`、`class/TadDataCenter.php`、`class/TadUpFiles.php`、themes3/4/5_tpl 共 8 個 tpl、語言檔新增 `TADTOOLS_REMOVE_JSON_DONE`／`_DENIED`）；README 4.1.1 新增第 13 項
- 已驗證：PHP 8.3、8.5 lint 通過；curl 實測各操作拒絕與允許情境；首頁登入者看得到隱藏表單、訪客看不到
- 重新開啟：無
- 未執行的驗證與原因：瀏覽器實際點選選單與刪除鈕；actreg 未安裝無法測 TadDataCenter 刪除畫面；未在 XOOPS 2.5.x 測試 `<{securityToken}>`
- 建議接手順序：瀏覽器點測 MC-001～003 相關畫面 → MC-006～013 實測 → MC-004 等使用者回覆 → MC-014

### 2026-12-05｜修正並驗證 MC-005

- 新發現：無
- 已修正：MC-005（`app_api.php`）；README 4.1.1 新增第 12 項
- 已驗證：PHP 8.3、8.5 lint 通過；curl 實測訪客與登入者回傳
- 重新開啟：無
- 未執行的驗證與原因：未在 XOOPS 2.5.x 測試
- 建議接手順序：MC-002（先列計畫給使用者確認）

### 2026-12-05｜修正並驗證 MC-003

- 新發現：無
- 已修正：MC-003（`class/TadUpFiles.php`、`imagerotate.php`）；README 4.1.1 新增第 11 項
- 已驗證：兩檔 PHP 8.3、8.5 lint 通過；curl 實測允許與 5 種拒絕情境（見問題清單）
- 注意：Git Bash 執行 curl 時 `/thumbs` 這類參數會被 MSYS 轉成 Windows 路徑，測試要先設 `MSYS_NO_PATHCONV=1`
- 未執行的驗證與原因：未在 XOOPS 2.5.x 測試；未用瀏覽器點旋轉鈕（JS 呼叫參數未改）
- 建議接手順序：MC-005 → MC-002

### 2026-12-05｜修正 MC-001

- 新發現：無
- 已修正：MC-001（`ajax_file.php`、`class/TadDataCenter.php`）；README 4.1.1 新增第 10 項
- 已驗證：兩檔 PHP 8.3、8.5 lint 通過；curl 實測訪客與已登入管理員（無 ACL）POST 都回 403
- 重新開啟：無
- 未執行的驗證與原因：有 ACL＋token 的成功路徑沒有可用頁面可測；全站唯一呼叫端 actreg 用 `getCustomForm(false, ...)` 嵌入自己的表單，不經 `ajax_file.php`，不受影響
- 建議接手順序：MC-003 → MC-005 → MC-002

### 2026-12-05｜記錄使用者決定（未改程式）

- 新發現：無
- 已修正：無
- 已驗證：查證 MC-004，確認 `twsung98_1.ttf` 不存在，且 `tcpdf/tools/tcpdf_addfont.php` 可以用來轉字型
- 重新開啟：無
- 狀態變更：MC-001、MC-002、MC-003、MC-005 從「待使用者決定」改為「待修正」（處理方式見問題清單）；MC-004 仍待使用者決定
- 未執行的驗證與原因：本次只記錄決定，沒有修改程式
- 建議接手順序：MC-001 → MC-003 → MC-005 → MC-002（範圍最大，要動到樣板）；修完後啟動站台，一起實測 MC-006～MC-013；MC-004 等使用者回覆

### 2026-12-05｜首次全模組稽核（自有程式；第三方套件不在範圍內）

- 新發現：MC-001～MC-018
- 已修正：MC-006、MC-007（`class/Utility.php`、`preloads/core.php`）；MC-008（`admin/main.php`、`templates/tadtools_adm_index.tpl`）；MC-009（`ajax_file.php`）；MC-010（`360.php`）；MC-011（`fonts.php`）；MC-012（`imagerotate.php`）；MC-013（`admin/index.php`、`blocks/tadtools_app.php`、`app_api.php`）；README 4.1.1 新增第 6～9 項
- 已驗證：自有 PHP 97 檔用 PHP 8.3.36、8.4.27、8.5.12 lint 都通過（修改前後各跑一次）；CLI 確認 json_encode 跳脫結果、thumbs_dir 檢查規則與 IN 佔位符產生邏輯
- 重新開啟：無
- 未執行的驗證與原因：本機 `http://localhost/` 沒有啟動，無法實測頁面；對 `ajax_file.php` 的 POST 拒絕測試被自動模式擋下；沒有連線資料庫（沒有取得連線授權，而且本模組只有 `tadtools_setup` 一個小表）；沒有在 XOOPS 2.5.x 測試；無障礙 AAA 只做了靜態抽查
- 建議接手順序：先由使用者決定 MC-001、MC-003、MC-004；啟動站台後實測 MC-006～MC-013；再處理 MC-002、MC-014
