<div class="mod-tadnews-front">
    <div class="mb-3">
        <{$toolbar|default:''}>
    </div>

    <{if $page|default:false}>
        <div class="mod-table-wrap mb-4" tabindex="0" role="region" aria-label="<{$smarty.const._MD_TADNEWS_LIST}>">
            <table class="table table-hover mod-table">
                <thead>
                    <tr>
                        <th><{$smarty.const._MD_TADNEWS_NEWS_TITLE}></th>
                        <th class="text-nowrap"><{$smarty.const._TAD_FUNCTION}></th>
                    </tr>
                </thead>
                <tbody>
                    <{foreach from=$page item=news}>
                        <tr>
                            <td>
                                <{$news.chkbox}>
                                <span class="mod-meta-muted me-1"><{$news.post_date}></span>
                                <{$news.prefix_tag}>
                                <{if $news.need_sign|default:false}>
                                    <img src="<{$news.need_sign}>" alt="<{$news.news_title}>" style="margin:3px;">
                                <{/if}>
                                <{$news.enable_txt}>
                                <{$news.today_pic}>
                                <a href="<{$news.link_page}>?nsn=<{$news.nsn}>" class="mod-news-title"><{$news.news_title}></a>
                                <span class="mod-meta-muted"> (<a href="index.php?show_uid=<{$news.uid}>"><{$news.uid_name}></a> / <{$news.counter}> / <a href="<{$news.link_page}>?ncsn=<{$news.ncsn}>"><{$news.cate_name}></a>)</span>
                                <{$news.content}>
                            </td>
                            <td class="text-nowrap">
                                <a href="javascript:delete_tad_news_func(<{$news.nsn}>);" class="btn btn-danger btn-sm"><i class="fa fa-times" aria-hidden="true"></i> <{$smarty.const._TAD_DEL}></a>
                                <a href="post.php?op=tad_news_form&nsn=<{$news.nsn}>" class="btn btn-warning btn-sm"><i class="fa fa-pencil" aria-hidden="true"></i> <{$smarty.const._TAD_EDIT}></a>
                                <{if $news.enable!='1'}>
                                    <form action="post.php" method="post" class="d-inline">
                                        <input type="hidden" name="op" value="enable_news">
                                        <input type="hidden" name="nsn" value="<{$news.nsn}>">
                                        <input type="hidden" name="XOOPS_TOKEN_REQUEST" value="<{$tadnews_token|default:''}>">
                                        <button type="submit" class="btn btn-success btn-sm"><{$smarty.const._MD_TADNEWS_NEWS_ENABLE_OK}></button>
                                    </form>
                                <{/if}>
                            </td>
                        </tr>
                    <{/foreach}>
                </tbody>
            </table>
        </div>
        <div class="my-4"><{$bar|default:''}></div>
    <{/if}>
</div>
