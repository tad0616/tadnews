<?php
namespace XoopsModules\Tadnews;

use XoopsModules\Tadtools\Utility;

class Tools
{
    /**
     * 載入區塊專屬輕量樣式（帶 filemtime 破快取，限定 .mod-tadnews-block 命名空間）
     */
    public static function add_block_css(): void
    {
        if (isset($GLOBALS['xoTheme']) && is_object($GLOBALS['xoTheme'])) {
            $v = @filemtime(XOOPS_ROOT_PATH . '/modules/tadnews/css/blocks.css') ?: 1;
            $GLOBALS['xoTheme']->addStylesheet("modules/tadnews/css/blocks.css?v={$v}");
        }
    }

    /**
     * 為文章 HTML 內尚未自適應的 <img> 自動補上 Bootstrap 5 的 img-fluid，
     * 並將行內 style 的固定像素 height 改為 height: auto，避免窄螢幕縮放變形
     */
    public static function ensure_responsive_images(?string $html): string
    {
        if (null === $html || '' === $html || false === stripos($html, '<img')) {
            return (string) $html;
        }

        $result = preg_replace_callback('/<img\b[^>]*>/i', static function (array $matches): string {
            $tag = $matches[0];

            // 1. 若尚未包含 img-fluid，補上 class="img-fluid"（保留既有 class）
            if (preg_match('/\bclass\s*=\s*(["\'])(.*?)\1/is', $tag, $clsMatch)) {
                if (!preg_match('/(?:^|\s)img-fluid(?:\s|$)/i', $clsMatch[2])) {
                    $newClasses = trim($clsMatch[2] . ' img-fluid');
                    $tag        = preg_replace(
                        '/\bclass\s*=\s*(["\'])(.*?)\1/is',
                        'class=' . $clsMatch[1] . $newClasses . $clsMatch[1],
                        $tag,
                        1
                    );
                }
            } else {
                $tag = preg_replace('/^<img\b/i', '<img class="img-fluid"', $tag, 1);
            }

            // 2. 將行內 style 的固定絕對單位 height（如 height: 800px）改為 height: auto，避免手機版縱向變形
            $tag = preg_replace_callback('/\bstyle\s*=\s*(["\'])(.*?)\1/is', static function (array $styleMatch): string {
                $quote    = $styleMatch[1];
                $styleVal = preg_replace(
                    '/(^|;\s*)height\s*:\s*\d+(?:\.\d+)?(?:px|pt|cm|mm|in)\b(\s*!important)?/i',
                    '$1height: auto',
                    $styleMatch[2]
                );

                return 'style=' . $quote . $styleVal . $quote;
            }, $tag, 1);

            return $tag;
        }, $html);

        return null === $result ? $html : $result;
    }

    //自訂頁面選單的權限條件，三個選單區塊與 TadTools 的佈景導覽列共用，內容見 Tadnews::get_search_power_sql()
    public static function get_menu_power()
    {
        global $xoopsUser;
        static $power = [];

        $uid = is_object($xoopsUser) ? (int) $xoopsUser->uid() : 0;
        if (!isset($power[$uid])) {
            $power[$uid] = (new Tadnews())->get_search_power_sql();
        }

        return $power[$uid];
    }

