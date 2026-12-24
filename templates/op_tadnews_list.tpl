<h2 class="visually-hidden"><{$smarty.const._MD_TADNEWS_LIST}></h2>
<{if $page|default:false}>
    <div class="mod-table-wrap mb-4" tabindex="0" role="region" aria-label="<{$smarty.const._MD_TADNEWS_LIST}>">
        <table class="table table-hover mod-table">
            <{if $cate.nc_title|default:false}>
                <thead>
                    <tr>
                        <th><{$cate.nc_title|escape}></th>
                    </tr>
                </thead>
            <{/if}>
            <tbody>
                <{foreach from=$page item=news}>
                    <tr>
                        <td>
                            <{$news.chkbox}>
                            <span class="mod-meta-muted me-2"><{$news.post_date}></span>
                            <{$news.prefix_tag}>
                            <{if $news.need_sign|default:false}>
                                <img src="<{$news.need_sign}>" alt="<{$news.news_title}>" style="margin:3px;">
                            <{/if}>
                            <{$news.enable_txt}>
                            <{$news.today_pic}>
                            <a href="<{$xoops_url}>/modules/tadnews/<{$news.link_page}>?nsn=<{$news.nsn}>" class="mod-news-title"><{$news.news_title}></a>
                            <span class="mod-meta-muted"> (<a href="index.php?show_uid=<{$news.uid}>"><{$news.uid_name}></a> / <{$news.counter}> / <a href="index.php?ncsn=<{$news.ncsn}>"><{$news.cate_name}></a>)</span>
                            <{$news.content}>
                        </td>
                    </tr>
                <{/foreach}>
            </tbody>
        </table>
    </div>
    <div class="my-4"><{$bar|default:''}></div>
    <{include file="$xoops_rootpath/modules/tadnews/templates/sub_rss.tpl"}>
<{/if}>
