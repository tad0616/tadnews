<?php
namespace XoopsModules\Tadnews;

use XoopsModules\Tadnews\Tools;
use XoopsModules\Tadtools\CkEditor;
use XoopsModules\Tadtools\FormValidator;
use XoopsModules\Tadtools\StarRating;
use XoopsModules\Tadtools\SweetAlert2;
use XoopsModules\Tadtools\TadDataCenter;
use XoopsModules\Tadtools\TadFiles;
use XoopsModules\Tadtools\TadFiles\TadFilesException;
use XoopsModules\Tadtools\Utility;
use XoopsModules\Tadtools\Wcag;

//TadNews物件
/*

//設定種類（news , page ,mixed）
$this->set_news_kind($new_kind="news");

//設定是否開啟選擇模式（應該只用在 list 模式）
$this->set_news_check_mode($mode="0");

//設定編輯器( elrte , ck)
$this->set_news_editor($editor="ck");

//設定是否使用拉動排序工具（應該只用在 list 模式）
$this->set_sort_tool($mode="0");

//設定是否秀出草稿
$this->set_show_enable($enable="1");

//設定欲觀看分類（指定編號、陣列或不指定）
$this->set_view_ncsn($ncsn="");

//設定欲觀看標籤（指定編號、陣列或不指定）
$this->set_view_tag($tag_sn="");

//設定欲觀看文章（指定編號、陣列或不指定）
$this->set_view_nsn($nsn="");

//取得欲觀看文章（指定編號、陣列或不指定）
$this->get_view_nsn();

//設定欲觀看文章
$this->set_show_month($ym="");

//設定欲觀看作者
$this->set_view_uid($uid="");

//設定顯示方式（summary,list,one）
$this->set_show_mode($show_mode="summary");

//設定顯示資料數(int , none)
$this->set_show_num($show_num="10");

//設定管理工具
$this->set_admin_tool($admin_tool=false);

//設定是否列出分類篩選工具
$this->set_news_cate_select($show='0');

//設定是否列出作者篩選工具
$this->set_news_author_select($show='0');

//裁切標題
$this->set_title_length($length=0);

//封面圖片設定
$this->set_cover($show=false,$css="");

//顯示摘要文字（$num=int or "page_break" 根據摘要符號來裁切 or "full"全文 or ''不要）
$this->set_summary($num="",$css="");

//略過文章設定
$this->set_skip_news($num=0);

//設定是否使用評分機制
$this->set_use_star_rating($val=false);

//取得新聞（assign=直接套入樣板，return=傳回陣列）
$this->get_news($mode='assign');

//取得分類新聞（assign=直接套入樣板，return=傳回陣列）
$this->get_cate_news($mode='assign');

//取得分類下拉選單
$this->get_tad_news_cate_option(0,0,$v="",$blank=true,$this_ncsn="",$no_self="0",$not_news=NULL);

//以流水號取得某筆tad_news資料
$this->get_tad_news($nsn="",$uid_chk=false);

// 所有前置字串
$this->prefix_tags();

//前置字串 ($mode='all' 不管啟動或關閉，一律顯示，適用於管理界面)
$this->mk_prefix_tag($tag_sn,$mode='');

//計數器
$this->add_counter($nsn);

//解析分類的設定檔
$this->get_setup($setup="");

//tad_news編輯表單
$this->tad_news_form($nsn="",$ncsn="");

//新增資料到tad_news中
$this->insert_tad_news();

//自動取得新排序
$this->get_max_sort($of_ncsn="",$not_news=0);

//以流水號取得某筆tad_news_cate資料
$this->get_tad_news_cate($ncsn="");

//更新tad_news某一筆資料
$this->update_tad_news($nsn="");

//啟動某一篇文章
$this->enable_tad_news($nsn="");

//刪除tad_news某筆資料資料
$tadnews=new Tadnews();
$Tadnews->delete_tad_news($nsn);

 */

class Tadnews
{
    //「不允許上傳的檔案副檔名」留空時的預設清單：瀏覽器會當成網頁執行的檔案，以及執行檔
    private const DEFAULT_UPLOAD_DENY = 'html;htm;xhtml;xht;xml;xsl;svg;svgz;js;exe;bat';

    //內容常是 HTML 或 XML 的文件（例如校務系統匯出的 .xls），瀏覽器不會當成網頁執行，不套用預設清單以免誤擋
    private const DOCUMENT_EXTS = ['doc', 'xls', 'ppt', 'txt', 'csv', 'kml', 'gpx'];

    //封面圖樣式可以選的值，與編輯表單（fragment3.tpl）的選項相同
    private const PIC_CSS_OPTIONS = [
        'border_style'        => ['solid', 'dashed', 'double', 'dotted', 'groove', 'ridge', 'inset', 'outset', 'none'],
        'float'               => ['left', 'right', 'none'],
        'background_repeat'   => ['no-repeat', 'repeat', 'repeat-x', 'repeat-y'],
        'background_position' => ['left top', 'left center', 'left bottom', 'right top', 'right center', 'right bottom', 'center top', 'center center', 'center bottom'],
        'background_size'     => ['contain', 'cover'],
    ];

    public $kind = 'news'; //news,page,mixed
    public $now;
    public $today;
    public $view_ncsn;
    public $view_tag;
    public $view_nsn;
    public $view_uid;
    public $show_mode          = 'summary'; //summary,list,cate,one
    public $show_num           = '10';
    public $admin_tool         = false;
    public $show_enable        = 1;
    public $show_cate_select   = 0;
    public $show_author_select = 0;
    public $show_files         = true;
    public $news_check_mode    = 0;
    public $batch_tool         = '';
    public $sort_tool          = 0;
    public $summary_num        = 0;
    public $summary_css        = '';
    public $title_length       = '';
    public $cover_use          = false;
    public $cover_css          = '';
    public $skip_news          = 0;
    public $use_star_rating    = false;
    public $view_month         = '';
    public $editor             = 'ck';
    public $only_one_ncsn      = false;
    public $row                = 'row-fluid';
    public $span               = 'span';
    public $mini               = 'mini';
    public $inline             = ' inline';
    public $keyword            = '';
    public $start_day          = '';
    public $end_day            = '';
    private ?TadFiles $files  = null; //附件工具，首次使用時才建立
    private $TadDataCenter;
    private $tadnewsConfig;
    private $uid;
    private $groups = [];
    private $cate_enable_group; //各分類開放閱讀的群組，首次使用時才讀取
    private bool $code_removed = false; //這次存檔是否移除了內文裡的程式碼

    //建構函數
    public function __construct($uid = null, $groups = null)
    {
        global $xoopsUser;

        xoops_loadLanguage('main', 'tadnews');

        $this->now           = date('Y-m-d', xoops_getUserTimestamp(time()));
        $this->today         = date('Y-m-d H:i:s', xoops_getUserTimestamp(time()));
        $this->tadnewsConfig = Utility::getXoopsModuleConfig('tadnews');

        if ('1' == $this->tadnewsConfig['use_star_rating']) {
            $this->set_use_star_rating(true);
        }
        $this->TadDataCenter = new TadDataCenter('tadnews');

        if (!is_null($uid)) {
            $this->uid = $uid;
        } elseif ($xoopsUser) {
            $this->uid = $xoopsUser->uid();
        }

        if (!is_null($groups)) {
            $this->groups = $groups;
        } elseif ($xoopsUser) {
            $this->groups = $xoopsUser->getGroups();
        }
    }
    public function set_var($name = '', $val = '')
    {
        $this->$name = $val;
    }

    //是否僅秀出單一分類下的文章
    public function set_only_one_ncsn($set = false)
    {
        $this->only_one_ncsn = $set;
    }

    //設定種類
    public function set_news_kind($new_kind = 'news')
    {
        $this->kind = $new_kind;
    }

    //設定是否開啟選擇模式
    public function set_news_check_mode($mode = '0')
    {
        $this->news_check_mode = $mode;
        $this->batch_tool      = $this->batch_tool();
    }

    //設定編輯器
    public function set_news_editor($editor = 'ck')
    {
        $this->editor = $editor;
    }

    //設定是否使用拉動排序工具
    public function set_sort_tool($mode = '0')
    {
        $this->sort_tool = $mode;
    }

    //設定是否秀出草稿
    public function set_show_enable($enable = '1')
    {
        $this->show_enable = $enable;
    }

    //設定欲觀看分類
    public function set_view_ncsn($ncsn = '')
    {
        global $xoopsDB;

        $this->view_ncsn = $ncsn;
        if (!is_array($ncsn) and !empty($ncsn)) {
            $sql    = 'SELECT `not_news` FROM `' . $xoopsDB->prefix('tad_news_cate') . '` WHERE `ncsn`=?';
            $result = Utility::query($sql, 'i', [$ncsn]) or Utility::web_error($sql, __FILE__, __LINE__);

            list($not_news) = $xoopsDB->fetchRow($result);
            if (1 == $not_news) {
                $this->set_news_kind('page');
            }
        }
    }

    //設定欲觀看標籤
    public function set_view_tag($tag_sn = '')
    {
        $this->view_tag = $tag_sn;
    }

    //設定欲觀看文章
    public function set_view_nsn($nsn)
    {
        $this->view_nsn = $nsn;
    }

    //設定關鍵字
    public function set_keyword($keyword = '')
    {
        $this->keyword = $keyword;
    }

    //設定起始日期
    public function set_start_day($start_day = '')
    {
        $this->start_day = $start_day;
    }

    //設定結束日期
    public function set_end_day($end_day = '')
    {
        $this->end_day = $end_day;
    }

    //取得欲觀看文章
    public function get_view_nsn()
    {
        return $this->view_nsn;
    }

    //設定欲觀看文章
    public function set_show_month($ym = '')
    {
        $this->view_month = $ym;
    }

    //設定欲觀看作者
    public function set_view_uid($uid = '')
    {
        $this->view_uid = $uid;
    }

    //設定顯示方式，summary,list,cate
    public function set_show_mode($show_mode = 'summary')
    {
        $this->show_mode = $show_mode;
    }

    //設定顯示資料數
    public function set_show_num($show_num = '10')
    {
        $this->show_num = $show_num;
    }

    //設定管理工具
    public function set_admin_tool($admin_tool = false)
    {
        $this->admin_tool = $admin_tool;
    }

    //設定是否列出分類篩選工具
    public function set_news_cate_select($show = '0')
    {
        $this->show_cate_select = $show;
    }

    //設定是否列出作者篩選工具
    public function set_news_author_select($show = '0')
    {
        $this->show_author_select = $show;
    }

    //裁切標題
    public function set_title_length($length = 0)
    {
        $this->title_length = (int) $length;
    }

    //封面圖片設定
    public function set_cover($show = false, $css = '')
    {
        $this->cover_use = $show;
        $this->cover_css = $css;
    }

    //顯示摘要文字
    public function set_summary($num = '', $css = '')
    {
        $this->summary_num = $num;
        $this->summary_css = $css;
    }

    //略過文章設定
    public function set_skip_news($num = 0)
    {
        $this->skip_news = (int) $num;
    }

    //設定是否使用評分機制
    public function set_use_star_rating($val = false)
    {
        $this->use_star_rating = $val;
    }

    //取得圖片
    public function get_news_cover($ncsn = '', $col_name = '', $col_sn = '', $mode = 'big', $style = 'db', $only_url = false, $id = 'cover_pic')
    {
        global $xoopsDB;

        $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('tadnews_files_center') . "` WHERE `col_name`='{$col_name}' AND `col_sn`='{$col_sn}' ORDER BY `sort`";
        $result = $xoopsDB->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

        while ($all = $xoopsDB->fetchArray($result)) {
            $description = $all['description'];
            $file_name   = $all['file_name'];

            $style_set = htmlspecialchars((string) ('db' === $style ? $description : $style), ENT_QUOTES, _CHARSET, false);
            //die($style_set);

            if (empty($style_set) and !$only_url) {
                return;
            }

            if ('big' !== $mode) {
                if ($only_url) {
                    return XOOPS_URL . "/uploads/tadnews/image/.thumbs/{$file_name}";
                }
                $img = ('db' === $style) ? "<a href='" . XOOPS_URL . "/modules/tadnews/index.php?ncsn={$ncsn}&nsn=$col_sn'><div id='$id' style='color:transparent; background-image:url(" . XOOPS_URL . "/uploads/tadnews/image/.thumbs/{$file_name});{$style_set}'>image</div></a>" : "<a href='" . XOOPS_URL . "/modules/tadnews/index.php?ncsn={$ncsn}&nsn=$col_sn' class='thumbnails' style='{$style_set}'><img src='" . XOOPS_URL . "/uploads/tadnews/image/.thumbs/{$file_name}' alt='{$file_name}' title='{$file_name}' style='width: 100%;'></a>";

                return $img;
            }
            if ($only_url) {
                return XOOPS_URL . "/uploads/tadnews/image/{$file_name}";
            }
            $img = ('db' === $style) ? "<a href='" . XOOPS_URL . "/modules/tadnews/index.php?ncsn={$ncsn}&nsn=$col_sn'><div id='$id' style='color:transparent; background-image:url(" . XOOPS_URL . "/uploads/tadnews/image/{$file_name});{$style_set}'>image</div></a>" : "<a href='" . XOOPS_URL . "/modules/tadnews/index.php?ncsn={$ncsn}&nsn=$col_sn' class='thumbnails' style='{$style_set}'><img src='" . XOOPS_URL . "/uploads/tadnews/image/{$file_name}' alt='{$file_name}' title='{$file_name}' style='width: 100%;'></a>";

            return $img;
        }
    }

    //置頂圖示
    private function get_news_pic($always_top = '', $post_date = '')
    {
        $always_top_pic = ('1' == $always_top) ? "<img src='" . XOOPS_URL . "/modules/tadnews/images/top.gif' alt='" . _TADNEWS_ALWAYS_TOP . "' title='" . _TADNEWS_ALWAYS_TOP . "' hspace=3 align='absmiddle'>" : $this->get_today_pic($post_date);

        return $always_top_pic;
    }

    //今日文章
    private function get_today_pic($post_date = '')
    {
        $today_pic = ($this->now == $post_date) ? "<img src='" . XOOPS_URL . "/modules/tadnews/images/today.gif' alt='" . _TADNEWS_TODAY_NEWS . "' title='" . _TADNEWS_TODAY_NEWS . "' hspace=3 align='absmiddle'>" : '';

        return $today_pic;
    }