    //放進 <script> 的文字轉成 JavaScript 字串（含前後引號），引號、反斜線與角括號都會轉換，不會提早結束字串或標籤
    public static function js_string($text): string
    {
        return json_encode((string) $text, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    //分類可不可以列在選單上：目前使用者有權限的分類，或底下有看得到的頁面（$pages）
    public static function chk_menu_cate($ncsn, array $pages)
    {
        return !empty($pages) || in_array((int) $ncsn, self::get_menu_power()['ncsn'], true);
    }

    public static function get_pages_recursive($ncsn, $padding, $include_subcategories)
    {
        global $xoopsDB;
        $pages = [];
        $myts  = \MyTextSanitizer::getInstance();
        $power = self::get_menu_power();

        // 獲取當前分類下的文章，只列出目前使用者打得開的
        $sql    = 'SELECT `nsn`, `news_title` FROM `' . $xoopsDB->prefix('tad_news') . "` WHERE `ncsn`=? AND {$power['read']} ORDER BY `page_sort`";
        $result = Utility::query($sql, 'i', [$ncsn]);

        while ($row = $xoopsDB->fetchRow($result)) {
            $nsn                 = $row[0];
            $news_title          = $row[1];
            $pages["page{$nsn}"] = [
                'type'    => 'page',
                'padding' => $padding,
                'title'   => $myts->htmlSpecialChars($news_title),
                'url'     => XOOPS_URL . "/modules/tadnews/page.php?ncsn={$ncsn}&nsn={$nsn}",
                'nsn'     => $nsn,
                'ncsn'    => $ncsn,
            ];
        }

        // 如果需要包含子分類
        if ($include_subcategories) {
            $sql    = 'SELECT `ncsn`, `nc_title`, `of_ncsn` FROM `' . $xoopsDB->prefix('tad_news_cate') . '` WHERE `of_ncsn`=? ORDER BY `sort`';
            $result = Utility::query($sql, 'i', [$ncsn]);

            while ($row = $xoopsDB->fetchRow($result)) {
                $sub_ncsn = $row[0];
                $nc_title = $row[1];
                $of_ncsn  = $row[2];

                // 遞迴獲取子分類的頁面
                $sub_pages = self::get_pages_recursive($sub_ncsn, $padding + 1, $include_subcategories);
                if (!self::chk_menu_cate($sub_ncsn, $sub_pages)) {
                    continue;
                }

                $pages["cate{$sub_ncsn}"] = [
                    'type'    => 'cate',
                    'padding' => $padding,
                    'title'   => $myts->htmlSpecialChars($nc_title),
                    'url'     => XOOPS_URL . "/modules/tadnews/page.php?ncsn={$sub_ncsn}",
                    'ncsn'    => $sub_ncsn,
                    'of_ncsn' => $of_ncsn,
                ];
                $pages = array_merge($pages, $sub_pages);
            }
        }

        return $pages;
    }

    //取得所有類別標題
    public static function block_news_cate($selected = '')
    {
        global $xoopsDB;
        $sc = [];
        if (! empty($selected)) {
            $sc = explode(',', $selected);
        }

        $js = '<script>
            function bbv(){
            i=0;
            var arr = new Array();';

        $sql    = 'SELECT `ncsn`, `nc_title` FROM `' . $xoopsDB->prefix('tad_news_cate') . '` WHERE `not_news`!=? ORDER BY `sort`';
        $result = Utility::query($sql, 's', [1]);

        $option = '';
        while (list($ncsn, $nc_title) = $xoopsDB->fetchRow($result)) {
            $js .= "if(document.getElementById('c{$ncsn}').checked){
            arr[i] = document.getElementById('c{$ncsn}').value;
            i++;
            }";
            $ckecked = (in_array($ncsn, $sc)) ? 'checked' : '';
            $nc_title = \MyTextSanitizer::getInstance()->htmlSpecialChars($nc_title);
            $option .= "<span style='white-space:nowrap;'><input type='checkbox' id='c{$ncsn}' value='{$ncsn}' class='bbv' onChange=bbv() $ckecked><label for='c{$ncsn}'>$nc_title</label></span> ";
        }

        $js .= "document.getElementById('bb').value=arr.join(',');
    }
    </script>";

        $main['js']   = $js;
        $main['form'] = $option;

        return $main;
    }

    //取得所有類別標題（已跳脫，可直接輸出）
    public static function get_all_news_cate($ncsn_arr_str = '')
    {
        global $xoopsDB;
        $ncsn_arr = [];
        if ($ncsn_arr_str) {
            $ncsn_arr = explode(',', $ncsn_arr_str);
        }

        $sql    = 'SELECT `ncsn`, `nc_title` FROM `' . $xoopsDB->prefix('tad_news_cate') . '` ORDER BY `sort`';
        $result = $xoopsDB->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

        while (list($ncsn, $nc_title) = $xoopsDB->fetchRow($result)) {
            if (empty($ncsn_arr_str) or in_array($ncsn, $ncsn_arr)) {
                $data[$ncsn] = \MyTextSanitizer::getInstance()->htmlSpecialChars($nc_title);
            }
        }

        return $data;
    }

    //取得所有標籤
    public static function get_all_news_tag()
    {
        global $xoopsDB;
        $sql    = 'SELECT `tag_sn`, `tag` FROM `' . $xoopsDB->prefix('tad_news_tags') . '`';
        $result = $xoopsDB->query($sql);

        $data = [];
        while (list($tag_sn, $tag) = $xoopsDB->fetchRow($result)) {
            $data[$tag_sn] = $tag;
        }

        return $data;
    }

    //取得所有標籤
    public static function block_news_tags($selected = '')
    {
        global $xoopsDB;

        $sc = [];
        if (! empty($selected)) {
            $sc = explode(',', $selected);
        }

        $js = '<script>
            function bbv(){
              i=0;
              var arr = new Array();';

        $sql    = 'SELECT `tag_sn`, `tag` FROM `' . $xoopsDB->prefix('tad_news_tags') . '` WHERE `enable`=?';
        $result = Utility::query($sql, 's', [1]) or Utility::web_error($sql, __FILE__, __LINE__);

        $option = '';
        while (list($tag_sn, $tag) = $xoopsDB->fetchRow($result)) {
            $js .= "if(document.getElementById('c{$tag_sn}').checked){
                arr[i] = document.getElementById('c{$tag_sn}').value;
                i++;
            }";
            $ckecked = in_array($tag_sn, $sc) ? 'checked' : '';
            $option .= "<span style='white-space:nowrap;'><input type='checkbox' id='c{$tag_sn}' value='{$tag_sn}' class='bbv' onChange=bbv() $ckecked><label for='c{$tag_sn}'>$tag</label></span> ";
            $tags[$tag_sn] = $tag;
        }

        $js .= "document.getElementById('bb').value=arr.join(',');
    }
    </script>";

        $main['js']   = $js;
        $main['form'] = $option;
        $main['tags'] = $tags;

        return $main;
    }

