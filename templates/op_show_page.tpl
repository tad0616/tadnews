<{if $cate_set_tool|default:false}>
    <div class="mb-3"><{$toolbar|default:''}></div>
<{/if}>

<{if $cate_set_breadcrumbs=='1'}>
    <div class="mb-3"><{$breadcrumb|default:''}></div>
<{/if}>

<{$rating_js|default:''}>
<{if $page|default:false}>
    <{foreach from=$page item=news}>
        <article class="mod-article">
            <{if $cate_set_title|default:false}>
                <div class="mod-page-header">
                    <h1 class="mod-article-title mb-0"><{$news.news_title}></h1>
                    <div class="mod-meta-muted">
                        <a href="page.php?ncsn=<{$news.ncsn}>"><{$news.cate_name}></a> ·
                        <{$news.post_date}> ·
                        <{$smarty.const._TADNEWS_HOT}> <{$news.counter}>
                    </div>
                </div>
            <{else}>
                <h2 class="visually-hidden"><{$news.news_title}></h2>
            <{/if}>

            <div class="mod-article-card">
                <div class="mod-article-body">
                    <{$news.pic}><{$news.content}>
                    <div class="clearfix"></div>
                </div>
            </div>

            <{if $news.files|default:false}>
                <div class="my-4"><{$news.files}></div>
            <{/if}>

            <{if $news.fun|default:false}>
                <div class="text-end my-3">
                    <{$news.fun}>
                </div>
            <{/if}>

            <{if $cate_set_nav|default:false}>
                <nav class="mod-article-nav" aria-label="Page navigation">
                    <div>
                        <{if $news.back_news_link|default:false}>
                            <a href="<{$news.back_news_link}>" class="btn btn-outline-dark w-100 justify-content-start">
                                <img src="images/left.png" alt="Previous" class="me-1">
                                <span><{$news.back_news_title}></span>
                            </a>
                        <{/if}>
                    </div>
                    <div>
                        <{if $news.next_news_link|default:false}>
                            <a href="<{$news.next_news_link}>" class="btn btn-outline-dark w-100 justify-content-end">
                                <span><{$news.next_news_title}></span>
                                <img src="images/right.png" alt="Next" class="ms-1">
                            </a>
                        <{/if}>
                    </div>
                </nav>
            <{/if}>
        </article>
    <{/foreach}>
<{else}>
    <h2 class="visually-hidden"><{$smarty.const._MD_TADNEWS_HIDDEN}></h2>
    <div class="alert alert-danger">
        <p class="mb-0"><{$smarty.const._MD_TADNEWS_HIDDEN}></p>
    </div>
<{/if}>