    //取得新聞 $mode = 'assign','return','app'
    public function get_news($mode = 'assign', $admin = false, $highlighter = true)
    {
        global $xoopsDB, $xoopsTpl, $xoTheme, $tadnews_adm;
        if ($admin) {
            $tadnews_adm = $admin;
        } elseif (!isset($tadnews_adm)) {
            $tadnews_adm = Tools::is_tadnews_admin();
        }

        $rating_js = '';
        if ($highlighter) {
            //設定是否需要高亮度語法
            Utility::prism();
        }

        $where_news = $show_cate_title = '';

        //看目前是列出所有文章？還是指定目錄文章？還是單獨一頁？還是一堆指定文章

        //秀出單一篇文章
        if (!empty($this->view_nsn) and is_numeric($this->view_nsn)) {
            //完整內容
            //$this->set_summary('full');
            $this->set_show_num(1);
            $this->set_show_mode('one');
            $this->add_counter($this->view_nsn);

            //找出相關資訊
            $sql2    = 'SELECT * FROM `' . $xoopsDB->prefix('tad_news') . '` WHERE `nsn`=?';
            $result2 = Utility::query($sql2, 'i', [$this->view_nsn]) or Utility::web_error($sql2, __FILE__, __LINE__);

            $view_news = $xoopsDB->fetchArray($result2);
            $ncsn      = empty($view_news) ? null : $view_news['ncsn'];
            //內文只有網址的文章會直接轉址，要先確認看得到文章，否則等於洩漏內文
            if ($this->can_view_news($view_news) && ($redirect = $this->only_url($view_news['news_content'], $this->view_nsn))) {
                header("location: {$redirect}");
                exit;
            }

            $this->set_view_ncsn($ncsn);

            $sql2    = 'SELECT `not_news`, `nc_title` FROM `' . $xoopsDB->prefix('tad_news_cate') . '` WHERE `ncsn` = ?';
            $result2 = Utility::query($sql2, 'i', [$this->view_ncsn]) or Utility::web_error($sql2, __FILE__, __LINE__);

            list($not_news, $show_cate_title) = $xoopsDB->fetchRow($result2);
            $show_cate_title                  = \MyTextSanitizer::getInstance()->htmlSpecialChars($show_cate_title);

            $kind = ($not_news) ? 'page' : 'news';
            $this->set_news_kind($kind);

            //分析目前觀看得是新聞還是自訂頁面
            if ('news' === $this->kind) {
                $kind_chk = "and not_news!='1'";
            } elseif ('page' === $this->kind) {
                $kind_chk = "and not_news='1'";
            } else {
                $kind_chk = '';
            }

            $where_cate = " and ncsn='{$this->view_ncsn}'";
            $where_news = " and nsn='{$this->view_nsn}'";

            //秀出一堆指定文章
        } elseif (!empty($this->view_nsn) and is_array($this->view_nsn)) {
            //die(var_export($this->view_nsn));
            //完整內容
            $this->set_summary(0);
            //不限篇數
            $this->set_show_num(0);
            $all_nsn = implode(',', (Array) $this->view_nsn);

            //找出相關資訊
            $sql2    = 'SELECT `ncsn` FROM `' . $xoopsDB->prefix('tad_news') . '` GROUP BY `ncsn`';
            $result2 = Utility::query($sql2) or Utility::web_error($sql2, __FILE__, __LINE__);

            while (list($ncsn) = $xoopsDB->fetchRow($result2)) {
                $all_ncsn[$ncsn] = $ncsn;
            }

            // Utility::dd($all_ncsn);

            $this->set_view_ncsn($all_ncsn);

            $all_ncsn = implode(',', (Array) $this->view_ncsn);

            //分析目前觀看得是新聞還是自訂頁面
            $kind_chk   = '';
            $where_cate = empty($all_ncsn) ? '' : " and ncsn in($all_ncsn)";
            $where_news = " and nsn in($all_nsn)";
            //秀出分類或不指定
        } else {
            //die(var_export($this->view_nsn));

            //分析目前觀看得是新聞還是自訂頁面
            if ('news' === $this->kind) {
                $kind_chk = "and not_news!='1'";
            } elseif ('page' === $this->kind) {
                $kind_chk = "and not_news='1'";
            } else {
                $kind_chk = '';
            }

            //假如沒有指定觀看分類
            if (null === $this->view_ncsn) {
                $where_cate = '';
                //若指定觀看的分類是陣列（限定觀看的分類）
            } elseif (is_array($this->view_ncsn)) {
                $all_ncsn   = implode(',', (Array) $this->view_ncsn);
                $where_cate = empty($all_ncsn) ? '' : "and ncsn in($all_ncsn)";
                //指定觀看某一個分類
            } elseif ($this->only_one_ncsn or $this->view_ncsn) {
                $where_cate = "and `ncsn` = '{$this->view_ncsn}'";
            } else {
                $where_cate = '';
                //2016-06-28 避免RSS抓不到部份目錄
            }
        }

        //設定是否需要評分工具
        if ($this->use_star_rating) {
            if ('one' === $this->show_mode) {
                $StarRating = new StarRating('tadnews', '10', '', 'simple');
            } else {
                $StarRating = new StarRating('tadnews', '10', 'show', 'simple');
            }
        }

        $ncsn = isset($ncsn) ? $ncsn : '';
        //找指定的分類
        $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('tad_news_cate') . '` WHERE 1 ' . $kind_chk . ' ' . $where_cate . ' ORDER BY `sort`';
        $result = $xoopsDB->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

        //$ncsn , $of_ncsn , $nc_title , $enable_group , $enable_post_group , $sort , $cate_pic , $not_news , $setup
        $ncsn_ok = $cates = $cate_setup = $only_title_cate = [];
        while (false !== ($all_cate = $xoopsDB->fetchArray($result))) {
            $ncsn              = $all_cate['ncsn'];
            $of_ncsn           = $all_cate['of_ncsn'];
            $nc_title          = $all_cate['nc_title'];
            $enable_group      = $all_cate['enable_group'];
            $enable_post_group = $all_cate['enable_post_group'];
            $sort              = $all_cate['sort'];
            $cate_pic          = $all_cate['cate_pic'];
            $not_news          = $all_cate['not_news'];
            $setup             = $all_cate['setup'];

            //是否僅秀出標題
            $only_title = false !== mb_strpos($setup, 'only_title=1') ? true : false;

            $not_news_arr[$ncsn] = $not_news;

            //只有可讀的分類才納入(或者允許看標題的也可以納入
            $cate_read_power = $this->chk_cate_power($enable_group);

            if ($cate_read_power or $only_title) {
                //該使用者可觀看的分類編號陣列
                $ncsn_ok[] = $ncsn;
                //可觀看分類名稱
                $cates[$ncsn]      = $nc_title;
                $cate_setup[$ncsn] = $setup;
                if (!$cate_read_power) {
                    $only_title_cate[$ncsn]       = $only_title;
                    $only_title_cate_group[$ncsn] = Utility::txt_to_group_name($enable_group, '', ' , ');
                }
            }
        }

        $ncsn_cate_setup = isset($cate_setup[$ncsn]) ? $cate_setup[$ncsn] : '';
        $set             = $this->get_setup($ncsn_cate_setup);
        //分類沒存過設定時 get_setup() 回傳 ''，補成預設值（工具列、標題預設顯示）
        if (!is_array($set)) {
            $set = ['title' => 1, 'tool' => 1];
        }
        if ('page' === $this->kind) {
            //die(var_dump($cate_setup[$ncsn]));
            //die(var_dump($set));
            //title=0;tool=0;comm=0;breadcrumbs=1
            if ('return' === $mode) {
                foreach ($set as $key => $value) {
                    $main['cate_set_' . $key] = $value;
                }
            } elseif ('app' === $mode) {
            } else {
                foreach ($set as $key => $value) {
                    $xoopsTpl->assign('cate_set_' . $key, $value);
                }
            }
        } else {
            $only_title = isset($set['only_title']) ? $set['only_title'] : 0;
            if ('return' === $mode) {
                $main['cate_only_title'] = $only_title;
            } elseif ('app' === $mode) {
            } else {
                $xoopsTpl->assign('cate_only_title', $only_title);
            }
        }

        if (empty($ncsn_ok)) {
            $where_cate = "and ncsn=''";
        } else {
            $ok_cate = implode(',', (Array) $ncsn_ok);

            //假如沒有指定觀看分類
            if (null === $this->view_ncsn) {
                if ('page' === $this->kind) {
                    $where_cate = (empty($ok_cate)) ? 'and 0' : "and ncsn in($ok_cate)";
                } else {
                    $where_cate = (empty($ok_cate)) ? "and ncsn='0'" : "and (ncsn in($ok_cate) or ncsn='0')";
                }
                //若指定觀看的分類是陣列（限定觀看的分類）
            } elseif (is_array($this->view_ncsn)) {
                $where_cate = empty($ok_cate) ? '' : "and ncsn in($ok_cate)";
                //指定觀看某一個分類
            } elseif ($this->only_one_ncsn or $this->view_ncsn) {
                $where_cate = "and `ncsn` = '{$this->view_ncsn}'";
            } else {
                $where_cate = '';
                //2016-06-28 避免RSS抓不到部份目錄
            }
        }

        //假如沒有指定觀看作者
        if (!empty($this->view_uid)) {
            $where_uid = "and uid='{$this->view_uid}'";
        } else {
            $where_uid = '';
        }

        //假如有指定標籤
        if (!empty($this->view_tag)) {
            if (is_array($this->view_tag)) {
                $all_view_tag = implode("', '", (Array) $this->view_tag);
                $where_tag    = "and prefix_tag in('{$all_view_tag}')";
            } else {
                $where_tag = "and prefix_tag = '{$this->view_tag}'";
            }
        } else {
            $where_tag = '';
        }

        if ('page' === $this->kind) {
            $desc = 'order by ncsn , page_sort';
        } elseif (!empty($this->view_nsn) and is_array($this->view_nsn)) {
            $nsn_order = implode(',', (Array) $this->view_nsn);
            $desc      = "order by field(`nsn` , $nsn_order)";
        } elseif ('news' === $this->kind) {
            $desc = 'order by always_top desc , start_day desc';
        } else {
            $desc = 'order by always_top desc , start_day desc';
        }

        //判斷是否要檢查日期（自訂頁面不用）
        if ($this->admin_tool) {
            $date_chk = '';
        } else {
            $base_chk = "and start_day < '{$this->today}' and (end_day >= '{$this->today}' or end_day = '0000-00-00 00:00:00') ";

            if (!empty($this->view_month)) {
                $month_start = $this->view_month . '-01 00:00:00';
                $month_end   = date('Y-m-d 00:00:00', strtotime($month_start . ' +1 month'));
                $date_chk    = "{$base_chk} and start_day >= '{$month_start}' and start_day < '{$month_end}' ";
            } else {
                $date_chk = $base_chk;

                if ($this->start_day) {
                    $date_chk .= " and start_day >= '{$this->start_day}' ";
                }

                if ($this->end_day) {
                    $end_day_next = date('Y-m-d 00:00:00', strtotime($this->end_day . ' +1 day'));
                    $date_chk     .= " and start_day < '{$end_day_next}' ";
                }
            }
        }

        $and_enable = (1 == $this->show_enable) ? "and enable='1'" : '';

        //判斷是否有關鍵字
        if (!empty($this->keyword)) {
            //keyword 來自使用者輸入（ajax_list_content.php / ajax_table_content.php），且本查詢後續要交給
            //Utility::getPageBar() 以字串形式再跑一次，無法用預處理，故在此逐層跳脫：
            //先 escape 引號與反斜線防注入，再跳脫 LIKE 的萬用字元 % 與 _
            $keyword     = addcslashes($xoopsDB->escape($this->keyword), '%_');
            //規則同站內搜尋；看不到的文章也不能計入總數，否則可以用關鍵字試探內容
            $power       = $this->get_search_power_sql();
            $and_keyword = "and {$power['read']} and (`news_title` like '%{$keyword}%' or ({$power['content']} and `news_content` like '%{$keyword}%'))";
        } else {
            $and_keyword = '';
        }

        // 不需要顯示內文時（僅標題），不撈 news_content
        $news_cols = empty($this->summary_num) ? '`nsn`, `ncsn`, `news_title`, `start_day`, `end_day`, `enable`, `uid`, `passwd`, `enable_group`, `counter`, `prefix_tag`, `always_top`, `always_top_date`, `have_read_group`, `page_sort`' : '*';

        // 初始化分頁條與總筆數
        $bar   = '';
        $total = 0;
        if (!empty($this->skip_news)) {
            // 計算總數時只需要 nsn，避免把所有文章內容載入記憶體
            $sql    = 'select `nsn` from ' . $xoopsDB->prefix('tad_news') . " where 1 $where_news $and_enable $where_uid $where_tag $where_cate $and_keyword $date_chk $desc";
            $result = $xoopsDB->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);
            $total  = $xoopsDB->getRowsNum($result);

            $limit = (empty($this->show_num) or 'none' === $this->show_num) ? '' : "limit {$this->skip_news} , {$this->show_num}";
            $sql   = "select {$news_cols} from " . $xoopsDB->prefix('tad_news') . " where 1 $where_news $and_enable $where_uid $where_tag $where_cate $and_keyword $date_chk  $desc $limit";
        } else {
            $limit = empty($this->show_num) ? '10' : $this->show_num;
            $sql   = "select {$news_cols} from " . $xoopsDB->prefix('tad_news') . " where 1 $where_news $and_enable $where_uid $where_tag $where_cate $and_keyword $date_chk  $desc";
            if (empty($this->view_month) and 'none' !== $this->show_num) {
                //getPageBar 會執行完整查詢來計算總數，故先以只取 nsn 的語法計算，再換回完整欄位
                $count_sql = preg_replace('/^select .*? from /', 'select `nsn` from ', $sql, 1);
                $PageBar   = Utility::getPageBar($count_sql, $limit);
                $bar       = $PageBar['bar'];
                $sql       = preg_replace('/^select `nsn` from /', "select {$news_cols} from ", $PageBar['sql'], 1);
                $total     = $PageBar['total'];
            }
        }

        $show_sql = $sql;

        $result = $xoopsDB->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

        //分類篩選工具
        if ($this->show_cate_select) {
            $not_news    = ('news' === $this->kind) ? 0 : 1;
            $cate_select = $this->news_cate_select($not_news);
        } else {
            $cate_select = '';
        }

        //作者篩選工具
        if ($this->show_author_select) {
            $author_select = $this->news_author_select();
        } else {
            $author_select = '';
        }
        $all_news    = [];
        $i           = 0;
        $prefix_tags = $this->prefix_tags();
        $myts        = \MyTextSanitizer::getInstance();

