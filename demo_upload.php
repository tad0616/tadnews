<?php
use Xmf\Request;
use XoopsModules\Tadnews\Tools;
use XoopsModules\Tadtools\TadFiles;
use XoopsModules\Tadtools\TadFiles\TadFilesException;

require_once __DIR__ . '/header.php';

//發文表單的封面圖上傳端點：需登入且在任一分類有發文權（管理員的 chk_user_cate_power 會回傳 [0]）
if (empty($xoopsUser) || !Tools::chk_user_cate_power('post')) {
    exit;
}

$op = Request::getString('op');
$files_sn = Request::getInt('files_sn');
$nsn = Request::getInt('nsn');

if ('get_pic' === $op) {
    //只傳回封面圖，否則帶任意 files_sn 就能取得別人文章的圖片網址
    echo $Tadnews->get_cover_url($files_sn);
} else {
    //既有文章換封面前先確認是本人或管理員，否則帶任意 nsn 就能刪掉別人的封面圖
    if (!empty($nsn)) {
        $Tadnews->get_tad_news($nsn, true);
    }

    //成功時傳回檔案編號，失敗時傳回說明，由 fragment3.tpl 判斷
    try {
        if (!class_exists(TadFiles::class)) {
            $autoloader = XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
            if (is_file($autoloader)) {
                require $autoloader;
            }
        }
        $file = class_exists(TadFiles::class) ? (TadFiles::uploadedFiles('upfile2')[0] ?? null) : null;
        echo null === $file ? _MD_TADNEWS_COVER_FAIL : $Tadnews->save_cover($nsn, $file);
    } catch (TadFilesException $e) {
        echo TadFiles::escape($e->getMessage());
    }
}
