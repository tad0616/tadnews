<div class="mod-tadnews-block">
    <{foreach item=all_news from=$block.all_news}>
        <{if $all_news.news|default:false}>
            <div class="row g-3 mb-3">
                <{if $all_news.show_pic|default:false}>
                    <div class="col-md-2">
                        <a href="<{$xoops_url}>/modules/tadnews/index.php?ncsn=<{$all_news.ncsn}>">
                            <img src="<{$all_news.pic}>" alt="<{$all_news.nc_title}>" title="<{$all_news.nc_title}>" class="img-fluid rounded">
                        </a>
                        <h4 class="h6 mt-2 mb-0"><a href="<{$xoops_url}>/modules/tadnews/index.php?ncsn=<{$all_news.ncsn}>"><{$all_news.nc_title}></a></h4>
                    </div>
                    <div class="col-md-10">
                <{else}>
                    <div class="col-12">
                <{/if}>

                <div class="mod-block-table-wrap">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th><a href="<{$xoops_url}>/modules/tadnews/index.php?ncsn=<{$all_news.ncsn}>"><{$all_news.nc_title}></a></th>
                            </tr>
                        </thead>
                        <tbody>
                            <{foreach item=news from=$all_news.news}>
                                <tr>
                                    <td>
                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-1">
                                            <div>
                                                <span class="mod-meta-muted me-1"><{$news.post_date}></span>
                                                <{$news.prefix_tag}>
                                                <{if $news.need_sign|default:false}>
                                                    <img src="<{$news.need_sign}>" alt="<{$news.news_title}>" style="margin:3px;">
                                                <{/if}>
                                                <{$news.always_top_pic}>
                                                <a href="<{$xoops_url}>/modules/tadnews/index.php?nsn=<{$news.nsn}>"><{$news.news_title}></a>
                                            </div>
                                            <div><{$news.files}></div>
                                        </div>
                                    </td>
                                </tr>
                            <{/foreach}>
                        </tbody>
                    </table>
                </div>
                </div>
            </div>
        <{/if}>
    <{/foreach}>
</div>