        while (false !== ($news = $xoopsDB->fetchArray($result))) {
            $nsn             = $news['nsn'];
            $ncsn            = $news['ncsn'];
            $news_title      = $news['news_title'];
            $news_content    = $news['news_content'] ?? '';
            $start_day       = $news['start_day'];
            $end_day         = $news['end_day'];
            $enable          = $news['enable'];
            $uid             = $news['uid'];
            $passwd          = $news['passwd'];
            $enable_group    = $news['enable_group'];
            $counter         = $news['counter'];
            $prefix_tag      = $news['prefix_tag'];
            $always_top      = $news['always_top'];
            $always_top_date = $news['always_top_date'];
            $have_read_group = $news['have_read_group'];
            $page_sort       = $news['page_sort'];

            //判斷本文及所屬分類是否允許該用戶之所屬群組觀看
            $news_read_power = $this->chk_news_power($enable_group);
            if (!$news_read_power and $uid != $this->uid and !$tadnews_adm) {
                continue;
            }

            if ($this->use_star_rating) {
                $StarRating->add_rating(XOOPS_URL . '/modules/tadnews/index.php', 'nsn', $nsn);
            }

            $tab_mode = (false !== mb_strpos($news_content, 'Easy-Responsive-Tabs')) ? true : false;

            //新聞資訊列
            $fun = $this->admin_tool($uid, $nsn, $counter, $ncsn, $have_read_group, $enable_post_group);

            $end_day    = ('0000-00-00 00:00:00' === $end_day) ? '' : '~ ' . $end_day;
            $enable_txt = (1 == $enable) ? '' : "<span class='badge'>" . _TADNEWS_NEWS_UNABLE . '</span>';

            //製作新聞標題內容，及密碼判斷
            $have_pass = (isset($_SESSION['have_pass']) && is_array($_SESSION['have_pass'])) ? $_SESSION['have_pass'] : [];

            if ('app' === $mode) {
                $tadnews_files = $this->get_news_files($nsn, 'app');
            } else {
                $file_mode     = 'one' === $this->show_mode ? '' : 'small';
                $tadnews_files = $this->get_news_files($nsn, $file_mode);
            }

            if (isset($only_title_cate[$ncsn]) and !empty($only_title_cate[$ncsn])) {
                $news_content  = sprintf(_TADNEWS_NEED_LOGIN, $only_title_cate_group[$ncsn]);
                $tadnews_files = '';
            }

            if (!empty($this->summary_num) and is_numeric($this->summary_num)) {
                $news_content = strip_tags($news_content);
                $news_content = str_replace('--summary--', '', $news_content);
                $news_content = trim($news_content);

                $style = (empty($this->summary_css)) ? '' : "style='{$this->summary_css}'";
                $more  = mb_strlen($news_content) <= $this->summary_num ? '' : "... <a href='" . XOOPS_URL . "/modules/tadnews/index.php?ncsn={$ncsn}&nsn={$nsn}' style='font-size: 0.9rem;'><i class=\"fa fa-file-text\"></i> " . _TADNEWS_MORE . '</a>';

                $news_content = "<div $style>" . mb_substr($news_content, 0, $this->summary_num, _CHARSET) . $more . '</div>';
            } elseif ('page_break' === $this->summary_num) {
                if (preg_match('/--summary--/', $news_content)) {
                    $news_content = str_replace('<p>--summary--</p>', '--summary--', $news_content);
                    $content_arr  = explode('--summary--', $news_content);
                } else {
                    $content_arr = explode('<div style="page-break-after: always;"><span style="display: none;">&nbsp;</span></div>', $news_content);
                }
                $more         = (empty($content_arr[1])) ? '' : "<p><a href='" . XOOPS_URL . "/modules/tadnews/index.php?ncsn={$ncsn}&nsn={$nsn}' style='font-size: 0.9rem;'>" . _TADNEWS_MORE . '...</a></p>';
                $news_content = $content_arr[0] . $more;
            } elseif ('full' === $this->summary_num) {
                $news_content = str_replace('<p>--summary--</p>', '', $news_content);
                $news_content = str_replace('--summary--', '', $news_content);
            } elseif (empty($this->summary_num)) {
                $news_content = '';
            } else {
                if (preg_match('/' . _SEPARTE2 . '/', $news_content)) {
                    $news_content = str_replace('<p>' . _SEPARTE2 . '</p>', _SEPARTE2, $news_content);
                    $content      = explode(_SEPARTE2, $news_content);
                } else {
                    $content = explode(_SEPARTE, $news_content);
                }

                $more         = (empty($content[1])) ? '' : "<p><a href='" . XOOPS_URL . "/modules/tadnews/index.php?ncsn={$ncsn}&nsn={$nsn}' style='font-size: 0.9rem;'>" . _TADNEWS_MORE . '...</a></p>';
                $news_content = $content[0] . $more;
            }

            //if(!empty($passwd) and !empty($this->summary_num)){
            if (!empty($passwd)) {
                $tadnews_passw = (isset($_POST['tadnews_passwd'])) ? $_POST['tadnews_passwd'] : '';
                $XOOPS_TOKEN   = Utility::token_form('return');
                if ($tadnews_passw != $passwd and !in_array($nsn, $have_pass)) {
                    if ('one' === $this->show_mode) {
                        $news_content = "
                        <div class='jumbotron bg-light p-5 rounded-lg m-3'>
                        <p>" . _TADNEWS_NEWS_NEED_PASSWD . "</p>
                        <form action='" . XOOPS_URL . "/modules/tadnews/index.php' method='post'>
                            <fieldset>
                            <input type='hidden' name='nsn' value='{$nsn}'>
                            <input type='password' name='tadnews_passwd'>
                            $XOOPS_TOKEN
                            <button type='submit' class='btn btn-primary'>" . _TADNEWS_SUBMIT . '</button>
                            </fieldset>
                        </form>
                        </div>';
                    } else {
                        $news_content = '
                        <div>
                            <div>' . _TADNEWS_NEWS_NEED_PASSWD . "</div>
                            <form action='" . XOOPS_URL . "/modules/tadnews/index.php' method='post' style='display:inline'>
                                <fieldset>
                                <input type='hidden' name='nsn' value='{$nsn}'>
                                <input type='password' name='tadnews_passwd'>
                                $XOOPS_TOKEN
                                <button type='submit' class='btn btn-primary'>" . _TADNEWS_SUBMIT . '</button>
                                </fieldset>
                            </form>
                        </div>';
                    }
                    $tadnews_files = '';
                } else {
                    $_SESSION['have_pass'][] = $nsn;
                }
            }

            $have_read_chk = $this->have_read_chk($have_read_group, $nsn, $mode);

            $uid_name = \XoopsUser::getUnameFromId($uid, 1);
            $uid_name = (empty($uid_name)) ? \XoopsUser::getUnameFromId($uid, 0) : $uid_name;

            $news_title = (empty($news_title)) ? _TADNEWS_NO_TITLE : $news_title;
            $cate_name  = (empty($cates[$ncsn])) ? _TADNEWS_NO_CATE : $cates[$ncsn];

            $post_date = mb_substr($start_day, 0, 10);
            $today_pic = $this->get_news_pic($always_top, $post_date);
            if ('summary' === $this->show_mode or 'one' === $this->show_mode) {
                $need_sign = (!empty($have_read_group)) ? XOOPS_URL . '/modules/tadnews/images/sign_bg.png' : '';
            } else {
                $need_sign = (!empty($have_read_group)) ? XOOPS_URL . '/modules/tadnews/images/sign_s.png' : '';
            }
            $g_txt = Utility::txt_to_group_name($enable_group, _TADNEWS_ALL_OK);

            $show_admin_tool = ($this->admin_tool) ? 1 : 0;

            $link_page = ('1' == $not_news_arr[$ncsn]) ? 'page.php' : 'index.php';

            $chkbox = ($this->news_check_mode) ? "<input type='checkbox' name='nsn_arr[]' value='$nsn'> " : '';

            if (!empty($this->title_length)) {
                $news_title = mb_substr($news_title, 0, $this->title_length, _CHARSET);
                $news_title .= '...';
            }

            // if ($_GET['test'] == 1) {
            //     Utility::dd($this->cover_use);
            // }
            if ($this->cover_use) {
                $pic = $this->get_news_cover($ncsn, 'news_pic', $nsn, 'big', $this->cover_css, null, 'demo_cover_pic');
            } else {
                $pic = '';
            }

            $image_big   = $this->get_news_cover($ncsn, 'news_pic', $nsn, 'big', null, true);
            $image_thumb = $this->get_news_cover($ncsn, 'news_pic', $nsn, 'thumb', null, true);

            if ($this->use_star_rating) {
                $rating_js = $StarRating->render();
            }

            $prefix_tag = isset($prefix_tags[$prefix_tag]) ? $prefix_tags[$prefix_tag] : '';

            if ('app' === $mode) {
                $prefix_tag = strip_tags($prefix_tag);
            }

            $back_news = $back_news_link = $back_news_title = $next_news_link = $next_news_title = $next_news = $push = '';

            if (!empty($this->view_nsn) and is_numeric($this->view_nsn)) {
                $nsnsort = $this->news_sort($nsn);

                if (isset($nsnsort['back']) and !empty($nsnsort['back']['nsn'])) {
                    $title           = mb_substr($nsnsort['back']['title'], 0, 20, _CHARSET) . '...';
                    $date            = mb_substr($nsnsort['back']['date'], 5);
                    $back_news_link  = XOOPS_URL . "/modules/tadnews/{$link_page}?ncsn={$nsnsort['back']['ncsn']}&nsn={$nsnsort['back']['nsn']}";
                    $back_news_title = ('page' === $this->kind) ? $title : "{$date} {$title}";
                }

                if (isset($nsnsort['next']) and !empty($nsnsort['next']['nsn'])) {

                    //$title=xoops_substr($nsnsort['next']['title'], 0, 30);
                    $title = mb_substr($nsnsort['next']['title'], 0, 20, _CHARSET) . '...';
                    $date  = mb_substr($nsnsort['next']['date'], 5);

                    $next_news_link  = XOOPS_URL . "/modules/tadnews/{$link_page}?ncsn={$nsnsort['next']['ncsn']}&nsn={$nsnsort['next']['nsn']}";
                    $next_news_title = ('page' === $this->kind) ? $title : "{$date} {$title}";
                }

                $push = Utility::push_url($this->tadnewsConfig['use_social_tools']);
            }

            if ('app' !== $mode) {
                $all_news[$i]['fun']             = $fun;
                $all_news[$i]['push']            = $push;
                $all_news[$i]['show_admin_tool'] = $show_admin_tool;
                $all_news[$i]['chkbox']          = $chkbox;
                $all_news[$i]['today_pic']       = $today_pic;
                $all_news[$i]['link_page']       = $link_page;
                $all_news[$i]['passwd']          = htmlspecialchars((string) $passwd, ENT_QUOTES, _CHARSET);
                $all_news[$i]['enable_txt']      = $enable_txt;
                $all_news[$i]['pic']             = $pic;

                if ($this->use_star_rating) {
                    $all_news[$i]['star'] = "<div id='rating_nsn_{$nsn}'></div>";
                } else {
                    $all_news[$i]['star'] = '';
                }
            } else {
                $all_news[$i]['passwd'] = !empty($passwd) ? true : false;
            }
            $all_news[$i]['nsn']             = $nsn;
            $all_news[$i]['ncsn']            = $ncsn;
            $all_news[$i]['cate_name']       = 'app' === $mode ? $cate_name : $myts->htmlSpecialChars($cate_name);
            $all_news[$i]['post_date']       = $post_date;
            $all_news[$i]['prefix_tag']      = $prefix_tag;
            $all_news[$i]['need_sign']       = $need_sign;
            $all_news[$i]['news_title']      = $myts->htmlSpecialChars($news_title);
            $all_news[$i]['uid']             = $uid;
            $all_news[$i]['uid_name']        = $uid_name;
            $all_news[$i]['counter']         = $counter;
            $all_news[$i]['content']         = $myts->displayTarea($news_content, 1, 1, 1, 1, 0);
            $all_news[$i]['g_txt']           = $g_txt;
            $all_news[$i]['files']           = $tadnews_files;
            $all_news[$i]['enable']          = $enable;
            $all_news[$i]['have_read_chk']   = $have_read_chk;
            $all_news[$i]['back_news_link']  = $back_news_link;
            $all_news[$i]['back_news_title'] = $back_news_title;
            $all_news[$i]['next_news_link']  = $next_news_link;
            $all_news[$i]['next_news_title'] = $next_news_title;
            $all_news[$i]['image_big']       = $image_big;
            $all_news[$i]['image_thumb']     = $image_thumb;
            $all_news[$i]['not_news']        = $not_news_arr[$ncsn];
            $all_news[$i]['url']             = XOOPS_URL . "/modules/tadnews/{$link_page}?ncsn=$ncsn&nsn=$nsn";
            $all_news[$i]['page_sort']       = $page_sort;

            $i++;
        }

        // if ($_GET['test'] == 1) {
        //     Utility::dd($all_news);
        // }
        $ui = 1 == $this->sort_tool ? true : false;
        Utility::get_jquery($ui);

        if ('return' === $mode) {
            $main['page']                  = $all_news;
            $main['show_admin_tool_title'] = $this->admin_tool;
            $main['show_sort_tool']        = $this->sort_tool;
            $main['action']                = $_SERVER['PHP_SELF'];
            $main['batch_tool']            = $this->batch_tool;
            $main['del_js']                = $this->del_js();
            $main['cate_select']           = $cate_select;
            $main['author_select']         = $author_select;
            $main['bar']                   = $bar;
            $main['total']                 = $total;
            $main['show_sql']              = $show_sql;

            if ($this->use_star_rating) {
                $main['rating_js'] = $rating_js;
            }
            if (is_numeric($this->view_ncsn)) {
                $main['show_cate_title'] = $show_cate_title;
            }

            return $main;
        } elseif ('app' === $mode) {
            return $all_news;
        }

        $xoopsTpl->assign('page', $all_news);
        $xoopsTpl->assign('show_admin_tool_title', $this->admin_tool);
        $xoopsTpl->assign('show_sort_tool', $this->sort_tool);
        $xoopsTpl->assign('action', $_SERVER['PHP_SELF']);
        $xoopsTpl->assign('batch_tool', $this->batch_tool);
        $xoopsTpl->assign('del_js', $this->del_js());
        $xoopsTpl->assign('cate_select', $cate_select);
        $xoopsTpl->assign('author_select', $author_select);
        $xoopsTpl->assign('bar', $bar);
        $xoopsTpl->assign('total', $total);
        if ($this->use_star_rating) {
            $xoopsTpl->assign('rating_js', $rating_js);
        }
        if (is_numeric($this->view_ncsn)) {
            $xoopsTpl->assign('show_cate_title', $show_cate_title);
            $xoopsTpl->assign('nc_title', $show_cate_title);
        }

