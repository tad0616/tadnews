<div class="mod-page-header">
    <h1 class="mod-page-title"><{$smarty.const._MD_TADNEWS_ARCHIVE}></h1>
</div>

<div class="mod-panel">
    <div class="row g-3 align-items-center">
        <div class="col-md-5 col-lg-4">
            <div class="input-group">
                <label class="input-group-text" for="select"><{$smarty.const._MD_TADNEWS_ARCHIVE}></label>
                <select onChange="location.href='archive.php?date='+this.value" class="form-select" id="select">
                    <option value=""></option>
                    <{foreach from=$opt item=data}>
                        <option value="<{$data.value}>" <{$data.selected}>><{$data.text}> (<{$data.count}>)</option>
                    <{/foreach}>
                </select>
            </div>
        </div>
    </div>
</div>

<{if $page|default:false}>
    <div class="mod-table-wrap mb-5" tabindex="0" role="region" aria-label="<{$date_title|default:''}>">
        <table class="table table-hover mod-table">
            <thead>
                <tr>
                    <th><{$date_title|default:''}></th>
                </tr>
            </thead>
            <tbody>
                <{foreach from=$page item=news}>
                    <tr>
                        <td>
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <span class="mod-meta-muted me-2"><{$news.post_date}></span>
                                    <{if $news.need_sign|default:false}>
                                        <img src="<{$news.need_sign}>" alt="<{$news.news_title}>" style="margin:3px;">
                                    <{/if}>
                                    <a href="index.php?nsn=<{$news.nsn}>" class="mod-news-title"><{$news.news_title}></a>
                                    <span class="mod-meta-muted"> (<{$news.uid_name}>)</span>
                                </div>
                                <div><{$news.files}></div>
                            </div>
                        </td>
                    </tr>
                <{/foreach}>
            </tbody>
        </table>
    </div>
<{/if}>
