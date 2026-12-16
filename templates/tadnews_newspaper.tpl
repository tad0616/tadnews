<div class="mod-tadnews-front">
    <div class="mb-3">
        <{$toolbar|default:''}>
    </div>

    <div class="mod-page-header">
        <h1 class="mod-page-title"><{$smarty.const._MD_TADNEWS_NEWSPAPER}></h1>
    </div>

    <{if $page|default:false}>
        <div class="mod-table-wrap mb-4" tabindex="0" role="region" aria-label="<{$smarty.const._MD_TADNEWS_NEWSPAPER}>">
            <table class="table table-hover mod-table">
                <thead>
                    <tr>
                        <th class="col-md-3"><{$smarty.const._MD_TADNEWS_POST_DATE}></th>
                        <th><{$smarty.const._MD_TADNEWS_NEWSPAPER}></th>
                    </tr>
                </thead>
                <tbody>
                    <{foreach from=$page item=news}>
                        <tr>
                            <td class="mod-meta-muted"><{$news.np_date}></td>
                            <td>
                                <a href="<{$xoops_url}>/modules/tadnews/newspaper.php?op=preview&npsn=<{$news.allnpsn}>" target="_blank" class="mod-news-title">
                                    <{$news.title}>
                                </a>
                            </td>
                        </tr>
                    <{/foreach}>
                </tbody>
            </table>
        </div>
        <div class="my-4"><{$bar|default:''}></div>
    <{/if}>
</div>