        if (isset($all_news[0]['news_title'])) {
            if (is_object($xoTheme)) {
                $xoTheme->addMeta('meta', 'keywords', $all_news[0]['news_title']);
                $xoTheme->addMeta('meta', 'description', mb_substr(strip_tags(str_replace(["\r", "\n"], '', $all_news[0]['content'])), 0, 300, _CHARSET));
            } else {
                $xoopsTpl->assign('xoops_meta_keywords', 'keywords', $all_news[0]['news_title']);
                $xoopsTpl->assign('xoops_meta_description', mb_substr(strip_tags(str_replace(["\r", "\n"], '', $all_news[0]['content'])), 0, 300, _CHARSET));
            }

            $xoopsTpl->assign('fb_title', $all_news[0]['news_title']);
            //佈景會把這段文字直接放進 meta 標籤，引號要先跳脫；內文裡原有的 HTML 實體不重複跳脫
            $xoopsTpl->assign('fb_description', htmlspecialchars(mb_substr(strip_tags(str_replace(["\r", "\n"], '', $all_news[0]['content'])), 0, 300, _CHARSET), ENT_QUOTES, _CHARSET, false));
            $xoopsTpl->assign('fb_image', $all_news[0]['image_big']);
            $xoopsTpl->assign('xoops_pagetitle', $all_news[0]['news_title']);
        }
    }

    //取得分類新聞
    public function get_cate_news($mode = 'assign')
    {
        global $xoopsDB, $xoopsTpl;

        //製作新聞標題內容，及密碼判斷
        $have_pass = (isset($_SESSION['have_pass']) && is_array($_SESSION['have_pass'])) ? $_SESSION['have_pass'] : [];
        $pic_w     = $this->tadnewsConfig['cate_pic_width'] + 10;

        $prefix_tags = $this->prefix_tags();

        //分析目前觀看得是新聞還是自訂頁面
        if ('news' === $this->kind) {
            $kind_chk = "AND `not_news`!='1'";
        } elseif ('page' === $this->kind) {
            $kind_chk = "AND `not_news`='1'";
        } else {
            $kind_chk = '';
        }

        if (is_array($this->view_ncsn)) {
            $show_ncsn = implode(',', (Array) $this->view_ncsn);
            $and_cate  = empty($show_ncsn) ? '' : "AND `ncsn` in({$show_ncsn})";
        } elseif (!empty($this->view_ncsn)) {
            $and_cate = "AND `ncsn`={$this->view_ncsn}";
        } else {
            $and_cate = '';
        }

        $sql    = 'SELECT `ncsn`,`nc_title`,`enable_group`,`enable_post_group`,`cate_pic`,`setup` FROM `' . $xoopsDB->prefix('tad_news_cate') . '` WHERE 1 ' . $and_cate . ' ' . $kind_chk . ' ORDER BY `sort`';
        $result = $xoopsDB->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

        //自訂頁面清單可拖曳排序，不在發布期間的頁面只列給可以排序的人：管理員，或該分類有發布權限者
        $post_ncsn = ('page' === $this->kind) ? Tools::chk_user_cate_power('post') : [];

        $i               = 0;
        $only_title      = false;
        $only_title_cate = [];
        while (list($ncsn, $nc_title, $enable_group, $enable_post_group, $cate_pic, $setup) = $xoopsDB->fetchRow($result)) {
            //只有可讀的分類才納入
            $cate_read_power = $this->chk_cate_power($enable_group);

            if (!$cate_read_power) {
                //是否僅秀出標題
                $only_title                   = false !== mb_strpos($setup, 'only_title=1') ? true : false;
                $only_title_cate[$ncsn]       = $only_title;
                $only_title_cate_group[$ncsn] = Utility::txt_to_group_name($enable_group, '', ' , ');
                if (!$only_title) {
                    // die($nc_title);
                    continue;
                }
            }

            $pic = (empty($cate_pic)) ? XOOPS_URL . '/modules/tadnews/images/no_cover.png' : XOOPS_URL . "/uploads/tadnews/cate/{$cate_pic}";

            $and_enable = (1 == $this->show_enable) ? "and enable='1'" : '';
            $and_power  = $this->news_power_sql($ncsn);
            $and_day    = in_array((int) $ncsn, $post_ncsn, true) ? '' : "and start_day < '{$this->today}' and (end_day >= '{$this->today}' or end_day='0000-00-00 00:00:00')";

            $cols2   = (is_numeric($this->summary_num) and !empty($this->summary_num)) ? '*' : '`nsn`, `ncsn`, `news_title`, `start_day`, `end_day`, `enable`, `uid`, `passwd`, `enable_group`, `counter`, `prefix_tag`, `always_top`, `always_top_date`, `have_read_group`, `page_sort`';
            $sql2    = ('page' === $this->kind) ? "select {$cols2} from " . $xoopsDB->prefix('tad_news') . " where ncsn='{$ncsn}' $and_enable $and_power $and_day order by page_sort" : "select {$cols2} from " . $xoopsDB->prefix('tad_news') . " where ncsn='{$ncsn}' $and_enable $and_power and start_day < '" . $this->today . "' and (end_day > '" . $this->today . "' or end_day='0000-00-00 00:00:00') order by always_top desc , start_day desc limit 0," . $this->show_num;
            $result2 = $xoopsDB->query($sql2) or Utility::web_error($sql2, __FILE__, __LINE__);

            $j       = 0;
            $subnews = [];

            $myts = \MyTextSanitizer::getInstance();
            while (false !== ($news = $xoopsDB->fetchArray($result2))) {
                $nsn             = $news['nsn'];
                $ncsn            = $news['ncsn'];
                $news_title      = $news['news_title'];
                $news_content    = $news['news_content'] ?? '';
                $start_day       = $news['start_day'];
                $end_day         = $news['end_day'];
                $enable          = $news['enable'];
                $uid             = $news['uid'];
                $passwd          = $news['passwd'];
                $enable_group    = $news['enable_group'];
                $counter         = $news['counter'];
                $prefix_tag      = $news['prefix_tag'];
                $always_top      = $news['always_top'];
                $always_top_date = $news['always_top_date'];
                $have_read_group = $news['have_read_group'];
                $page_sort       = $news['page_sort'];

                if (!empty($passwd)) {
                    $XOOPS_TOKEN = Utility::token_form('return');

                    $tadnews_passw = (isset($_POST['tadnews_passwd'])) ? $_POST['tadnews_passwd'] : '';
                    if ($tadnews_passw != $passwd and !in_array($nsn, $have_pass)) {
                        if ('one' === $this->show_mode) {
                            $news_content = "
                        <div class='jumbotron bg-light p-5 rounded-lg m-3'>
                        <p>" . _TADNEWS_NEWS_NEED_PASSWD . "</p>
                        <form action='" . XOOPS_URL . "/modules/tadnews/index.php' method='post'>
                                <fieldset>
                                <input type='hidden' name='nsn' value='{$nsn}'>
                                <input type='password' name='tadnews_passwd'>
                                $XOOPS_TOKEN
                                <button type='submit' class='btn btn-primary'>" . _TADNEWS_SUBMIT . '</button>
                                </fieldset>
                        </form>
                        </div>';
                        } else {
                            $news_content = '
                        <div>
                        <div>' . _TADNEWS_NEWS_NEED_PASSWD . "</div>
                        <form action='" . XOOPS_URL . "/modules/tadnews/index.php' method='post' style='display:inline'>
                            <fieldset>
                            <input type='hidden' name='nsn' value='{$nsn}'>
                            <input type='password' name='tadnews_passwd'>
                            $XOOPS_TOKEN
                            <button type='submit' class='btn btn-primary'>" . _TADNEWS_SUBMIT . '</button>
                            </fieldset>
                        </form>
                        </div>';
                        }
                        $tadnews_files = '';
                    } else {
                        $_SESSION['have_pass'][] = $nsn;
                    }
                } elseif (isset($only_title_cate[$ncsn]) and !empty($only_title_cate[$ncsn])) {
                    // die('enable_group:' . $enable_group);
                    $news_content = sprintf(_TADNEWS_NEED_LOGIN, $only_title_cate_group[$ncsn]);
                }

                if (is_numeric($this->summary_num) and !empty($this->summary_num) and empty($passwd)) {
                    $news_content = strip_tags($news_content);
                    $style        = (empty($this->summary_css)) ? '' : "style='{$this->summary_css}'";

                    $content = "<div $style>" . mb_substr($news_content, 0, $this->summary_num, _CHARSET) . '...</div>';
                } else {
                    $content = '';
                }
                if ('summary' === $this->show_mode or 'one' === $this->show_mode) {
                    $need_sign = (!empty($have_read_group)) ? XOOPS_URL . '/modules/tadnews/images/sign_bg.png' : '';
                } else {
                    $need_sign = (!empty($have_read_group)) ? XOOPS_URL . '/modules/tadnews/images/sign_s.png' : '';
                }

                $uid_name = \XoopsUser::getUnameFromId($uid, 1);
                $uid_name = (empty($uid_name)) ? \XoopsUser::getUnameFromId($uid, 0) : $uid_name;

                $news_title = (empty($news_title)) ? _TADNEWS_NO_TITLE : $news_title;

                $subnews[$j]['content']        = $myts->displayTarea($content, 1, 1, 1, 1, 0);
                $subnews[$j]['post_date']      = mb_substr($start_day, 0, 10);
                $subnews[$j]['always_top_pic'] = $this->get_news_pic($always_top, mb_substr($start_day, 0, 10));
                $subnews[$j]['prefix_tag']     = isset($prefix_tags[$prefix_tag]) ? $prefix_tags[$prefix_tag] : '';
                $subnews[$j]['nsn']            = $nsn;
                $subnews[$j]['news_title']     = $myts->htmlSpecialChars($news_title);
                $subnews[$j]['counter']        = $counter;
                $subnews[$j]['need_sign']      = $need_sign;
                $subnews[$j]['files']          = $this->get_news_files($nsn, 'small');
                $subnews[$j]['uid_name']       = $uid_name;
                $subnews[$j]['page_sort']      = $page_sort;
                $j++;
            }
            $all_news[$i]['pic_w']    = $pic_w;
            $all_news[$i]['show_pic'] = $this->cover_use;
            $all_news[$i]['pic']      = $pic;
            $all_news[$i]['nc_title'] = $myts->htmlSpecialChars($nc_title);
            $all_news[$i]['ncsn']     = $ncsn;
            $all_news[$i]['news']     = $subnews;
            $all_news[$i]['rowspan']  = $j + 1;

            // if ($include_sub_cate) {
            //     $this->get_cate_news('return', $include_sub_cate);
            // }

            $i++;
        }

        if ('return' === $mode) {
            $main['all_news'] = $all_news;

            return $main;
        }
        $xoopsTpl->assign('all_news', $all_news);
    }

    //判斷本文之所屬分類是否允許該用戶之所屬群組觀看或發佈
    private function chk_cate_power($enable_group = '')
    {
        global $xoopsDB, $xoopsUser;

        if (!empty($enable_group)) {
            $ok                = false;
            $cate_enable_group = explode(',', $enable_group);
            if (in_array('', $cate_enable_group)) {
                return true;
            }
            // Utility::dd($this->groups);
            foreach ($this->groups as $gid) {
                $gid = (int) $gid;

                if (in_array($gid, $cate_enable_group) or 1 == $gid) {
                    return true;
                }
            }
        } else {
            return true;
        }

        return false;
    }

    //判斷本文是否允許該用戶之所屬群組觀看或發佈
    private function chk_news_power($enable_group = '')
    {
        global $xoopsDB, $xoopsUser;

        if (empty($enable_group)) {
            return true;
        }

        $news_enable_group = array_map('intval', explode(',', $enable_group));
        foreach ($this->groups as $gid) {
            $gid = (int) $gid;
            if (in_array($gid, $news_enable_group)) {
                return true;
            }
        }

        return false;
    }

    //文章限定群組的查詢條件，規則同 chk_news_power()，作者與可管理該分類文章的人不受限（不指定分類時 $ncsn 傳 0）
    //寫在查詢裡而不是取出後再略過，顯示篇數才不會被看不到的文章佔掉
    private function news_power_sql($ncsn, $alias = '')
    {
        if ($this->can_manage_news(['uid' => 0, 'ncsn' => $ncsn])) {
            return '';
        }

        $where = ["{$alias}enable_group in('', '0')"];
        foreach ($this->groups as $gid) {
            $where[] = 'find_in_set(' . (int) $gid . ", {$alias}enable_group)";
        }
        if (!empty($this->uid)) {
            $where[] = "{$alias}uid=" . (int) $this->uid;
        }

        return 'and (' . implode(' or ', $where) . ')';
    }

    //目前使用者可閱讀的分類（read，0 為不分類），以及沒有閱讀權限、但開放看標題的分類（title）
    private function get_power_ncsn()
    {
        global $xoopsDB;

        $ncsn   = ['read' => [0], 'title' => []];
        $sql    = 'SELECT `ncsn`, `enable_group`, `setup` FROM `' . $xoopsDB->prefix('tad_news_cate') . '`';
        $result = Utility::query($sql) or Utility::web_error($sql, __FILE__, __LINE__);
        while (false !== ($cate = $xoopsDB->fetchArray($result))) {
            if ($this->chk_cate_power($cate['enable_group'])) {
                $ncsn['read'][] = (int) $cate['ncsn'];
            } elseif (false !== mb_strpos((string) $cate['setup'], 'only_title=1')) {
                $ncsn['title'][] = (int) $cate['ncsn'];
            }
        }

        return $ncsn;
    }

    //站內搜尋、區塊搜尋框與自訂頁面選單的查詢條件：read 為目前使用者打得開的文章（規則同 get_news()），
    //content 為可以比對內文的文章，ncsn 為可以列出的分類
    //有密碼、或分類只開放標題的文章只能比對標題，否則可以用關鍵字試探內文
    public function get_search_power_sql()
    {
        $ncsn      = $this->get_power_ncsn();
        $list_ncsn = array_merge($ncsn['read'], $ncsn['title']);
        $all_ncsn  = implode(',', $list_ncsn);
        $read_ncsn = implode(',', $ncsn['read']);

        return [
            'read'    => "enable='1' and start_day < '{$this->today}' and (end_day >= '{$this->today}' or end_day='0000-00-00 00:00:00') and ncsn in({$all_ncsn}) " . $this->news_power_sql(0),
            'content' => "passwd in('', '0') and ncsn in({$read_ncsn})",
            'ncsn'    => $list_ncsn,
        ];
    }

    //新聞編輯工具
    private function admin_tool($uid, $nsn, $counter = '', $ncsn = '', $have_read_group = '', $enable_post_group = '')
    {
        global $xoopsUser, $tadnews_adm;
        //判斷是否對該模組有管理權限
        if (!isset($tadnews_adm)) {
            $tadnews_adm = Tools::is_tadnews_admin();
        }

        if (empty($enable_post_group)) {
            $enable_post_group = 1;
        }

        $this->TadDataCenter->set_col('nsn', $nsn);
        $tab_arr      = $this->TadDataCenter->getData();
        $tab_sort_btn = !empty($tab_arr) ? "<a href='" . XOOPS_URL . "/modules/tadnews/page.php?op=tabs_sort&ncsn=$ncsn&nsn=$nsn' class='btn btn-info btn-sm btn-xs' style='font-weight:normal;' data-toggle='tooltip' data-placement='bottom' data-bs-toggle='tooltip' data-bs-placement='bottom' title='" . _TADNEWS_TABS_SORT . "'>
        <i class='fa fa-sort'></i>
        </a>" : '';

        $edit_cate = '';
        if (!empty($ncsn)) {
            $edit_cate = ('page' === $this->kind) ? "<a href='" . XOOPS_URL . "/modules/tadnews/admin/page.php?op=modify_page_cate&ncsn=$ncsn' class='btn btn-success btn-sm btn-xs' style='font-weight:normal;' data-toggle='tooltip' data-placement='bottom' data-bs-toggle='tooltip' data-bs-placement='bottom' title='" . _TADNEWS_EDIT_CATE . "'><i class='fa fa-folder-open'></i></a>{$tab_sort_btn}" : "<a href='" . XOOPS_URL . "/modules/tadnews/admin/main.php?op=modify_news_cate&ncsn=$ncsn' class='btn btn-success btn-sm btn-xs' style='font-weight:normal;' data-toggle='tooltip' data-placement='bottom' data-bs-toggle='tooltip' data-bs-placement='bottom' title='" . _TADNEWS_EDIT_CATE . "'>
            <i class='fa fa-folder-open'></i>
            </a>";
        }

        $signbtn = '';
        if (!empty($have_read_group)) {
            $signbtn = "<a href='" . XOOPS_URL . "/modules/tadnews/index.php?op=list_sign&ncsn={$ncsn}&nsn=$nsn' class='btn btn-info btn-sm btn-xs' style='font-weight:normal;' data-toggle='tooltip' data-placement='bottom' data-bs-toggle='tooltip' data-bs-placement='bottom' title='" . _TADNEWS_DIGN_LIST . "'>
            <i class='fa fa-list'></i>
            </a>";
        }

        $news_post_power = $this->chk_news_power($enable_post_group);

        $admin_fun = '';
        if ($this->uid and ($news_post_power or $uid == $this->uid or $tadnews_adm)) {

            $bbcode = (isset($this->tadnewsConfig['show_bbcode']) and '1' == $this->tadnewsConfig['show_bbcode']) ? "<a href='" . XOOPS_URL . "/modules/tadnews/index.php?ncsn={$ncsn}&nsn={$nsn}&bb=1' class='btn btn-success btn-sm btn-xs' style='font-weight:normal;' data-toggle='tooltip' data-placement='bottom' data-bs-toggle='tooltip' data-bs-placement='bottom' title='BBCode'>
            BB
            </a>" : '';

            $admin_fun = "
            <div class='btn-group'>
                $signbtn
                <a href='" . XOOPS_URL . "/modules/tadnews/post.php' class='btn btn-primary btn-sm btn-xs' style='font-weight:normal;'>
                <span data-toggle='tooltip' data-placement='bottom' data-bs-toggle='tooltip' data-bs-placement='bottom' title='" . _TADNEWS_ADD . "'><i class='fa fa-plus-circle'></i></span>
                </a>
                <a href=\"javascript:delete_tad_news_func($nsn);\" class='btn btn-danger btn-sm btn-xs' style='font-weight:normal;'>
                <span data-toggle='tooltip' data-placement='bottom' data-bs-toggle='tooltip' data-bs-placement='bottom' title='" . _TAD_DEL . "'><i class='fa fa-times'></i></span>
                </a>
                $edit_cate
                <a href='" . XOOPS_URL . "/modules/tadnews/post.php?op=tad_news_form&ncsn={$ncsn}&nsn=$nsn' class='btn btn-warning btn-sm btn-xs' style='font-weight:normal;'>
                <span data-toggle='tooltip' data-placement='bottom' data-bs-toggle='tooltip' data-bs-placement='bottom' title='" . _TAD_EDIT . "'><i class='fa fa-pencil'></i></span>
                </a>
                $bbcode
            </div>";
        }

        return $admin_fun;
    }

    //刪除的js
    private function del_js()
    {

        $SweetAlert2         = new SweetAlert2();
        $XOOPS_TOKEN_REQUEST = $GLOBALS['xoopsSecurity']->createToken();
        $SweetAlert2->setVar('method', 'post');
        $SweetAlert2->render('delete_tad_news_func', "{$_SERVER['PHP_SELF']}?op=delete_tad_news&XOOPS_TOKEN_REQUEST={$XOOPS_TOKEN_REQUEST}&nsn=", 'nsn');
    }

    //列出所有作者的下拉選單
    private function news_author_select()
    {
        global $xoopsDB;
        $sql    = 'SELECT `uid` FROM `' . $xoopsDB->prefix('tad_news') . '` GROUP BY `uid`';
        $result = $xoopsDB->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

        $opt = _TADNEWS_SHOW_AUTHOR_NEWS . "
        <select onChange=\"window.location.href='{$_SERVER['PHP_SELF']}?show_uid='+this.value\">
        <option value=''></option>";
        while (list($uid) = $xoopsDB->fetchRow($result)) {
            $uid_name = \XoopsUser::getUnameFromId($uid, 1);
            $uid_name = (empty($uid_name)) ? \XoopsUser::getUnameFromId($uid, 0) : $uid_name;
            $selected = ($this->view_uid == $uid) ? 'selected' : '';
            $opt .= "<option value='$uid' $selected>$uid_name</option>";
        }
        $opt .= '</select>';

        return $opt;
    }

    //列出分類篩選工具
    private function news_cate_select($not_news = '')
    {
        $cate_select = $this->get_tad_news_cate_option(0, 0, $this->view_ncsn, true, 0, '1', $not_news);
        $form        = _TADNEWS_SHOW_CATE_NEWS . "
        <select onChange=\"window.location.href='{$_SERVER['PHP_SELF']}?ncsn='+this.value\">
          $cate_select
        </select>";

        return $form;
    }

    //取得分類下拉選單
    public function get_tad_news_cate_option($of_ncsn = 0, $level = 0, $v = '', $blank = true, $this_ncsn = '', $no_self = '0', $not_news = null)
    {
        global $xoopsDB, $xoopsUser, $tadnews_adm;
        //判斷是否對該模組有管理權限
        if (!isset($tadnews_adm)) {
            $tadnews_adm = Tools::is_tadnews_admin();
        }

        $ok_cat = Tools::chk_user_cate_power();
        $myts   = \MyTextSanitizer::getInstance();

        $and_not_news = (null === $not_news or '' === $not_news) ? '' : "and not_news='{$not_news}'";

        if ($tadnews_adm) {
            // &nbsp;
            $left = str_repeat('-', $level * 4);
            $level += 1;

            $option = ($of_ncsn or !$tadnews_adm or false === $blank) ? '' : "<option value='0'></option>";

            // '' == $option;
            $sql    = 'SELECT `ncsn`, `nc_title`, `not_news` FROM `' . $xoopsDB->prefix('tad_news_cate') . '` WHERE `of_ncsn`=? ' . $and_not_news . ' ORDER BY `sort`';
            $result = Utility::query($sql, 'i', [$of_ncsn]) or Utility::web_error($sql, __FILE__, __LINE__);

            while (list($ncsn, $nc_title, $not_news) = $xoopsDB->fetchRow($result)) {
                $ncsn = (int) $ncsn;
                if (!in_array($ncsn, $ok_cat)) {
                    continue;
                }

                if ('1' == $no_self and $this_ncsn == $ncsn) {
                    continue;
                }

                $selected = ($v == $ncsn) ? 'selected' : '';
                $color    = ('1' == $not_news) ? 'red' : 'black';
                $option .= "<option value='{$ncsn}' style='color:{$color};' $selected>{$left}{$myts->htmlSpecialChars($nc_title)}</option>";
                $option .= $this->get_tad_news_cate_option($ncsn, $level, $v, true, $this_ncsn, $no_self, $not_news);
            }
        } else {
            $all_ncsn = implode(',', (Array) $ok_cat);
            $sql      = 'SELECT `ncsn`, `nc_title`, `not_news` FROM `' . $xoopsDB->prefix('tad_news_cate') . '` WHERE `ncsn` IN(' . $all_ncsn . ") $and_not_news ORDER BY `sort`";
            $result   = $xoopsDB->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

            while (list($ncsn, $nc_title, $not_news) = $xoopsDB->fetchRow($result)) {
                $ncsn = (int) $ncsn;
                if (!in_array($ncsn, $ok_cat)) {
                    continue;
                }

                if ('1' == $no_self and $this_ncsn == $ncsn) {
                    continue;
                }

                $selected = ($v == $ncsn) ? 'selected' : '';
                $color    = ('1' == $not_news) ? 'red' : 'black';
                $option .= "<option value='{$ncsn}' style='padding-left: {$left}px;color:{$color};' $selected>{$myts->htmlSpecialChars($nc_title)}</option>";
            }
        }

        return $option;
    }

    //批次工具
    private function batch_tool()
    {
        //分析目前觀看得是新聞還是自訂頁面
        //$not_news=($this->kind=="news")?'0':'1';

        $move = "<label class='radio'>
        <input type='radio' name='act' value='move_news'>" . _TADNEWS_MOVE_TO . "
        </label>
        <select name='ncsn'>" . $this->get_tad_news_cate_option(0, 0, '', true, '', '1') . '</select>';
        $del = "<label class='radio'><input type='radio' name='act' value='del_news'>" . _TAD_DEL . '</label>';

        $tool = '
        <div class="row">
          <h3>' . _TADNEWS_BATCH_TOOLS . "</h3>
          <div class='well card card-body m-1 card card-body bg-light m-1'>
            <div class='col-md-3'>{$move}</div>
            <div class='col-md-3'>{$del}</div>
            <div class='col-md-3'>
            <input type='hidden' name='kind' value='{$this->kind}'>
            <input type='hidden' name='op' value='batch'>
            <input type='submit' value='" . _TADNEWS_NP_SUBMIT . "'>
            </div>
          </div>
        </div>";

        return $tool;
    }

    //判斷本文是否該用戶需簽收
    private function have_read_chk($have_read_group = '', $nsn = '', $mode = "")
    {
        global $xoopsDB, $xoopsUser;

        //取得目前使用者的所屬群組
        if (!$xoopsUser) {
            return;
        }

        if (!empty($have_read_group)) {
            $XOOPS_TOKEN = Utility::token_form('return');

            $have_read_group_arr = explode(',', $have_read_group);

            foreach ($this->groups as $gid) {
                if (in_array($gid, $have_read_group_arr)) {
                    $time = $this->chk_sign_status($this->uid, $nsn);
                    if (!empty($time)) {
                        if ('app' === $mode) {
                            $main = sprintf(_TADNEWS_SIGN_OK, $time);
                        } else {
                            $main = "<div class='col-md-10 offset1 well' style='background-color:#FFFF99;text-align:center;'>" . sprintf(_TADNEWS_SIGN_OK, $time) . '</div>';
                        }
                    } else {
                        if ('app' === $mode) {
                            $main = false;
                        } else {
                            $main = "
                        <form action='index.php' method='post' class='form-horizontal'>
                            <input type='hidden' name='nsn' value='$nsn'>
                            $XOOPS_TOKEN
                            <input type='hidden' name='op' value='have_read'>
                            <div style='text-align:center;'>
                            <button type='submit' class='btn btn-primary btn-large'>" . _TADNEWS_I_HAVE_READ . '</button>
                            </div>
                        </form>';
                        }
                    }

                    return $main;
                }
            }
        }

        //不需簽收
    }

    //判斷簽收時間
    private function chk_sign_status($uid = '', $nsn = '')
    {
        global $xoopsDB;
        $sql    = 'SELECT `sign_time` FROM `' . $xoopsDB->prefix('tad_news_sign') . '` WHERE `uid`=? AND `nsn`=?';
        $result = Utility::query($sql, 'ii', [$uid, $nsn]) or Utility::web_error($sql, __FILE__, __LINE__);

        list($sign_time) = $xoopsDB->fetchRow($result);

        return $sign_time;
    }

    //附件工具，下載一律由 index.php 檢查權限；TadTools 版本不足時傳回 null
    private function files(): ?TadFiles
    {
        if (null === $this->files) {
            if (!class_exists(TadFiles::class)) {
                $autoloader = XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
                if (is_file($autoloader)) {
                    require $autoloader;
                }
            }
            if (class_exists(TadFiles::class)) {
                $this->files = TadFiles::module('tadnews', downloadPage: XOOPS_URL . '/modules/tadnews/index.php');
            }
        }

        return $this->files;
    }

    //上傳、刪除與下載時使用的附件工具，TadTools 版本不足時提示升級
    private function require_files(): TadFiles
    {
        if (null === $this->files()) {
            redirect_header(XOOPS_URL . '/', 5, _MD_TADNEWS_NEED_TADTOOLS);
            exit;
        }

        return $this->files();
    }

    //取得附檔（mode：空值為縮圖，另有 small、filename，以及給 App 使用的 app）
    public function get_news_files($nsn = '', $mode = '')
    {
        if ($this->show_files === false) {
            return;
        }

        //看不到文章內容的人，也看不到附檔（單篇、列表、區塊與 App 介面都由此取得附檔）
        $news = $this->get_tad_news($nsn);
        if (!$this->can_view_news($news)) {
            return;
        }

        //區塊會顯示在首頁，TadTools 版本不足時只略過附檔，不中斷頁面
        $item = $this->files()?->item('nsn', $nsn);
        if (null === $item) {
            return;
        }
        $files = 'app' === $mode ? $item->links() : $item->render(mode: $mode ?: 'thumb', description: true);
        if (empty($files)) {
            return;
        }

        if ($this->need_sign_first($news)) {
            $files = ('filename' === $mode) ? _TADNEWS_DOWNLOAD_AFTER_READ : "<div class='well card card-body m-1'>" . _TADNEWS_DOWNLOAD_AFTER_READ . '</div>';
        }

        return $files;
    }

    //下載附檔（各頁面的 op=tufdl 共用），只有看得到附檔的人才能下載
    public function download_file($files_sn)
    {
        $news = $this->get_news_by_file($files_sn);
        if (!$this->can_view_news($news)) {
            //只差密碼的人導回文章頁面，輸入密碼後就能下載；其他人在文章頁面只會看到「文章不存在」，所以導回首頁
            $url = $this->can_read_news($news) ? "index.php?nsn={$news['nsn']}" : 'index.php';
            redirect_header(XOOPS_URL . "/modules/tadnews/{$url}", 3, _TADNEWS_NO_DOWNLOAD_POWER);
        }

        if ($this->need_sign_first($news) && !$this->can_manage_news($news)) {
            redirect_header(XOOPS_URL . "/modules/tadnews/index.php?nsn={$news['nsn']}", 3, _TADNEWS_DOWNLOAD_AFTER_READ);
        }

        $this->require_files()->downloadOrRedirect((int) $files_sn);
    }

    //目前使用者是否可以取得封面圖：剛上傳的暫存封面，或看得到的文章的封面
    public function can_view_cover($files_sn)
    {
        $file = $this->require_files()->find((int) $files_sn);
        if (null === $file) {
            return false;
        }

        return 'tmp_news_pic' === $file->itemName || ('news_pic' === $file->itemName && $this->can_view_news($this->get_news_by_file($files_sn)));
    }

    //封面圖的網址，看不到的人傳回空字串
    public function get_cover_url($files_sn): string
    {
        return $this->can_view_cover($files_sn) ? (string) $this->require_files()->find((int) $files_sn)?->url() : '';
    }

    //儲存上傳的封面圖，傳回檔案編號；還沒有文章編號時先存成暫存封面。不是圖片等錯誤會丟出 TadFilesException，並保留原本的封面
    public function save_cover($nsn, array $file): int
    {
        $files = $this->require_files();
        $old   = [];
        $item  = $files->item('tmp_news_pic', mt_rand(1, 9999), 1);
        if (!empty($nsn)) {
            $old  = array_keys($files->item('news_pic', $nsn)->files());
            $item = $files->item('news_pic', $nsn, 1);
        }
        $cover = $item->store(
            $file,
            maxWidth: (int) $this->tadnewsConfig['pic_width'] ?: 1280,
            thumbWidth: (int) $this->tadnewsConfig['thumb_width'] ?: 120,
            description: (string) $this->tadnewsConfig['cover_pic_css'],
            allow: 'jpg;gif;png;jpeg'
        );
        //新圖存好後才移除舊圖；呼叫端已確認有權限修改這篇文章，舊圖不論由誰上傳都要移除
        $item->delete($old, force: true);

        return $cover->id;
    }

    //以附檔流水號取得所屬文章，不屬於任何文章時傳回空陣列
    private function get_news_by_file($files_sn)
    {
        $file = $this->require_files()->find((int) $files_sn);

        //附檔（nsn）與封面圖（news_pic）的 col_sn 才是文章編號；暫存封面（tmp_news_pic）的 col_sn 是亂數，可能剛好與別的文章相同
        if (null === $file || !in_array($file->itemName, ['nsn', 'news_pic'], true)) {
            return [];
        }

        return $this->get_tad_news($file->itemSn);
    }

    //目前使用者是否看得到文章的完整內容與附檔
    private function can_view_news($news)
    {
        //文章不存在時，get_tad_news() 仍會傳回只有摘要的陣列，所以要看有沒有文章編號
        if (empty($news['nsn'])) {
            return false;
        }

        if ($this->can_read_news($news) && $this->chk_news_passwd($news)) {
            return true;
        }

        //管理員、作者及可管理該分類文章的人，在編輯介面本來就看得到
        return $this->can_manage_news($news);
    }

    //一般讀者是否看得到文章，條件與 get_news() 相同：已啟用、在發布期間內、分類與文章都開放給所屬群組（密碼另由 chk_news_passwd() 檢查）
    private function can_read_news($news)
    {
        if (empty($news['nsn']) || 1 != $news['enable']) {
            return false;
        }

        if ($news['start_day'] >= $this->today || ('0000-00-00 00:00:00' !== $news['end_day'] && $news['end_day'] < $this->today)) {
            return false;
        }

        return $this->chk_cate_read_power($news['ncsn']) && $this->chk_news_power($news['enable_group']);
    }

    //分類是否開放目前使用者閱讀（0 為不分類；分類已不存在時文章也不會顯示，視為不開放）
    public function chk_cate_read_power($ncsn)
    {
        global $xoopsDB;

        $ncsn = (int) $ncsn;
        if (0 === $ncsn) {
            return true;
        }

        if (null === $this->cate_enable_group) {
            $this->cate_enable_group = [];

            $sql    = 'SELECT `ncsn`, `enable_group` FROM `' . $xoopsDB->prefix('tad_news_cate') . '`';
            $result = Utility::query($sql) or Utility::web_error($sql, __FILE__, __LINE__);
            while (false !== ($cate = $xoopsDB->fetchArray($result))) {
                $this->cate_enable_group[(int) $cate['ncsn']] = $cate['enable_group'];
            }
        }

        return isset($this->cate_enable_group[$ncsn]) && $this->chk_cate_power($this->cate_enable_group[$ncsn]);
    }

    //文章沒有設密碼，或目前使用者已輸入正確密碼（含這次送出的；get_news() 要到取得附檔之後才會記入 Session，所以在這裡先記）
    private function chk_news_passwd($news)
    {
        if (empty($news['passwd'])) {
            return true;
        }

        $have_pass = (isset($_SESSION['have_pass']) && is_array($_SESSION['have_pass'])) ? $_SESSION['have_pass'] : [];

        if (in_array($news['nsn'], $have_pass)) {
            return true;
        }

        if (isset($_POST['tadnews_passwd']) && $_POST['tadnews_passwd'] === $news['passwd']) {
            $_SESSION['have_pass'][] = $news['nsn'];

            return true;
        }

        return false;
    }

    //文章是否設定為簽收後才能下載附檔，而目前使用者尚未簽收
    private function need_sign_first($news)
    {
        return '1' == $this->tadnewsConfig['download_after_read'] && !empty($news['have_read_group']) && empty($this->chk_sign_status($this->uid, $news['nsn']));
    }

    //以流水號取得某筆tad_news資料
    public function get_tad_news($nsn = '', $uid_chk = false)
    {
        global $xoopsDB, $xoopsUser, $tadnews_adm;
        if (empty($nsn)) {
            return;
        }
        $nsn = (int) $nsn;

        $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('tad_news') . '` WHERE `nsn` = ' . $nsn;
        $result = $xoopsDB->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);
        $data   = $xoopsDB->fetchArray($result);

        $news_content = strip_tags($data['news_content']);

        //$data['news_description']=xoops_substr($news_content, 0, 300);
        $data['news_description'] = mb_substr($news_content, 0, 300, _CHARSET);

        if ($uid_chk) {
            if (empty($xoopsUser)) {
                redirect_header('index.php', 3, _TADNEWS_NO_ADMIN_POWER . '<br>' . __FILE__ . ':' . __LINE__);
            }
            //判斷是否對該模組有管理權限
            if (!isset($tadnews_adm)) {
                $tadnews_adm = Tools::is_tadnews_admin();
            }

            if (!$tadnews_adm and $this->uid != $data['uid']) {
                redirect_header('index.php', 3, _TADNEWS_NO_ADMIN_POWER . '<br>' . __FILE__ . ':' . __LINE__);
            }
        }

        return $data;
    }

    //前置字串
    public function prefix_tags()
    {
        global $xoopsDB;
        $prefix_tags = [];
        $sql         = 'SELECT `tag_sn`, `font_color`, `color`, `tag` FROM `' . $xoopsDB->prefix('tad_news_tags') . '`';
        $result      = $xoopsDB->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

        while (list($tag_sn, $font_color, $color, $tag) = $xoopsDB->fetchRow($result)) {

            $prefix_tags[$tag_sn] = "<a class='badge' style='background-color: $color; font-weight: normal; color: $font_color; text-shadow:none;' href='" . XOOPS_URL . "/modules/tadnews/index.php?tag_sn=$tag_sn'>$tag</a>";
        }
        return $prefix_tags;
    }

    //前置字串
    public function mk_prefix_tag($tag_sn, $mode = '1')
    {
        global $xoopsDB;

        if (empty($tag_sn)) {
            return;
        }

        $and_enable = ('all' === $mode) ? '' : "and enable='1'";

        $sql    = 'SELECT `font_color`, `color`, `tag` FROM `' . $xoopsDB->prefix('tad_news_tags') . '` WHERE `tag_sn` =? ' . $and_enable;
        $result = Utility::query($sql, 'i', [$tag_sn]);

        list($font_color, $color, $tag) = $xoopsDB->fetchRow($result);

        $prefix_tag = $tag ? "<a class='badge' style='background-color: $color; font-weight: normal; color: $font_color; text-shadow:none;' href='" . XOOPS_URL . "/modules/tadnews/index.php?tag_sn=$tag_sn'>$tag</a>" : '';

        return $prefix_tag;
    }

    //抓出目前新聞的上下文編號
    private function news_sort($now_nsn = '')
    {
        global $xoopsDB;

        $news = $this->get_tad_news($now_nsn);

        $myts    = \MyTextSanitizer::getInstance();
        $nsnsort = [];

        //判斷是否要檢查日期
        if (!empty($this->view_month)) {
            $date_chk = "and a.start_day like '{$this->view_month}%'";
        } elseif ($this->admin_tool) {
            $date_chk = '';
        } elseif ($this->start_day and $this->end_day) {
            $date_chk = "and a.start_day >= '" . $this->start_day . "' and a.start_day <= '" . $this->end_day . " 23:59:59'";
        } elseif ($this->start_day) {
            $date_chk = "and a.start_day >= '" . $this->start_day . "'";
        } elseif ($this->end_day) {
            $date_chk = "and a.start_day <= '" . $this->end_day . " 23:59:59' ";
        } else {
            $date_chk = "and a.start_day < '" . $this->today . "' and (a.end_day > '" . $this->today . "' or a.end_day = '0000-00-00 00:00:00') ";
        }

        //未啟用的文章只有作者本人看得到
        $and_enable = (1 == $this->show_enable) ? "and a.enable='1'" : "and (a.enable='1' or a.uid='" . (int) $this->uid . "')";

        //看不到的文章要在查詢裡就排除，取出後再略過會露出標題，也會漏掉後面看得到的文章
        $and_power = 'and a.ncsn in(' . implode(',', $this->get_power_ncsn()['read']) . ') ' . $this->news_power_sql(0, 'a.');

        if ('page' === $this->kind) {
            $sql_back = 'select a.nsn, a.news_title, a.start_day, a.ncsn from ' . $xoopsDB->prefix('tad_news') . ' as a left join ' . $xoopsDB->prefix('tad_news_cate') . " as b on a.ncsn=b.ncsn where a.page_sort < '{$news['page_sort']}' $and_enable and b.not_news='1' and a.ncsn='{$news['ncsn']}' $and_power $date_chk order by a.page_sort desc limit 0,1";

            $sql_next = 'select a.nsn, a.news_title, a.start_day, a.ncsn from ' . $xoopsDB->prefix('tad_news') . ' as a left join ' . $xoopsDB->prefix('tad_news_cate') . " as b on a.ncsn=b.ncsn where a.page_sort > '{$news['page_sort']}' $and_enable and b.not_news='1' and a.ncsn='{$news['ncsn']}' $and_power $date_chk order by a.page_sort limit 0,1";
        } else {
            $sql_back = 'select a.nsn, a.news_title, a.start_day, a.ncsn from ' . $xoopsDB->prefix('tad_news') . ' as a left join ' . $xoopsDB->prefix('tad_news_cate') . " as b on a.ncsn=b.ncsn where (a.start_day < '{$news['start_day']}' or a.nsn < '{$news['nsn']}') $and_enable and b.not_news='0' $and_power $date_chk order by a.start_day desc, a.nsn desc limit 0,1";

            $sql_next = 'select a.nsn, a.news_title, a.start_day, a.ncsn from ' . $xoopsDB->prefix('tad_news') . ' as a left join ' . $xoopsDB->prefix('tad_news_cate') . " as b on a.ncsn=b.ncsn where (a.start_day > '{$news['start_day']}'  or a.nsn > '{$news['nsn']}') $and_enable and b.not_news='0' $and_power $date_chk order by a.start_day , a.nsn limit 0,1";
        }

        foreach (['back' => $sql_back, 'next' => $sql_next] as $mode => $sql) {
            $result = $xoopsDB->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);
            if (false !== ($row = $xoopsDB->fetchArray($result))) {
                $nsnsort[$mode] = [
                    'ncsn'  => $row['ncsn'],
                    'nsn'   => $row['nsn'],
                    'title' => $myts->htmlSpecialChars($row['news_title']),
                    'date'  => mb_substr((string) $row['start_day'], 0, 10),
                ];
            }
        }

        return $nsnsort;
    }

    //計數器
    public function add_counter($nsn)
    {
        global $xoopsDB;

        $sql = 'UPDATE `' . $xoopsDB->prefix('tad_news') . '` SET `counter` = `counter` + 1 WHERE `nsn` = ?';
        Utility::query($sql, 'i', [$nsn]) or Utility::web_error($sql, __FILE__, __LINE__);

        return $nsn;
    }

    //解析分類的設定檔
    public function get_setup($setup = '')
    {
        if (empty($setup)) {
            return '';
        }
        $set = explode(';', $setup);
        foreach ($set as $s) {
            $ss        = explode('=', $s);
            $key       = $ss[0];
            $val       = $ss[1];
            $all[$key] = $val;
        }

        return $all;
    }

    /*********************發布************************
     * @param string $nsn
     * @param string $def_ncsn
     * @param string $mode
     * @return array
     */

    //tad_news編輯表單
    public function tad_news_form($nsn = '', $def_ncsn = '', $mode = '')
    {
        global $xoopsDB, $xoopsUser, $xoopsTpl, $xoopsModuleConfig, $xoTheme;

        $xoTheme->addScript('modules/tadtools/jqueryCookie/jquery.cookie.js');
        $xoTheme->addScript('modules/tadtools/My97DatePicker/WdatePicker.js');
        $xoTheme->addScript('modules/tadtools/jquery/jquery.upload.min.js');
        $myts = \MyTextSanitizer::getInstance();
        $xoopsTpl->assign('now_uid', $xoopsUser->uid());

        $FormValidator = new FormValidator('#myForm', false);
        $FormValidator->render('topLeft');

        $SweetAlert2         = new SweetAlert2();
        $XOOPS_TOKEN_REQUEST = $GLOBALS['xoopsSecurity']->createToken();
        $SweetAlert2->setVar('method', 'post');
        $SweetAlert2->render('del_page_tab', "post.php?op=del_page_tab&XOOPS_TOKEN_REQUEST={$XOOPS_TOKEN_REQUEST}&nsn=$nsn&sort=", 'sort');

        require_once XOOPS_ROOT_PATH . '/class/xoopsformloader.php';

        $ncsn_arr = Tools::chk_user_cate_power('post');
        if (empty($ncsn_arr)) {
            redirect_header('index.php', 3, _TADNEWS_NO_ADMIN_POWER . '<br>' . __FILE__ . ':' . __LINE__ . implode(';', (Array) $ncsn_arr));
        }

        //抓取預設值
        if (!empty($nsn)) {
            //先檢查是否為頁籤
            $this->TadDataCenter->set_col('nsn', $nsn);
            $tab_arr = $this->TadDataCenter->getData();

            $DBV = $this->get_tad_news($nsn, false);
        } else {
            $DBV = $tab_arr = [];
        }

        //預設值設定

        $nsn          = (!isset($DBV['nsn'])) ? $nsn : $DBV['nsn'];
        $ncsn         = (!isset($DBV['ncsn'])) ? $def_ncsn : $DBV['ncsn'];
        $cate         = $this->get_tad_news_cate($ncsn);
        $news_title   = (!isset($DBV['news_title'])) ? '' : $myts->htmlSpecialChars($DBV['news_title']);
        $news_content = (!isset($DBV['news_content'])) ? '' : $DBV['news_content'];
        $start_day    = (!isset($DBV['start_day']) or '0000-00-00 00:00:00' === $DBV['start_day']) ? date('Y-m-d H:i:s', xoops_getUserTimestamp(time())) : $DBV['start_day'];
        $end_day      = (!isset($DBV['end_day']) or '0000-00-00 00:00:00' === $DBV['end_day']) ? null : $DBV['end_day'];
        $enable       = (!isset($DBV['enable'])) ? '' : $DBV['enable'];
        $uid          = (!isset($DBV['uid'])) ? $this->uid : $DBV['uid'];

        $passwd          = (!isset($DBV['passwd'])) ? '' : htmlspecialchars($DBV['passwd'], ENT_QUOTES, _CHARSET);
        $enable_group    = (!isset($DBV['enable_group'])) ? '' : explode(',', $DBV['enable_group']);
        $have_read_group = (!isset($DBV['have_read_group'])) ? '' : explode(',', $DBV['have_read_group']);

        $prefix_tag      = (!isset($DBV['prefix_tag'])) ? '' : $DBV['prefix_tag'];
        $always_top      = (!isset($DBV['always_top'])) ? '0' : $DBV['always_top'];
        $always_top_date = (!isset($DBV['always_top_date']) or '0000-00-00 00:00:00' === $DBV['always_top_date']) ? date('Y-m-d H:i:s', time() + 7 * 86400) : $DBV['always_top_date'];

        $always_top_checked = ('1' == $always_top) ? 'checked' : '';

        $SelectGroup_name = new \XoopsFormSelectGroup('', 'enable_group', false, $enable_group, 5, true);
        $SelectGroup_name->addOption('', _TADNEWS_ALL_OK, false);
        $SelectGroup_name->setExtra("class='col-md-12 form-control'");
        $enable_group = $SelectGroup_name->render();

        $SelectGroup_name2 = new \XoopsFormSelectGroup('', 'have_read_group', false, $have_read_group, 5, true);
        $SelectGroup_name2->addOption('', _TADNEWS_ALL_NO, false);
        $SelectGroup_name2->setExtra("class='col-md-12 form-control'");
        $have_read_group = $SelectGroup_name2->render();

        //標籤選單
        $prefix_tag_menu = $this->prefix_tag_menu($prefix_tag);

        //類別選單
        $cate_select = $this->get_tad_news_cate_option(0, 0, $ncsn);
        //新聞選單
        $news_cate_select = $this->get_tad_news_cate_option(0, 0, $ncsn, false, null, 0, '0');
        //自訂頁面選單
        $page_cate_select = $this->get_tad_news_cate_option(0, 0, $ncsn, false, null, 0, '1');

        //取得分類數
        $cate_num = $this->get_cate_num();

        $editor = '';
        if (empty($tab_arr)) {
            $CkEditor = new CkEditor('tadnews', 'news_content', $news_content);
            $CkEditor->setHeight(350);
            $editor = $CkEditor->render();
        }

        // 頁籤頂部內容編輯器
        $tab_content0 = $tab_arr['tab_content'][0] ?? '';
        $CkEditor     = new CkEditor('tadnews', 'tab_content[0]', $tab_content0);
        $CkEditor->setHeight(100);
        $tab_editor0 = $CkEditor->render();

        $tab_editor = '';
        if (!empty($tab_arr['tab_content']) && is_array($tab_arr['tab_content'])) {
            foreach ($tab_arr['tab_content'] as $k => $content) {
                $CkEditor = new CkEditor('tadnews', "tab_content[$k]", $content ?? '');
                $CkEditor->setHeight(300);
                $tab_arr['tab_editor'][$k] = $CkEditor->render();
                $tab_arr['tab_title'][$k]  = isset($tab_arr['tab_title'][$k]) ? $myts->htmlSpecialChars($tab_arr['tab_title'][$k]) : '';
            }
        } else {
            $tab_content1 = $tab_arr['tab_content'][1] ?? '';
            $CkEditor     = new CkEditor('tadnews', 'tab_content[1]', $tab_content1);
            $CkEditor->setHeight(300);
            $tab_editor = $CkEditor->render();
        }

        $op     = (empty($nsn)) ? 'insert_tad_news' : 'update_tad_news';
        $attach = $this->require_files()->item('nsn', $nsn ?: '');

        $pic = $pic_css = '';
        if (!empty($nsn)) {
            $pic = $this->get_news_doc_pic($ncsn, 'news_pic', $nsn, 'big', 'db', true, 'demo_cover_pic');

            if (!empty($pic)) {
                $sql    = 'SELECT `files_sn`, `description` FROM `' . $xoopsDB->prefix('tadnews_files_center') . '` WHERE `col_name`=? AND `col_sn`=? ORDER BY `sort` LIMIT 0, 1';
                $result = Utility::query($sql, 'si', ['news_pic', $nsn]) or Utility::web_error($sql, __FILE__, __LINE__);

                list($files_sn, $pic_css) = $xoopsDB->fetchRow($result);
            }
        } else {
            $files_sn = '';
            $pic_css  = '';
        }
        $use_pic_css = empty($pic_css) ? '' : 'true';

        //creat_cate_group
        $new_cate_input  = empty($cate_num) ? _TADNEWS_NAME : '';
        $creat_new_cate  = empty($cate_num) ? _TADNEWS_CREAT_FIRST_CATE : _TADNEWS_CREAT_NEWS_CATE;
        $creat_cate_tool = $this->can_creat_cate() ? 1 : 0;

        if (!empty($this->tadnewsConfig['use_top_group'])) {
            $use_top_tool = ($this->chk_news_power(implode(',', (Array) $this->tadnewsConfig['use_top_group']))) ? 1 : 0;
        } else {
            $use_top_tool = 1;
        }

        $now = time();
        Utility::get_jquery(true);

        $css     = $this->get_pic_css($pic_css);
        $pic_css = empty($use_pic_css) ? '' : $this->mk_pic_css($css);

        $cate_menu = empty($cate_num) ? "<div class='col-md-2 text-right text-end'>" . _TADNEWS_CREAT_FIRST_CATE . _TAD_FOR . '</div>' : "<select name='ncsn' id='ncsn' class='form-control'>$cate_select</select>";

        $form = [];
        if ('return' === $mode) {
            $form['action']                      = $_SERVER['PHP_SELF'];
            $form['nsn']                         = $nsn;
            $form['ncsn']                        = $ncsn;
            $form['uid']                         = $uid;
            $form['op']                          = $op;
            $form['cate']                        = $cate;
            $form['cate_menu']                   = $cate_menu;
            $form['cate_select']                 = $cate_select;
            $form['news_cate_select']            = $news_cate_select;
            $form['page_cate_select']            = $page_cate_select;
            $form['creat_cate_tool']             = $creat_cate_tool;
            $form['prefix_tag_menu']             = $prefix_tag_menu;
            $form['news_title']                  = $news_title;
            $form['news_content']                = $news_content;
            $form['editor']                      = $editor;
            $form['tab_editor0']                 = $tab_editor0;
            $form['tab_editor']                  = $tab_editor;
            $form['jquery_tabs_id']              = "jquery-tabs{$now}";
            $form['start_day']                   = $start_day;
            $form['end_day']                     = $end_day;
            $form['always_top']                  = $always_top;
            $form['always_top_checked']          = $always_top_checked;
            $form['always_top_date']             = $always_top_date;
            $form['enable_group']                = $enable_group;
            $form['have_read_group']             = $have_read_group;
            $form['enable_checked1']             = Utility::chk($enable, '1', '1');
            $form['enable_checked0']             = Utility::chk($enable, '0');
            $form['passwd']                      = $passwd;
            $form['pic_css']                     = $pic_css;
            $form['use_pic_css']                 = $use_pic_css;
            $form['pic_css_width']               = $css['width'];
            $form['pic_css_height']              = $css['height'];
            $form['pic_css_border_width']        = $css['border_width'];
            $form['pic_css_border_style']        = $css['border_style'];
            $form['pic_css_border_color']        = $css['border_color'];
            $form['pic_css_float']               = $css['float'];
            $form['pic_css_margin']              = $css['margin'];
            $form['pic_css_background_repeat']   = $css['background_repeat'];
            $form['pic_css_background_position'] = $css['background_position'];
            $form['pic_css_background_size']     = $css['background_size'];
            $form['pic']                         = $pic;
            $form['files_sn']                    = $files_sn;
            $form['new_cate_input']              = $new_cate_input;
            $form['creat_new_cate']              = $creat_new_cate;
            $form['use_top_tool']                = $use_top_tool;
            $form['top_max_day']                 = $xoopsModuleConfig['top_max_day'];
            // $form['news_cate_kind_arr'] = $news_cate_kind_arr;

            $form['upform']      = $attach->form(id: 'upform');
            $form['page_upform'] = $attach->form(id: 'page_upform');

            $form['tab_arr']     = $tab_arr;
            $form['XOOPS_TOKEN'] = Utility::token_form('return');

            return $form;
        }

        $xoopsTpl->assign('action', $_SERVER['PHP_SELF']);
        $xoopsTpl->assign('nsn', $nsn);
        $xoopsTpl->assign('ncsn', $ncsn);
        $xoopsTpl->assign('uid', $uid);
        $xoopsTpl->assign('op', $op);
        $xoopsTpl->assign('cate', $cate);
        $xoopsTpl->assign('cate_menu', $cate_menu);
        $xoopsTpl->assign('cate_select', $cate_select);
        $xoopsTpl->assign('news_cate_select', $news_cate_select);
        $xoopsTpl->assign('page_cate_select', $page_cate_select);
        $xoopsTpl->assign('creat_cate_tool', $creat_cate_tool);
        $xoopsTpl->assign('prefix_tag_menu', $prefix_tag_menu);
        $xoopsTpl->assign('news_title', $news_title);
        $xoopsTpl->assign('news_content', $news_content);
        $xoopsTpl->assign('editor', $editor);
        $xoopsTpl->assign('tab_editor0', $tab_editor0);
        $xoopsTpl->assign('tab_editor', $tab_editor);
        $xoopsTpl->assign('jquery_tabs_id', "jquery-tabs{$now}");
        $xoopsTpl->assign('start_day', $start_day);
        $xoopsTpl->assign('end_day', $end_day);
        $xoopsTpl->assign('always_top', $always_top);
        $xoopsTpl->assign('always_top_checked', $always_top_checked);
        $xoopsTpl->assign('always_top_date', $always_top_date);
        $xoopsTpl->assign('enable_group', $enable_group);
        $xoopsTpl->assign('have_read_group', $have_read_group);
        $xoopsTpl->assign('enable_checked1', Utility::chk($enable, '1', '1'));
        $xoopsTpl->assign('enable_checked0', Utility::chk($enable, '0'));
        $xoopsTpl->assign('passwd', $passwd);
        $xoopsTpl->assign('pic_css', $pic_css);
        $xoopsTpl->assign('use_pic_css', $use_pic_css);
        $xoopsTpl->assign('pic_css_width', $css['width']);
        $xoopsTpl->assign('pic_css_height', $css['height']);
        $xoopsTpl->assign('pic_css_border_width', $css['border_width']);
        $xoopsTpl->assign('pic_css_border_style', $css['border_style']);
        $xoopsTpl->assign('pic_css_border_color', $css['border_color']);
        $xoopsTpl->assign('pic_css_float', $css['float']);
        $xoopsTpl->assign('pic_css_margin', $css['margin']);
        $xoopsTpl->assign('pic_css_background_repeat', $css['background_repeat']);
        $xoopsTpl->assign('pic_css_background_position', $css['background_position']);
        $xoopsTpl->assign('pic_css_background_size', $css['background_size']);
        $xoopsTpl->assign('pic', $pic);
        $xoopsTpl->assign('files_sn', $files_sn);
        $xoopsTpl->assign('new_cate_input', $new_cate_input);
        $xoopsTpl->assign('creat_new_cate', $creat_new_cate);
        $xoopsTpl->assign('use_top_tool', $use_top_tool);
        $xoopsTpl->assign('top_max_day', $xoopsModuleConfig['top_max_day']);
        // $xoopsTpl->assign('news_cate_kind_arr', $news_cate_kind_arr);

        // $op = (empty($nsn)) ? 'insert_tad_news' : 'update_tad_news';

        $xoopsTpl->assign('deny_type', sprintf(_MD_TADNEWS_DENY_TYPE, str_replace(';', _MD_TADNEWS_AND, $this->upload_deny())));

        //編輯時只顯示該類型的上傳欄位，新增時兩種都有，由樣板依選擇的類型切換
        foreach ('update_tad_news' === $op ? [1 == $cate['not_news'] ? 'page_upform' : 'upform'] : ['upform', 'page_upform'] as $name) {
            $xoopsTpl->assign($name, $attach->form(id: $name));
        }

        $xoopsTpl->assign('tab_arr', $tab_arr);
        $xoopsTpl->assign('XOOPS_TOKEN', Utility::token_form('return'));
        //頁籤拖曳排序（save_sort.php）用的 token
        $xoopsTpl->assign('tadnews_token', $GLOBALS['xoopsSecurity']->createToken());

        // Utility::add_migrate();
    }

    //標籤下拉選單
    private function prefix_tag_menu($prefix_tag = '')
    {
        global $xoopsDB;

        $sql    = 'SELECT `tag_sn`, `tag` FROM `' . $xoopsDB->prefix('tad_news_tags') . '` WHERE `enable`=?';
        $result = Utility::query($sql, 's', [1]) or Utility::web_error($sql, __FILE__, __LINE__);

        $option = '';
        while (list($tag_sn, $tag) = $xoopsDB->fetchRow($result)) {
            $selected = ($prefix_tag == $tag_sn) ? 'selected' : '';
            $option .= "<option value='{$tag_sn}' $selected>{$tag}</option>";
        }

        $select = "<select name='prefix_tag' class='form-control form-select'><option value=''>" . _TADNEWS_PREFIX_TAG . "</option>$option</select>";

        return $select;
    }

    //取得分類數
    private function get_cate_num()
    {
        global $xoopsDB;
        $sql    = 'SELECT COUNT(*) FROM `' . $xoopsDB->prefix('tad_news_cate') . '` WHERE `not_news`=?';
        $result = Utility::query($sql, 's', [0]) or Utility::web_error($sql, __FILE__, __LINE__);

        list($count) = $xoopsDB->fetchRow($result);

        return $count;
    }

    //取得新聞封面圖片檔案
    public function get_news_doc_pic($ncsn = '', $col_name = '', $col_sn = '', $mode = 'big', $style = 'db', $only_url = false, $id = 'cover_pic')
    {
        global $xoopsDB;

        $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('tadnews_files_center') . '` WHERE `col_name`=? AND `col_sn`=? ORDER BY `sort`';
        $result = Utility::query($sql, 'si', [$col_name, $col_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

        while (false !== ($all = $xoopsDB->fetchArray($result))) {
            $description = $all['description'];
            $file_name   = $all['file_name'];

            $style_set = htmlspecialchars((string) ('db' === $style ? $description : $style), ENT_QUOTES, _CHARSET, false);

            if (empty($style) and !$only_url) {
                return;
            }

            if ('big' !== $mode) {
                if ($only_url) {
                    return XOOPS_URL . "/uploads/tadnews/image/.thumbs/{$file_name}";
                }
                $img = ('db' === $style) ? "<a href='" . XOOPS_URL . "/modules/tadnews/index.php?ncsn={$ncsn}&nsn=$col_sn'><div id='$id' style='background-image:url(" . XOOPS_URL . "/uploads/tadnews/image/.thumbs/{$file_name});{$style_set}'></div></a>" : "<a href='" . XOOPS_URL . "/modules/tadnews/index.php?ncsn={$ncsn}&nsn=$col_sn' class='thumbnails' style='{$style_set}'><img src='" . XOOPS_URL . "/uploads/tadnews/image/.thumbs/{$file_name}' alt='{$file_name}' title='{$file_name}' style='width: 100%;'></a>";

                return $img;
            }
            if ($only_url) {
                return XOOPS_URL . "/uploads/tadnews/image/{$file_name}";
            }
            $img = ('db' === $style) ? "<a href='" . XOOPS_URL . "/modules/tadnews/index.php?ncsn={$ncsn}&nsn=$col_sn'><div id='$id' style='background-image:url(" . XOOPS_URL . "/uploads/tadnews/image/{$file_name});{$style_set}'></div></a>" : "<a href='" . XOOPS_URL . "/modules/tadnews/index.php?ncsn={$ncsn}&nsn=$col_sn' class='thumbnails' style='{$style_set}'><img src='" . XOOPS_URL . "/uploads/tadnews/image/{$file_name}' alt='{$file_name}' title='{$file_name}' style='width: 100%;'></a>";

            return $img;
        }
    }

    //取得圖片的 CSS 設定
    private function get_pic_css($pic_css = '')
    {
        if (empty($pic_css)) {
            $css['width']               = 200;
            $css['height']              = 150;
            $css['border_width']        = '1';
            $css['border_style']        = 'solid';
            $css['border_color']        = '#909090';
            $css['background_position'] = 'center center';
            $css['background_repeat']   = 'no-repeat';
            $css['float']               = 'right';
            $css['margin']              = '4';
            $css['background_size']     = 'cover';
        } else {
            $set    = [];
            $cssArr = explode(';', $pic_css);
            foreach ($cssArr as $css_set) {
                if (!empty($css_set) and false !== mb_strpos($css_set, ':')) {
                    list($k, $v) = explode(':', $css_set);
                    $k           = trim($k);
                    $v           = trim($v);
                    $set[$k]     = $v;
                }
            }
            $border                     = explode(' ', $set['border'] ?? '', 3);
            $css['width']               = str_replace('px', '', $set['width'] ?? '');
            $css['height']              = str_replace('px', '', $set['height'] ?? '');
            $css['border_width']        = str_replace('px', '', $border[0]);
            $css['border_style']        = $border[1] ?? '';
            $css['border_color']        = $border[2] ?? '';
            $css['background_position'] = $set['background-position'] ?? '';
            $css['background_repeat']   = $set['background-repeat'] ?? '';
            $css['float']               = $set['float'] ?? '';
            $css['margin']              = str_replace('px', '', $set['margin'] ?? '');
            $css['background_size']     = $set['background-size'] ?? '';
        }

        return $this->check_pic_css($css);
    }

    //封面圖樣式只收數字、顏色與表單上的選項，其他內容當成沒有設定（這些值會直接輸出在網頁的 style 裡）
    private function check_pic_css($set): array
    {
        $css = [];
        foreach (['width', 'height', 'border_width', 'margin', 'border_color', ...array_keys(self::PIC_CSS_OPTIONS)] as $name) {
            $value = $set[$name] ?? '';
            $value = is_scalar($value) ? trim((string) $value) : '';
            if ('border_color' === $name) {
                $value = str_replace(' ', '', $value);
                $ok    = preg_match('/^(?:#[0-9a-f]{3,8}|[a-z]+|rgba?\([\d.,%]+\))$/iD', $value);
            } elseif (isset(self::PIC_CSS_OPTIONS[$name])) {
                $ok = in_array($value, self::PIC_CSS_OPTIONS[$name], true);
            } else {
                $ok = preg_match('/^-?\d+(?:\.\d+)?$/D', $value);
            }
            $css[$name] = $ok ? $value : null;
        }

        return $css;
    }

    //儲存文章的附檔；有檔案不符規定時其他檔案仍會存入，並傳回說明（已跳脫）
    private function save_news_files($nsn): string
    {
        $item  = $this->require_files()->item('nsn', $nsn);
        $files = TadFiles::uploadedFiles('upfile');
        //各類型的限制不同，新檔案在下面逐一儲存；saveForm() 只處理原有附檔的說明與刪除
        unset($_FILES['upfile']);
        try {
            $item->saveForm('upfile');
        } catch (TadFilesException $e) {
            return TadFiles::escape($e->getMessage());
        }

        $errors = [];
        foreach ($files as $file) {
            try {
                $item->store(
                    $file,
                    maxWidth: (int) $this->tadnewsConfig['pic_width'] ?: 1920,
                    thumbWidth: (int) $this->tadnewsConfig['thumb_width'] ?: 240,
                    allow: '',
                    deny: $this->upload_deny($file['name'])
                );
            } catch (TadFilesException $e) {
                $errors[] = $e->getMessage();
            }
        }

        return TadFiles::escape(implode('；', $errors));
    }

    //不允許上傳的副檔名（以分號隔開），偏好設定留空時使用預設清單；$filename 為要儲存的檔案
    private function upload_deny(string $filename = ''): string
    {
        $deny = (string) ($this->tadnewsConfig['upload_deny'] ?? '');
        if ('' !== trim($deny)) {
            return $deny;
        }

        return in_array(strtolower(pathinfo($filename, PATHINFO_EXTENSION)), self::DOCUMENT_EXTS, true) ? '' : self::DEFAULT_UPLOAD_DENY;
    }

    //儲存後回到文章；內文移除過程式碼，或有附檔沒存成功時顯示說明
    private function back_to_news($ncsn, $nsn, $file_error = '')
    {
        $cate = $this->get_tad_news_cate($ncsn);
        $page = ('1' == $cate['not_news']) ? 'page' : 'index';
        $url  = XOOPS_URL . "/modules/tadnews/{$page}.php?ncsn={$ncsn}&nsn={$nsn}";
        $message = implode('<br>', array_filter([$this->code_removed ? _TADNEWS_CODE_REMOVED : '', $file_error]));
        if ('' !== $message) {
            redirect_header($url, 5, $message);
        }
        header("location: {$url}");
        exit;
    }

    //新增資料到tad_news中
    public function insert_tad_news()
    {
        global $xoopsDB, $xoopsUser, $xoopsModuleConfig;

        Utility::xoops_security_check('', '', 'index.php');
        $this->require_files();

        if (empty($_POST['enable_group']) or in_array('', $_POST['enable_group'])) {
            $enable_group = '';
        } else {
            $enable_group = implode(',', (Array) $_POST['enable_group']);
        }

        //需簽收群組
        if (empty($_POST['have_read_group']) or in_array('', $_POST['have_read_group'])) {
            $have_read_group = '';
        } else {
            $have_read_group = implode(',', (Array) $_POST['have_read_group']);
        }

        $myts          = \MyTextSanitizer::getInstance();
        $ncsn          = (int) $_POST['ncsn'];
        $tab_mode      = (int) $_POST['tab_mode'];
        $not_news      = (int) $_POST['not_news'];
        $new_cate      = (string) $_POST['new_cate'];
        $new_page_cate = (string) $_POST['new_page_cate'];
        $news_title    = (string) $_POST['news_title'];

        $this->check_post_category_permission($ncsn);

        //新分類
        if (!empty($new_cate)) {
            $ncsn = $this->creat_tad_news_cate($ncsn, $new_cate);
            $this->check_post_category_permission($ncsn);
        } elseif (!empty($new_page_cate)) {
            $ncsn = $this->creat_tad_news_cate($ncsn, $new_page_cate, 1);
            $this->check_post_category_permission($ncsn);
        } else {
            $ncsn = (int) $ncsn;
        }

        //若是頁籤模式
        if (1 == $tab_mode) {

            $tabs_content0                  = $this->clean_content($_POST['tab_content'][0] ?? '');
            $tab_data_arr['tab_content'][0] = $tabs_content0;

            $tabs_content = "<link rel='stylesheet' href='" . XOOPS_URL . "/modules/tadtools/Easy-Responsive-Tabs/css/easy-responsive-tabs.css' type='text/css'>\n";
            $tabs_content .= "<link rel='stylesheet' href='" . XOOPS_URL . "/modules/tadnews/css/easy-responsive-tabs.css' type='text/css'>\n";
            $tabs_content .= "<script src='" . XOOPS_URL . "/modules/tadtools/Easy-Responsive-Tabs/js/easyResponsiveTabs.js' type='text/javascript'></script>\n";
            $tabs_content .= "{$tabs_content0}\n";
            $tabs_content .= "<div id='PageTab'>\n";

            $tab_title_div = $tab_content_div = '';
            foreach ($_POST['tab_title'] as $tab_key => $tab_val) {

                $tab_data_arr['tab_title'][$tab_key] = $tab_val;
                $tab_title_div .= '<li>' . htmlspecialchars((string) $tab_val, ENT_QUOTES, _CHARSET) . '</li>';

                $tab_content_key                       = $this->clean_content($_POST['tab_content'][$tab_key] ?? '');
                $tab_data_arr['tab_content'][$tab_key] = $tab_content_key;

                $tab_content_div .= "
                <div>
                    {$tab_content_key}
                </div>";
            }

            $tabs_content .= "
                <ul class='resp-tabs-list vert'>
                    {$tab_title_div}
                </ul>
                <div class='resp-tabs-container vert'>
                    {$tab_content_div}
                </div>
            </div>
            <script type='text/javascript'>
                $(document).ready(function(){
                    $('#PageTab').easyResponsiveTabs({
                        tabidentify: 'vert',
                        type: 'default', //Types: default, vertical, accordion
                        width: 'auto',
                        fit: true,
                        closed: false
                    });
                });
            </script>
            ";
            //頁籤的標題與內容組在一起之後再處理一次，避免顯示時前後的文字接在一起
            $news_content = ContentFilter::neutralize($tabs_content);
        } else {
            $news_content = $this->clean_content($_POST['news_content'] ?? '');
        }
        $always_top = (empty($_POST['always_top'])) ? '0' : '1';
        $pic_css    = empty($_POST['pic_css']['use_pic_css']) ? '' : $this->mk_pic_css($_POST['pic_css']);

        if (!empty($_FILES['upfile2']['name']) and empty($pic_css) and !empty($_POST['pic_css']['use_pic_css'])) { // xoops-lint-ignore  僅存在性檢查，封面圖由 demo_upload.php 上傳
            $pic_css = $this->tadnewsConfig['cover_pic_css'];
        }

        if (empty($_POST['end_day'])) {
            $_POST['end_day'] = '0000-00-00 00:00:00';
        }

        $start_day       = (string) $_POST['start_day'];
        $end_day         = (string) $_POST['end_day'];
        $passwd          = (string) $_POST['passwd'];
        $prefix_tag      = (string) $_POST['prefix_tag'];
        $always_top_date = (string) $_POST['always_top_date'];
        $enable          = (int) $_POST['enable'];

        $sql = 'INSERT INTO `' . $xoopsDB->prefix('tad_news') . '` (`ncsn`, `news_title`, `news_content`, `start_day`, `end_day`, `enable`, `uid`, `passwd`, `enable_group`, `prefix_tag`, `always_top`, `always_top_date`, `have_read_group`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
        Utility::query($sql, 'isssssissssss', [$ncsn, $news_title, $news_content, $start_day, $end_day, $enable, $this->uid, $passwd, $enable_group, $prefix_tag, $always_top, $always_top_date, $have_read_group]) or Utility::web_error($sql, __FILE__, __LINE__);

        //取得最後新增資料的流水編號
        $nsn = $xoopsDB->getInsertId();
        if (1 == $tab_mode) {
            $this->TadDataCenter->set_col('nsn', $nsn);
            $this->TadDataCenter->saveCustomData($tab_data_arr);
        }

        //處理上傳的檔案
        $file_error = $this->save_news_files($nsn);

        //修改暫存封面圖
        if (!empty($_POST['files_sn']) && $this->is_cover_file_allowed((int) $_POST['files_sn'], $nsn)) {
            $pic_css = empty($_POST['pic_css']['use_pic_css']) ? '' : $this->mk_pic_css($_POST['pic_css']);

            $files_sn = (int) $_POST['files_sn'];
            $sql      = 'UPDATE `' . $xoopsDB->prefix('tadnews_files_center') . '` SET `col_name`=\'news_pic\', `col_sn`=?, `description`=? WHERE `files_sn`=?';
            Utility::query($sql, 'isi', [$nsn, $pic_css, $files_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

            $pic =$this->get_news_doc_pic($ncsn, 'news_pic', $nsn, 'big', 'db', true, 'demo_cover_pic');

            //暫存的檔名改用文章編號；改名失敗時沿用原檔名，不影響顯示
            $cover = $this->files()->find($files_sn);
            if (null !== $cover) {
                try {
                    $this->files()->rename($files_sn, "news_pic_{$nsn}_1." . $cover->extension());
                } catch (TadFilesException) {
                }
            }
        }

        $xoopsUser->incrementPost();
        $this->back_to_news($ncsn, $nsn, $file_error);
    }

    //文章內文與頁籤內容存檔前的處理；不是模組管理員的作者，另外移除會執行的程式碼
    private function clean_content($html): string
    {
        //先跳脫屬性裡的角括號，下面的修正才不會把屬性內容當成標籤
        $html = ContentFilter::neutralize(is_string($html) ? $html : '');
        $html = Tools::ensure_responsive_images(Wcag::amend($html));

        if (!Tools::is_tadnews_admin()) {
            $clean = ContentFilter::clean($html);
            if (ContentFilter::code_removed($html, $clean)) {
                $this->code_removed = true;
            }
            $html = $clean;
        }

        return ContentFilter::neutralize($html);
    }

    //目前使用者能不能新增分類（偏好設定「可新增分類的群組」），編輯表單與存檔共用同一個條件
    private function can_creat_cate(): bool
    {
        return $this->chk_news_power(implode(',', (Array) $this->tadnewsConfig['creat_cate_group']));
    }

    //新增資料到tad_news_cate中
    private function creat_tad_news_cate($of_ncsn = '', $new_cate = '', $not_news = '0')
    {
        global $xoopsDB;
        if (!$this->can_creat_cate()) {
            redirect_header('index.php', 3, _TADNEWS_NO_ADMIN_POWER);
            exit;
        }
        //本方法為 private，token 已由呼叫端 insert_tad_news() / update_tad_news() 檢查過，
        //不可在此再 check() 一次：XoopsSecurity::check() 驗證後預設會清掉 token，第二次必失敗
        $enable_group = $enable_post_group = $setup = $cate = '';
        if (!empty($of_ncsn)) {
            $cate              = $this->get_tad_news_cate($of_ncsn);
            $enable_group      = $cate['enable_group'];
            $enable_post_group = $cate['enable_post_group'];
        }
        $setup = ('1' == $not_news and !empty($cate['setup'])) ? $cate['setup'] : 'title=1;tool=0;comm=0;nav=1;breadcrumbs=1';
        $sort  = $this->get_max_sort($of_ncsn);

        if (empty($of_ncsn)) {
            $of_ncsn = 0;
        }

        $sql = 'INSERT INTO `' . $xoopsDB->prefix('tad_news_cate') . '` (`of_ncsn`, `nc_title`, `enable_group`, `enable_post_group`, `sort`, `not_news`, `setup`) VALUES (?, ?, ?, ?, ?, ?, ?)';
        Utility::query($sql, 'isssiss', [$of_ncsn, $new_cate, $enable_group, $enable_post_group, $sort, $not_news, $setup]) or redirect_header($_SERVER['PHP_SELF'], 3, _TADNEWS_DB_ADD_ERROR1);

        //取得最後新增資料的流水編號
        $ncsn = $xoopsDB->getInsertId();

        return $ncsn;
    }

    //封面圖只能取用 demo_upload.php 產生的暫存檔，或本篇文章原有的封面，避免帶別人的 files_sn 把檔案搬走
    private function is_cover_file_allowed(int $files_sn, int $nsn): bool
    {
        global $xoopsDB;
        if ($files_sn <= 0) {
            return false;
        }
        $sql    = 'SELECT `col_name`, `col_sn` FROM `' . $xoopsDB->prefix('tadnews_files_center') . '` WHERE `files_sn`=?';
        $result = Utility::query($sql, 'i', [$files_sn]) or Utility::web_error($sql, __FILE__, __LINE__);
        $row    = $xoopsDB->fetchRow($result);
        if (!$row) {
            return false;
        }
        list($col_name, $col_sn) = $row;
        if ('tmp_news_pic' === $col_name) {
            return true;
        }

        return 'news_pic' === $col_name && $nsn > 0 && (int) $col_sn === $nsn;
    }

    private function check_post_category_permission($ncsn)
    {
        if (!in_array((int) $ncsn, Tools::chk_user_cate_power('post'), true)) {
            redirect_header('index.php', 3, _TADNEWS_NO_ADMIN_POWER);
            exit;
        }
    }

    //自動取得新排序
    public function get_max_sort($of_ncsn = '', $not_news = 0)
    {
        global $xoopsDB;
        $sql    = 'SELECT MAX(`sort`) FROM `' . $xoopsDB->prefix('tad_news_cate') . '` WHERE `of_ncsn`=? AND `not_news`=?';
        $result = Utility::query($sql, 'is', [$of_ncsn, $not_news]) or Utility::web_error($sql, __FILE__, __LINE__);

        list($sort) = $xoopsDB->fetchRow($result);

        return ++$sort;
    }

    //把圖片的 CSS 設定整成成一般css
    private function mk_pic_css($set = '')
    {
        if (empty($set)) {
            $pic_css = '';
        } else {
            $set     = $this->check_pic_css($set);
            $pic_css = '';
            $pic_css .= null === $set['width'] ? '' : "width:{$set['width']}px; ";
            $pic_css .= null === $set['height'] ? '' : "height:{$set['height']}px; ";
            $pic_css .= null === $set['border_width'] ? '' : "border:{$set['border_width']}px {$set['border_style']} {$set['border_color']}; ";
            $pic_css .= null === $set['background_position'] ? '' : "background-position:{$set['background_position']}; ";
            $pic_css .= null === $set['background_repeat'] ? '' : "background-repeat:{$set['background_repeat']}; ";
            $pic_css .= null === $set['background_size'] ? '' : "background-size:{$set['background_size']}; ";
            $pic_css .= null === $set['float'] ? '' : "float:{$set['float']}; ";
            $pic_css .= null === $set['margin'] ? '' : "margin:{$set['margin']}px; ";
        }

        return $pic_css;
    }

    //以流水號取得某筆tad_news_cate資料
    public function get_tad_news_cate($ncsn = '')
    {
        global $xoopsDB;
        if (empty($ncsn)) {
            return [];
        }

        $ncsn   = (int) $ncsn;
        $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('tad_news_cate') . '` WHERE `ncsn`=?';
        $result = Utility::query($sql, 'i', [$ncsn]) or Utility::web_error($sql, __FILE__, __LINE__);

        $data = $xoopsDB->fetchArray($result);
        if (empty($data)) {
            return [];
        }

        $sql2    = 'SELECT COUNT(*) FROM `' . $xoopsDB->prefix('tad_news') . '` WHERE `ncsn`=?';
        $result2 = Utility::query($sql2, 'i', [$ncsn]);

        list($counter)  = $xoopsDB->fetchRow($result2);
        $data['count']  = $counter;
        $data['g_txt']  = Utility::txt_to_group_name($data['enable_group'] ?? '', _TADNEWS_ALL_OK);
        $data['gp_txt'] = Utility::txt_to_group_name($data['enable_post_group'] ?? '', _MD_TADNEWS_ONLY_ROOT, ' , ');

        return $data;
    }

    //更新tad_news某一筆資料
    public function update_tad_news($nsn = '')
    {
        global $xoopsDB, $xoopsModuleConfig;

        //確認有管理員、本人，或（uid_chk=0 時）該分類發布權限者才能管理
        $news = $this->get_tad_news($nsn, false);
        if (empty($news) || !$this->can_manage_news($news)) {
            redirect_header($_SERVER['PHP_SELF'], 3, _TADNEWS_NO_ADMIN_POWER);
            exit;
        }
        $this->require_files();

        $ncsn          = (int) $_POST['ncsn'];
        $new_cate      = (string) $_POST['new_cate'];
        $new_page_cate = (string) $_POST['new_page_cate'];
        $category_changed = $ncsn !== (int) $news['ncsn'] || !empty($new_cate) || !empty($new_page_cate);
        if ($category_changed) {
            $this->check_post_category_permission($ncsn);
        }

        //可讀群組
        if (empty($_POST['enable_group']) or in_array('', $_POST['enable_group'])) {
            $enable_group = '';
        } else {
            $enable_group = implode(',', (Array) $_POST['enable_group']);
        }

        //需簽收群組
        if (empty($_POST['have_read_group']) or in_array('', $_POST['have_read_group'])) {
            $have_read_group = '';
        } else {
            $have_read_group = implode(',', (Array) $_POST['have_read_group']);
        }

        if (!empty($_POST['new_cate'])) {
            $ncsn = $this->creat_tad_news_cate($ncsn, $new_cate);
            $this->check_post_category_permission($ncsn);
        } elseif (!empty($_POST['new_page_cate'])) {
            $ncsn = $this->creat_tad_news_cate($ncsn, $new_page_cate, 1);
            $this->check_post_category_permission($ncsn);
        }

        $news_title = (string) $_POST['news_title'];
        //若是頁籤模式
        if (1 == $_POST['tab_mode']) {

            $tabs_content0                  = $this->clean_content($_POST['tab_content'][0] ?? '');
            $tab_data_arr['tab_content'][0] = $tabs_content0;

            $tabs_content = "<link rel='stylesheet' href='" . XOOPS_URL . "/modules/tadtools/Easy-Responsive-Tabs/css/easy-responsive-tabs.css' type='text/css'>\n";
            $tabs_content .= "<link rel='stylesheet' href='" . XOOPS_URL . "/modules/tadnews/css/easy-responsive-tabs.css' type='text/css'>\n";
            $tabs_content .= "<script src='" . XOOPS_URL . "/modules/tadtools/Easy-Responsive-Tabs/js/easyResponsiveTabs.js' type='text/javascript'></script>\n";
            $tabs_content .= "{$tabs_content0}\n";
            $tabs_content .= "<div id='PageTab'>\n";

            $tab_title_div = $tab_content_div = '';
            foreach ($_POST['tab_title'] as $tab_key => $tab_val) {

                $tab_data_arr['tab_title'][$tab_key] = $tab_val;
                $tab_title_div .= '<li>' . htmlspecialchars((string) $tab_val, ENT_QUOTES, _CHARSET) . '</li>';

                $tab_content_key                       = $this->clean_content($_POST['tab_content'][$tab_key] ?? '');
                $tab_data_arr['tab_content'][$tab_key] = $tab_content_key;

                $tab_content_div .= "
                <div>
                    {$tab_content_key}
                </div>";
            }

            $tabs_content .= "
                <ul class='resp-tabs-list vert'>
                    {$tab_title_div}
                </ul>
                <div class='resp-tabs-container vert'>
                    {$tab_content_div}
                </div>
            </div>
            <script type='text/javascript'>
                $(document).ready(function(){
                    $('#PageTab').easyResponsiveTabs({
                        tabidentify: 'vert',
                        type: 'default', //Types: default, vertical, accordion
                        width: 'auto',
                        fit: true,
                        closed: false
                    });
                });
            </script>
            ";
            //頁籤的標題與內容組在一起之後再處理一次，避免顯示時前後的文字接在一起
            $news_content = ContentFilter::neutralize($tabs_content);
        } else {
            $news_content = $this->clean_content($_POST['news_content'] ?? '');
        }

        $start_day = $_POST['page_mode'] == 'not_news' ? date("Y-m-d H:i:s") : (string) $_POST['start_day'];
        $end_day   = empty($_POST['end_day']) ? '0000-00-00 00:00:00' : (string) $_POST['end_day'];

        //勾選「維持原發布者」時沿用資料庫中的原作者，不信任表單送來的 uid
        $uid             = !empty($_POST['same_uid']) ? (int) $news['uid'] : $this->uid;
        $always_top_date = (string) $_POST['always_top_date'];
        $always_top      = (empty($_POST['always_top'])) ? '0' : '1';

        $sql = 'UPDATE `' . $xoopsDB->prefix('tad_news') . '`
        SET `ncsn` = ?,
            `news_title` = ?,
            `news_content` = ?,
            `start_day` = ?,
            `end_day` = ?,
            `enable` = ?,
            `passwd` = ?,
            `enable_group` = ?,
            `prefix_tag` = ?,
            `always_top` = ?,
            `always_top_date` = ?,
            `have_read_group` = ?,
            `uid` = ?
        WHERE `nsn` = ?';
        Utility::query($sql, 'isssssssssssii', [
            $ncsn, $news_title, $news_content, $start_day, $end_day,
            $_POST['enable'], $_POST['passwd'], $enable_group,
            $_POST['prefix_tag'], $always_top, $always_top_date,
            $have_read_group, $uid, $nsn,
        ]) or Utility::web_error($sql, __FILE__, __LINE__);

        if (1 == $_POST['tab_mode']) {
            $this->TadDataCenter->set_col('nsn', $nsn);
            $this->TadDataCenter->saveCustomData($tab_data_arr);
        }

        //處理上傳的檔案
        $file_error = $this->save_news_files($nsn);

        //修改暫存封面圖
        if (!empty($_POST['files_sn']) && $this->is_cover_file_allowed((int) $_POST['files_sn'], (int) $nsn)) {
            $pic_css = empty($_POST['pic_css']['use_pic_css']) ? '' : $this->mk_pic_css($_POST['pic_css']);

            $files_sn = (int) $_POST['files_sn'];
            $sql      = 'UPDATE `' . $xoopsDB->prefix('tadnews_files_center') . '` SET `col_name`=\'news_pic\', `col_sn`=?, `description`=? WHERE `files_sn`=?';
            Utility::query($sql, 'isi', [$nsn, $pic_css, $files_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

        }

        $this->back_to_news($ncsn, $nsn, $file_error);
    }

    //啟動tad_news某一筆資料
    public function enable_tad_news($nsn = '')
    {
        global $xoopsDB;

        //確認有管理員、本人，或（uid_chk=0 時）該分類發布權限者才能管理
        $news = $this->get_tad_news($nsn, false);
        if (empty($news) || !$this->can_manage_news($news)) {
            redirect_header($_SERVER['PHP_SELF'], 3, _TADNEWS_NO_ADMIN_POWER);
            exit;
        }

        $sql = 'UPDATE `' . $xoopsDB->prefix('tad_news') . '` SET `enable` = ? WHERE `nsn` = ?';
        Utility::query($sql, 'si', [1, $nsn]) or Utility::web_error($sql, __FILE__, __LINE__);

        $ncsn = (int) $_POST['ncsn'];
        $cate = $this->get_tad_news_cate($ncsn);
        $page = ('1' == $cate['not_news']) ? 'page' : 'index';
        header('location: ' . XOOPS_URL . "/modules/tadnews/{$page}.php?ncsn={$ncsn}&nsn={$nsn}");
        exit;
    }

    //檢查是否具備修改／啟用／刪除該文章的權限（uid_chk=1 限作者或管理員；uid_chk=0 另允許具該分類發布權限者）
    private function can_manage_news(array $news): bool
    {
        if ($this->chk_who($news['uid'] ?? '')) {
            return true;
        }
        //區塊會顯示在其他模組的頁面，$xoopsModuleConfig 不一定是本模組的設定
        if (empty($this->tadnewsConfig['uid_chk'])) {
            return in_array((int) ($news['ncsn'] ?? 0), Tools::chk_user_cate_power('post'), true);
        }

        return false;
    }

    //身份查核
    private function chk_who($author_id = '')
    {
        global $xoopsDB, $xoopsUser, $tadnews_adm;
        if (!$xoopsUser) {
            return false;
        }
        //判斷是否對該模組有管理權限
        if (!isset($tadnews_adm)) {
            $tadnews_adm = Tools::is_tadnews_admin();
        }
        if ($tadnews_adm) {
            return true;
        }

        if ($this->uid == $author_id) {
            return true;
        }

        return false;
    }

    //刪除tad_news某筆資料資料
    public function delete_tad_news($nsn = '')
    {
        global $xoopsDB;

        //確認有管理員、本人，或（uid_chk=0 時）該分類發布權限者才能管理
        $news = $this->get_tad_news($nsn, false);
        if (empty($news) || !$this->can_manage_news($news)) {
            redirect_header($_SERVER['PHP_SELF'], 3, _TADNEWS_NO_ADMIN_POWER);
            exit;
        }

        $files = $this->require_files();
        $sql   = 'DELETE FROM `' . $xoopsDB->prefix('tad_news') . '` WHERE `nsn`=?';
        Utility::query($sql, 'i', [$nsn]) or Utility::web_error($sql, __FILE__, __LINE__);

        //上面已確認可以刪除這篇文章，附檔不論由誰上傳都一併刪除
        $files->item('nsn', $nsn)->deleteAll(force: true);
        $this->delete_cover($nsn);
    }

    //刪除封面圖，不檢查權限，由呼叫端先確認可以修改這篇文章
    public function delete_cover($nsn = '')
    {
        $this->require_files()->item('news_pic', $nsn)->deleteAll(force: true);
    }

    // 刪除頁籤
    public function del_page_tab($nsn, $sort)
    {
        $this->TadDataCenter->set_col('nsn', $nsn);
        $this->TadDataCenter->delData('tab_title', $sort, null, null, __FILE__, __LINE__);
        $this->TadDataCenter->delData('tab_content', $sort, null, null, __FILE__, __LINE__);
    }

    // 檢查內容是不是只有一行網址
    public function only_url($news_content, $nsn)
    {
        //內文裡的 & 與引號是實體，轉址前要還原
        $url = htmlspecialchars_decode(trim(strip_tags($news_content)), ENT_QUOTES);
        if (false !== filter_var($url, FILTER_VALIDATE_URL)) {
            return $url;
        }
    }

    //檢查置頂時間
    public static function chk_always_top()
    {
        global $xoopsDB;
        $now = date('Y-m-d H:i:s', xoops_getUserTimestamp(time()));
        $sql = 'UPDATE `' . $xoopsDB->prefix('tad_news') . '` SET `always_top`=? WHERE `always_top_date` <=? AND `always_top_date`!=\'0000-00-00 00:00:00\'';
        Utility::query($sql, 'ss', [0, $now]);

    }

    //列出月份
    public static function month_list($now_date = '')
    {
        global $xoopsDB, $xoopsTpl;

        $sql    = 'SELECT LEFT(`start_day`, 7), COUNT(*) FROM `' . $xoopsDB->prefix('tad_news') . '` WHERE `enable`=? GROUP BY LEFT(`start_day`, 7) ORDER BY `start_day` DESC';
        $result = Utility::query($sql, 's', [1]) or Utility::web_error($sql, __FILE__, __LINE__);

        // 初始化月份選項陣列
        $opt = [];
        $i   = 1;
        while (list($ym, $count) = $xoopsDB->fetchRow($result)) {
            $opt[$i]['value']    = $ym;
            $opt[$i]['count']    = $count;
            $opt[$i]['text']     = str_replace('-', '' . _MD_TADNEWS_YEAR, $ym) . _MD_TADNEWS_MONTH;
            $opt[$i]['selected'] = $now_date == $ym ? 'selected' : '';
            $i++;
        }

        Utility::get_jquery();
        $xoopsTpl->assign('opt', $opt);
    }
}
