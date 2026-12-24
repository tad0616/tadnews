# AGENTS.md — TadNews 模組

給在本模組工作的 AI 程式代理(Codex、Claude Code 等)看的工作守則。
一律使用**繁體中文(台灣用語)**回覆;程式碼註解用繁體中文,變數、函式、類別名稱用英文。

---

## 1. 模組概況

| 項目 | 值 |
|---|---|
| 模組目錄 | `modules/tadnews/`(網站根目錄 `C:\Users\tad\tn\UniServerZ\www`) |
| 命名空間 | `XoopsModules\Tadnews`(PSR-4,`class/` 由 `preloads/autoloader.php` 自動載入) |
| 版本 | 見 `xoops_version.php` 的 `$modversion['version']`,須與 `README` 最上方版本一致 |
| 相容範圍 | XOOPS 2.5.x 與 2.7.x 同一份程式碼;PHP 8.3 / 8.4 / 8.5;Smarty 3 / 4 / 5 |
| 依賴 | `modules/tadtools/`(Utility、CkEditor、SweetAlert、FormValidator、TadUpFiles 等) |

### 目錄結構

```text
*.php(根目錄)   前台入口:index.php、post.php、page.php、archive.php、my_news.php、
                 newspaper.php、rss.php、app_api.php、ajax_*.php …
admin/           後台頁面(admin/header.php 處理權限)
blocks/          19 個區塊函式(XOOPS 區塊 API 規定為全域函式,不要搬進 class)
class/           業務邏輯:Tadnews.php(主類別)、Tools.php、Cate.php、Page.php、
                 Paper.php、Tag.php、Sign.php、Update.php、Importer.php、TadNewsRest.php
include/         onInstall.php、onUpdate.php、onUninstall.php、search.php
templates/       前台模板(op_*.tpl 為片段、sub_*.tpl 為子模板)
templates/blocks/ 區塊模板
language/        tchinese_utf8/、english/(含各自的 changelog.txt)
sql/             mysql.tchinese_utf8.sql、mysql.english.sql(依語系載入)
```

### 模組特有重點

- `tad_news` 同時存「新聞」與「自訂頁面」,以 `news_kind`(`news` / `page`)區分;
  查詢 `tad_news` 時務必帶上 `news_kind` 條件。
- 管理員判斷是每次請求即時計算 `$tadnews_adm = $xoopsUser->isAdmin()`,不要改成 Session 快取。
- 一般使用者權限走分類層級:`Tools::chk_user_cate_power($kind)` 回傳可操作的分類陣列
  (`'post'` 發文 / `'pass'` 審核),以「陣列是否非空」判斷。
- `class/Tadnews.php` 被大量區塊與頁面呼叫,修改公開方法前先查完整呼叫端;
  新功能不要再新增 `set_xxx()` 這類 fluent setter。
- `function.php` 仍被多個入口檔 `require_once`,不要刪除。

---

## 2. 找程式碼的方式

本模組有 `.codegraph/` 索引。要理解或定位程式碼時,先用 CodeGraph
(`codegraph_explore` 或 `codegraph explore "<符號或問題>"`),再視需要讀檔或 grep。
不要一次讀取整個大型檔案(如 `class/Tadnews.php`),先定位再讀相關片段。

---

## 3. 開發慣例

### 資料存取
- 原生 SQL:表名用 `$xoopsDB->prefix('table')`,字串用 `$xoopsDB->quoteString()`,數值用 `(int)`。
- 優先沿用 `XoopsObject` / `XoopsPersistableObjectHandler` 與 tadtools 的 `Utility::query()`,
  不要在業務邏輯中到處手寫 SQL。
- `admin/import.php`(`class/Importer.php`)會讀取外部表 `topics`、`stories` 等,
  **不得新增對非本模組資料表的寫入**。

### 輸入與輸出安全
- 讀取參數用 `Xmf\Request`,不要直接用 `$_GET` / `$_POST` / `$_REQUEST`。
- 表單送出驗證 token(`$GLOBALS['xoopsSecurity']->check()`),表單內產生 `getTokenHTML()`。
- 輸出到 HTML 一律跳脫,模板用 `|escape`;確定是安全 HTML 才不跳脫。
- 檔案上傳檢查副檔名與 MIME,不可信任使用者提供的檔名。
- 寫入或刪除操作要檢查擁有者/分類權限。

### 檔案開頭
- `class/`、`include/` 內不可直接存取的檔案開頭加:
  `defined('XOOPS_ROOT_PATH') || exit('Restricted access');`
- 入口頁面依 XOOPS 慣例載入 `header.php`;後台頁面需要權限檢查。

### 模板與語言
- 前台文字放進 `language/` 常數檔,新增常數時**同時**補 `tchinese_utf8` 與 `english`。
- 語言檔與 PHP 檔使用 UTF-8(無 BOM)。
- 模板不放複雜邏輯,資料在 PHP 準備好再 `$xoopsTpl->assign()`。
- 使用 Bootstrap 5 class;修改既有模板時若看到 `pull-right`、`data-toggle`、`panel`、
  `glyphicon` 等舊寫法,先提醒,不要擅自全面改寫。

