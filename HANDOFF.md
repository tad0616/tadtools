# 工作交接

## 目標
- 用新的 `TadFiles` 逐步取代 `TadUpFiles`：資料表與上傳路徑不變，新舊並存，模組一個一個改；過程中查到的資安問題先補。
- 目前停在 `../science_fair`（附件下載權限與相關問題）。

## 已完成
- 附件轉移：已有 16 個模組改用 `TadFiles`，tad 開頭的只剩 tad_modules。
- TadTools 4.1.4（`24e25397`，2026-12-26 重新釋出）已推送，由使用者自己重新上架；是否已上架未確認。
- istudy 2.0（尚未釋出）的下載權限等修正已推送到 `f8e9bfd`。
- science_fair 2.2：`fccd331` 已推送。使用者同意的 9 項修正與複查後的補強在 `ef96468`、`427e791`，已實測並 commit，未推送、未上架；README 記到第 26 項。測試資料已還原。

## 下一步（照優先順序）
1. science_fair：請使用者決定（2026-12-26 詢問時使用者改選交接，還沒回答），沒有回答前不要推送。追蹤檔 `../science_fair/MODULE-CHECK.md`：
   - MC-052：同校老師能下載含完整個資的送展表與清冊，要不要改成只限報名者、聯絡人、協辦者、管理員與檢核人員。
   - MC-048、MC-051 要不要一起修。三項都不改資料表；12-29 前完成可併入 2.2，之後要先問版本號。
   - 兩種做法：三項修好再推送（建議），或只推送目前 2 個 commit。
2. 提醒使用者：推送後，正式站要再更新一次 2.2。還在 2.1 的網站，更新前先刪除 `uploads/science_fair` 的 `apply`、`cover` 資料夾，並移出 `word_cover.php`、`word_apply_tn.php`、`word_apply_kh.php`（可被用來刪除伺服器檔案）。
3. TadTools：`MODULE-CHECK.md` → 先問 MC-034（4.1.2 以前留在公開目錄的下載複本，12-29 前可併入 4.1.4），再看 MC-028、MC-030、MC-031。
4. 附件轉移第一批：tn_law、tn_schedule、tn_meeting、tn_km、tn_media、tn_action（38 個函式，版本都未釋出）。本機要先安裝，並建立教育局身分的測試帳號；tn_meeting 的附件要不要公開，先問使用者。
5. tad_modules 2.1：等已上架的模組穩定後再改，線上更新清單的輸出要逐位元組相同。
6. science_fair 其餘：MC-028（要改資料表、另開版本）、MC-012（加密金鑰，要先規劃舊資料轉換）、MC-044（2）。
7. 使用者自己要做的：tad_xmod_maker 改 `golden-export.php:34` 的日期過濾（要認得斜線），重建 golden 基準，再釋出 5.2。
8. 舊任務（12-05 稽核）留下的：
   - `../actreg` 的修改還沒 commit（45 個檔案，含其他工作階段的修改；`templates/op_actreg_signs_index.tpl.bak` 可考慮刪除）。
   - `../actreg/MODULE-CHECK.md` → MC-001～010、012、014～016 已修正但未驗證。
   - `../xoops_center` 要在 Linux 主機實際換站，確認 `*_setup.json` 有刪掉；沒有做過的紀錄。
9. `../organization`（`interface_menu.php`、`README`）與 `../dinfo` 有我未提交的修改；dinfo 已轉交他人，要還原或交給接手者由使用者決定。

## 動過的檔案
- `../science_fair/` — 20 個檔案，見 `git show ef96468 427e791`。共用檢查在 `class/Tools.php`：`is_applicant()`（誰能處理報名）、`need_other_one()`（表單說明）、`can_view_rise()`（策展）、`in_period()`（期限）、`filter_appendix_2()`（統計表欄位）。
- `HANDOFF.md` — 本檔，在 Git 中，尚未提交。

## 已做的決策
- 3 天內又有修正、沒有改資料表時，併入原版本、只改日期，不開新版本（使用者決定）。
- commit、推送、上架都要使用者同意；先前對 science_fair 的推送同意只限當時的 2 個 commit。
- 不需在 XOOPS 2.5.x 測試（使用者決定）。
- science_fair 的件數統計表與核章文件開放同校老師填寫，是原本的設計，不加限制；評審的策展頁不顯示學校名稱，和評分頁一致。
- 附件用 32 碼亂碼檔名防止推算網址，不改伺服器設定，Nginx 也有效（使用者決定）。

## 試過但行不通的方法
- 平行執行不同情境的測試 → 共用同一份資料庫快照，會互相覆蓋；同一情境的不同身分才能平行。
- 檢查 XSS 只測欄位的值 → 漏掉陣列的鍵，以及 `redirect_header()` 訊息裡的 `\x3c`。
- 假資料沒有填屆次 → 個資被當成舊屆次遮住，誤判成沒有外洩。
- ego-browser 點到 `confirm()` 會卡住頁面 → 先覆寫 `window.confirm`。
- PowerShell 執行 mysql 會拆壞 `-h127.0.0.1` → 用 Bash，`--host=127.0.0.1`。

## 長期有效的知識
- `docs/TadFiles.md` 是用法與轉移對照；轉移計畫、剩下模組的順序、下載權限與測試方法在 Claude 記憶檔，從 `MEMORY.md` 索引找。
- 測試腳本在 `C:\Users\tad\AppData\Local\Temp\claude\s\125360134115\scratchpad\dlfix`（可能被系統清掉）。開始前跑 `pw.php`，結束後依序跑 `people.php clean`、`cleanup.php`、`final.php`、`dirs.php`。
- `uploads/science_fair/114623` 與 `583502` 是使用者的檔案，不要讀取或刪除。在本機測試上傳前，先清空科展的檢核人員名單，否則會真的寄信。
- actreg（模組 ID 21）的本機測試資料：活動 1、2，報名 1，申訴答案 1；資料表前綴 `xx_`。
- XOOPS 頁面快取會保存 script 清單；改 preload 載入的 JS 後，用後台「系統維護」清除 xoops_cache。
