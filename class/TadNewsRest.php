<?php
namespace XoopsModules\Tadnews;

use Xmf\Jwt\TokenReader;
use XoopsModules\Tadnews\Tadnews;
use XoopsModules\Tadtools\SimpleRest;
use XoopsModules\Tadtools\Utility;

require dirname(dirname(dirname(__DIR__))) . '/mainfile.php';

if (!class_exists('XoopsModules\Tadtools\SimpleRest')) {
    require XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}

class TadNewsRest extends SimpleRest
{
    private $Tadnews;
    public $uid = '';
    public $user = [];
    public $groups = [];
    public $user_vars = []; //SimpleRest::getXoopsUser() 會寫入，先宣告以免產生動態屬性

    public function __construct($token = '')
    {
        global $xoopsUser, $tadnews_adm;

        //身份只看權杖：管理權與發布權是依 $xoopsUser 判斷，而瀏覽器可能已用 cookie 登入了別人
        $xoopsUser   = $token ? $this->get_token_user($token) : null;
        $tadnews_adm = null;
        if ($xoopsUser) {
            $User = $this->getXoopsUser($token);
            unset($User['user']['pass'], $User['user']['actkey']); //不輸出密碼雜湊與啟用碼
            $this->uid = $User['uid'];
            $this->groups = $User['groups'];
            $this->user = $User['user'];
        }
        $this->Tadnews = new Tadnews($this->uid, $this->groups);
    }

    //權杖（XOOPS「記住我」的登入權杖）對應的使用者；權杖無效、帳號不存在或已停用時傳回 null，視為未登入
    private function get_token_user($token)
    {
        $claims = TokenReader::fromString('rememberme', $token);
        if (!is_object($claims) || empty($claims->uid)) {
            return null;
        }

        $user = xoops_getHandler('member')->getUser((int) $claims->uid);
        if (!is_object($user) || !$user->isActive()) {
            return null;
        }

        //以下是 XOOPS 2.7 起才有的檢查，比照核心用「記住我」還原登入的規則：改過密碼或兩步驟驗證有異動，舊權杖就失效
        xoops_load('XoopsUserUtility');
        if (method_exists('XoopsUserUtility', 'rememberFingerprint')) {
            $key = \XoopsUserUtility::rememberKey();
            if (null === $key || !is_string($claims->pfp ?? null)
                || !hash_equals(\XoopsUserUtility::rememberFingerprint($user, (string) $key->getSigning()), $claims->pfp)
            ) {
                return null;
            }
        }

        if (is_file(XOOPS_ROOT_PATH . '/kernel/user2fa.php')) {
            $fgen = $claims->fgen ?? '';
            try {
                $row = xoops_getHandler('user2fa')->getRow((int) $user->getVar('uid'));
            } catch (\Throwable $e) {
                return null;
            }
            if (!is_string($fgen)
                || (is_array($row) && \XoopsUser2faHandler::ROW_DISABLED !== $row['state'])
                || !hash_equals(is_array($row) ? (string) $row['generation'] : '', $fgen)
            ) {
                return null;
            }
        }

        return $user;
    }

    public function user()
    {
        $data = ['uid' => $this->uid, 'groups' => $this->groups, 'user' => $this->user];
        return $this->encodeJson($data);
    }

    // 取得所有文章的 json
    public function list_all_news($ncsn = '', $num = 10)
    {
        $this->Tadnews->set_show_enable(1);
        $this->Tadnews->set_show_num($num);
        $this->Tadnews->set_news_kind('news');
        if ($ncsn > 0) {
            $this->Tadnews->set_view_ncsn($ncsn);
        }
        $this->Tadnews->set_show_mode('list');
        $data = $this->Tadnews->get_news('app');
        return $this->encodeJson($data);
    }

    // 取得單一文章的 json
    public function show_news($nsn = '')
    {

        $this->Tadnews->set_show_enable(1);
        $this->Tadnews->set_view_nsn($nsn);
        $this->Tadnews->set_cover(true, 'db');
        $this->Tadnews->set_summary('full');
        $data = $this->Tadnews->get_news('app');
        return $this->encodeJson($data);
    }

    // 取得年度文章數
    public function get_cates()
    {
        global $xoopsDB;
        $data = [];

        $sql = 'SELECT `ncsn`, `of_ncsn`, `nc_title`, `sort` FROM `' . $xoopsDB->prefix('tad_news_cate') . '` WHERE `not_news`!=? ORDER BY `sort`';
        $result = Utility::query($sql, 's', [1]) or Utility::web_error($sql, __FILE__, __LINE__);
        while (false !== ($cate = $xoopsDB->fetchArray($result))) {
            if (!$this->Tadnews->chk_cate_read_power($cate['ncsn'])) {
                continue;
            }
            $data[] = [
                'ncsn' => $cate['ncsn'],
                'title' => $cate['nc_title'],
                'of_ncsn' => $cate['of_ncsn'],
                'sort' => $cate['sort'],
                'url' => XOOPS_URL . "/modules/tadnews/index.php?ncsn={$cate['ncsn']}",
            ];
        }
        return $this->encodeJson($data);
    }

    public function encodeJson($responseData)
    {
        if (empty($responseData)) {
            $statusCode = 404;
            $responseData = array('error' => _MD_TADNEWS_NO_DATA);
        } else {
            $statusCode = 200;
        }
        $this->setHttpHeaders($statusCode);

        $jsonResponse = json_encode($responseData, 256);
        return $jsonResponse;
    }

}