### 共用工具
- 需要表單、分頁、上傳、編輯器、日期等功能時,先到 `modules/tadtools/` 找現成函式或類別,
  閱讀實際原始碼確認名稱與參數後再用;不要複製 tadtools 程式碼到本模組。

### 資料表異動
1. 更新 `sql/mysql.tchinese_utf8.sql` **與** `sql/mysql.english.sql`
2. 在 `class/Update.php` 新增或擴充 `chk_*()`(先檢查欄位/索引是否存在,再 `ALTER TABLE`),
   並由 `include/onUpdate.php` 呼叫
3. 提高 `xoops_version.php` 的版本號(並同步 README,見第 6 節)
- 不要刪除既有欄位,除非使用者明確要求。

---

## 4. 版本相容規則

### XOOPS 2.5.x / 2.7.x
- 不得只針對單一版本寫程式;需要分支時用 `XOOPS_VERSION` + `version_compare()`,集中放在共用函式。
- 使用新 API 前確認 2.5.x 也有;非共通功能用 `function_exists()` / `class_exists()` / `method_exists()` 檢查。
- 不要修改 XOOPS 核心(網站根目錄的 `/class/`、`/include/`、`/kernel/`、`/modules/system/`)。

### PHP 8.3 ~ 8.5
- 宣告所有類別屬性,不建立動態屬性。
- 預設 null 的參數寫成 `?string $x = null`。
- 不用反引號執行 shell、`${var}` 插值、`utf8_encode()` / `utf8_decode()`、`E_STRICT`、
  `trigger_error(..., E_USER_ERROR)`、`(integer)` / `(boolean)` / `(double)`。
- 不用 `null` 當陣列索引;字串函式傳入前先確認不是 null;讀陣列 key 前先確認存在。

### Smarty 3 / 4 / 5
- 禁用 `{php}`;只用 Smarty 內建修飾器,不要把任意 PHP 函式當修飾器。
- 用 `$xoopsTpl->assign()`,不用 `assign_by_ref()` / `register_*`;外掛用 `registerPlugin()`。
- 模板內 CSS/JS 大括號包在 `{literal}...{/literal}`,或放獨立檔案。
- 可能不存在的變數加 `|default:''`。
- 巢狀 `{foreach}` 內外層的 `item` 名稱不可重複。
- 不使用 `\Smarty\Smarty` 等 Smarty 5 命名空間類別。

---

## 5. 驗證

```powershell
# 單檔語法檢查(改完 PHP 檔必跑,8.3 與 8.5 各一次)
C:\Users\tad\tn\UniServerZ\core\php83\php.exe -l path\to\file.php
C:\Users\tad\tn\UniServerZ\core\php85\php.exe -l path\to\file.php

# 整個模組
Get-ChildItem . -Recurse -Filter *.php | ForEach-Object { C:\Users\tad\tn\UniServerZ\core\php83\php.exe -l $_.FullName }
```

- 終端機為 Windows PowerShell 5.1,指令請用 PowerShell 語法。
- 本機網址 `http://localhost/modules/tadnews/`;改完功能要實際開頁面或查資料庫確認結果,
  不能只看語法檢查通過。
- 修改模板後,在 XOOPS 2.5.x 與 2.7.x 各載入一次頁面,確認沒有 Smarty 錯誤或警告。
- 完成時說明如何手動驗證(開哪個頁面、點什麼)。
- 不要在正式站上測試。

---

## 6. README 與更新記錄

- 功能有調整(新增功能、修正問題、升級套件、安全性修正、支援新版 XOOPS/PHP)時,
  在模組根目錄 `README`(無副檔名)最上方記錄;純重構、改註解、調縮排不用記。
- 同時更新 `language/tchinese_utf8/changelog.txt` 與 `language/english/changelog.txt`。
- 格式沿用既有內容:

  ```text
  TadNews 5.4 (尚未釋出)
  ====================================
  1.新增某某功能
  2.修正某某問題
  ```

- 標題有「(尚未釋出)」的版本,新項目直接加入;標題已有釋出日期的版本,
  **先詢問使用者是否開新版號**,不要自行升版。
- 版本號與 `xoops_version.php` 一致,升版時兩邊一起改。
- 每項一行、繁體中文、不寫技術細節;編號為 `1.`(句點後不加空格)。
- 保留 README 原本的 UTF-8 編碼與 CRLF 換行。
- 任務結束時說明是否有更新 README。

---

## 7. 工作規則與禁止事項

- 修改前先讀相關程式,不憑印象猜函式與類別;沿用既有命名與寫法,不擅自重構。
- 一次只做被要求的事,範圍外的問題用文字提醒。
- 大範圍修改前先說明計畫。
- 目錄由 NextCloud 同步:不要建立 `.bak`、`.old`、`test.php` 或大量暫存檔,不新增未被要求的文件。
- 不要讀取、顯示或提交 `mainfile.php`、`.env` 內的密碼;不要修改或提交 `xoops_data/`、`uploads/`、快取。
- 不要執行刪除資料表或清空資料的操作。

### Git
- commit 訊息用繁體中文,簡短說明做了什麼。
- commit 前確認 diff 不含上述敏感檔案。
- 不要自動 `git push`、`git push --force`、`git reset --hard`;只有使用者要求時才 commit。