    public static function block_get_page_cate($the_ncsn = 0)
    {
        $pages  = self::get_pages_recursive($the_ncsn, 0, true);
        $result = [
            'title'   => [],
            'of_ncsn' => [],
            'url'     => [],
        ];

        $i = 10000;
        foreach ($pages as $key => $page) {
            if ($page['type'] === 'cate') {
                $ncsn                     = substr($key, 4);
                $result['title'][$ncsn]   = $page['title'];
                $result['of_ncsn'][$ncsn] = isset($page['of_ncsn']) ? $page['of_ncsn'] : $the_ncsn;
                $result['url'][$ncsn]     = $page['url'];
            } else {
                $result['title'][$i]   = $page['title'];
                $result['of_ncsn'][$i] = $page['ncsn'];
                $result['url'][$i]     = $page['url'];
                $i++;
            }
        }

        return $result;
    }

    //目前登入者是否為本模組的管理員（區塊會顯示在其他模組的頁面，isAdmin() 不帶參數會變成檢查那個模組的管理權）
    public static function is_tadnews_admin()
    {
        global $xoopsUser;

        if (empty($xoopsUser) || !is_object($xoopsUser)) {
            return false;
        }
        $module = xoops_getHandler('module')->getByDirname('tadnews');

        return is_object($module) && $xoopsUser->isAdmin($module->getVar('mid'));
    }

    //判斷目前登入者在哪些類別中有發表的權利
    public static function chk_user_cate_power($kind = 'post')
    {
        global $xoopsDB, $xoopsUser, $tadnews_adm;
        if (empty($xoopsUser)) {
            return [];
        }
        //判斷是否對該模組有管理權限
        if (! isset($tadnews_adm)) {
            $tadnews_adm = self::is_tadnews_admin();
        }
        // 初始化可操作分類陣列
        $ok_cat = [];

        if ($tadnews_adm) {
            $ok_cat[] = 0;
        }

        $col = ('post' === $kind) ? 'enable_post_group' : 'enable_group';

        //非管理員才要檢查
        $where  = ($tadnews_adm) ? '' : "WHERE `{$col}` != ''";
        $sql    = 'SELECT `ncsn`, `' . $col . '` FROM `' . $xoopsDB->prefix('tad_news_cate') . '` ' . $where;
        $result = $xoopsDB->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

        while (list($ncsn, $power) = $xoopsDB->fetchRow($result)) {
            if ($tadnews_adm or 'pass' === $kind) {
                $ok_cat[] = (int) $ncsn;
            } else {
                $power_array = explode(',', $power);
                foreach ($power_array as $gid) {
                    // $gid = (int) $gid;
                    if (in_array($gid, $xoopsUser->getGroups())) {
                        $ok_cat[] = (int) $ncsn;
                        break;
                    }
                }
            }
        }

        return $ok_cat;
    }

}
