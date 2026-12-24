# XOOPS 模組修補追蹤（歷史歸檔）

### 2026-11-25 10:20｜完成其餘安全決策、待修項目、TadMarquee 替換與後台更新實測

- 新發現：無
- 已修正：
  - MC-008：`email.php`、`class/Paper.php`、`blocks/tadnews_newspaper.php`、`templates/blocks/tadnews_block_newspaper.tpl`、`language/tchinese_utf8/main.php`、`language/english/main.php`
  - MC-009：`class/Sign.php`、`index.php`、`my_news.php`、`class/Tadnews.php`
  - MC-010：`class/Tadnews.php`
  - MC-013：`class/Cate.php`
  - MC-014：`class/Tadnews.php`（移除 `Utility::test` 兩處）
  - MC-015：刪除 `backend.php`
  - MC-017：`blocks/tadnews_marquee.php`、`templates/blocks/tadnews_block_marquee.tpl`（改用 `tadtools/tad_marquee/tad_marquee.js`），移除 `class/jQuery.Marquee/`
  - MC-018：`sql/mysql.tchinese_utf8.sql`、`sql/mysql.english.sql`、`class/Update.php`
  - MC-020：`admin/main.php`、`admin/page.php`、`class/Tadnews.php`
  - MC-021：`function.php`
  - MC-022：`newspaper.php`、`class/Paper.php`、`index.php`
  - 文件：更新 `README` 與中英文 `changelog.txt`（5.4 尚未釋出）
- 已驗證：
  - 16 個修改過的 PHP 檔在 PHP 8.3／8.5 `php -l` 皆無錯誤
  - 登入 `http://localhost` 管理員帳號並於後台成功執行 `tadnews` 模組更新（樣板寫入與 SQL 升級無錯誤）
  - 前後台 10 個主要入口頁（`admin/main.php`、`admin/page.php`、`admin/tag.php`、`admin/newspaper.php`、`index.php`、`page.php`、`post.php`、`my_news.php`、`newspaper.php`、`archive.php`）皆 HTTP 200 且無 PHP／Smarty 錯誤（驗證 MC-016、MC-020）
  - 實測通過：MC-001（登入帶 token 呼叫 `save_sort.php`）、MC-004 & MC-011（標籤新增／停用／刪除）、MC-006（編輯維持原發布者忽略偽造 `uid`）、MC-008（匿名 GET／無 token POST 拒絕）、MC-009（簽收忽略偽造 `uid` 僅寫入登入者）、MC-014（`?test=sql`／`?test=all_news` 無外洩）、MC-015（`backend.php` 404）、MC-022（匿名看不到未啟用草稿，管理員可見）
- 重新開啟：無
- 未執行的驗證與原因：
  - Chrome DevTools MCP 不可用，且本機尚未建立電子報設定組／啟用跑馬燈區塊，故 MC-002（實際寫入選單）、MC-003（實際刪除訂閱者）、MC-007（實際上傳封面圖）、MC-010（非管理員帳號測試）、MC-012（Linux 部署）、MC-013（多子分類轉換）、MC-017（瀏覽器畫面檢視跑馬燈）待實際操作時確認

### 2026-11-25 10:05｜依使用者授權修正 MC-001～MC-004，並升版 5.4

- 新發現：無
- 已修正：
  - MC-001：`save_sort.php`、`class/Page.php`、`class/Tadnews.php`、`class/Cate.php`、`templates/op_list_tad_all_pages.tpl`、`templates/op_tabs_sort.tpl`、`templates/op_tad_news_form.tpl`、`templates/tadnews_adm_page.tpl`
  - MC-002：`page.php`、`class/Page.php`、`templates/op_list_tad_all_pages.tpl`
  - MC-003：`admin/newspaper.php`、`class/Paper.php`
  - MC-004：`admin/main.php`、`admin/page.php`、`admin/tag.php`、`admin/import.php`、`admin/save_drag.php`、`admin/save_cate_sort.php`、`post.php`、`my_news.php`、`class/Cate.php`、`class/Tag.php`、`class/Importer.php`、`templates/tadnews_adm_main.tpl`、`templates/tadnews_adm_page.tpl`、`templates/tadnews_adm_tag.tpl`、`templates/tadnews_my_news.tpl`
  - 版本：`xoops_version.php` 改為 5.4；`README`、中英文 `changelog.txt` 新增 5.4（尚未釋出）
- 已驗證：
  - 18 個修改過的 PHP 檔在 PHP 8.3／8.4／8.5 `php -l` 皆無錯誤
  - 8 個修改過的模板用 Smarty 3.1.48 編譯皆成功
  - 匿名請求 `save_sort.php`（GET、無 token 的 POST）被拒絕；`page.php?op=add_to_menu` 出現 Token Validation Error
  - 前台 `index.php`、`page.php`、`archive.php`、`newspaper.php`、`ajax_list_content.php` 載入正常，沒有錯誤訊息
- 重新開啟：無
- 未執行的驗證與原因：沒有管理員或作者帳號可以登入，所有登入後的合法操作都未實測；XOOPS 從資料庫讀取樣板，需要先到後台更新模組才會套用新模板
- 建議接手順序：後台更新模組 → 逐一實測上列登入後操作 → MC-010 → MC-008 → MC-009 → MC-013、MC-018 → 其餘

### 2026-11-25 09:40｜tadnews 5.3 全模組（前後台入口、AJAX、App API、class、樣板、JS、SQL、升級程式）

- 新發現：MC-001～MC-022
- 已修正：
  - MC-003（部分）：`class/Paper.php` 加上空 email 防護
  - MC-005：`ajax_list_content.php`
  - MC-006、MC-007：`class/Tadnews.php`
  - MC-011：`admin/tag.php`、`class/Tag.php`
  - MC-012：git 改名 `class/tadnews.php` → `class/Tadnews.php`
  - MC-016：`templates/op_list_tad_all_pages.tpl`、`templates/op_tad_news_form.tpl`、`templates/blocks/tadnews_block_covered.tpl`
- 已驗證：
  - 全模組 PHP 8.3.36／8.4.27／8.5.12 `php -l` 皆無錯誤（修改前後各一次）
  - MC-005：對 `http://localhost/modules/tadnews/ajax_list_content.php` 實測，修正前可注入屬性，修正後被過濾，合法 CSS 正常
  - MC-016：以獨立的 Smarty 3.1.48 渲染替換後的運算式，輸出與原本相同（不是頁面載入，所以狀態仍是未驗證）
  - 已確認全站沒有全域 `Utility` 類別或 `class_alias`，所以 MC-003、MC-011 的 Fatal 判定成立
- 重新開啟：無
- 未執行的驗證與原因：
  - 資料庫索引與 EXPLAIN：`local.json` 的 `ceag` profile 連線需要密碼，依規則不另外找憑證，所以只做靜態檢查
  - XOOPS 2.7.x、Smarty 4／5、jQuery 4：本機只有 XOOPS 2.5.11.1 + Smarty 3.1.48，無法實測
  - MC-006、MC-007、MC-011、MC-003 防護：需要以作者或管理員身分登入操作，本次未實測
  - MC-016：模板改在檔案上，需要到後台更新模組，樣板才會寫入資料庫，本次未載入頁面
  - MC-001、MC-002 的寫入漏洞：為避免改動本機資料，只做靜態確認，未實際觸發
- 建議接手順序：MC-001 → MC-002 → MC-003 → MC-004 → MC-010 → MC-008 → MC-009 → 實測 MC-006／MC-007／MC-011 → MC-013、MC-018 → 其餘低風險項目
