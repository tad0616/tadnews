<?php
use XoopsModules\Tadnews\Tadnews;
use XoopsModules\Tadtools\Utility;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

if (!class_exists('XoopsModules\Tadnews\Tadnews')) {
    require XOOPS_ROOT_PATH . '/modules/tadnews/preloads/autoloader.php';
}
if (!class_exists('XoopsModules\Tadtools\Utility')) {
    require XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}

function tadnews_search($queryarray, $andor, $limit, $offset, $userid)
{
    global $xoopsDB;
    if (is_array($queryarray)) {
        foreach ($queryarray as $k => $v) {
            $arr[$k] = $xoopsDB->escape($v);
        }
        $queryarray = $arr;
    } else {
        $queryarray = [];
    }
    //只列出目前使用者打得開的文章；內文也只比對看得到內文的文章
    $power = (new Tadnews())->get_search_power_sql();
    $sql = 'SELECT nsn,news_title,start_day, uid FROM ' . $xoopsDB->prefix('tad_news') . " WHERE {$power['read']}";
    if (0 != $userid) {
        $sql .= ' AND uid=' . (int) $userid . ' ';
    }
    if (is_array($queryarray) && $count = count($queryarray)) {
        $sql .= " AND ((news_title LIKE '%$queryarray[0]%' OR ({$power['content']} AND news_content LIKE '%$queryarray[0]%'))";
        for ($i = 1; $i < $count; $i++) {
            $sql .= " $andor ";
            $sql .= "(news_title LIKE '%$queryarray[$i]%' OR ({$power['content']} AND news_content LIKE '%$queryarray[$i]%'))";
        }
        $sql .= ') ';
    }
    $sql .= ' ORDER BY start_day DESC';
    $result = $xoopsDB->query($sql, $limit, $offset);
    $ret = [];
    $i = 0;
    while (false !== ($myrow = $xoopsDB->fetchArray($result))) {
        $ret[$i]['image'] = 'images/dot.gif';
        $ret[$i]['link'] = 'index.php?nsn=' . $myrow['nsn'];
        $ret[$i]['title'] = $myrow['news_title'];
        $ret[$i]['time'] = strtotime($myrow['start_day']);
        $ret[$i]['uid'] = $myrow['uid'];
        $i++;
    }

    return $ret;
}
