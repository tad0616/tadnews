<{$rating_js|default:''}>

<{if $page|default:false}>
    <{foreach from=$page item=news}>
        <{if $news.enable=="1" or $news.uid==$uid}>
            <article class="mod-article">
                <div <{if $news.need_sign|default:false}>style="background-image: url('<{$news.need_sign}>'); background-position: right top; background-repeat: no-repeat;"<{/if}>>
                    <h1 class="mod-article-title">
                        <a href="<{$xoops_url}>/modules/tadnews/index.php?nsn=<{$news.nsn}>">
                            <{$news.news_title}>
                        </a>
                    </h1>
                </div>

                <div class="mod-article-card">
                    <div class="mod-article-meta">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <{$news.prefix_tag}>
                            <span>
                                <a href="<{$xoops_url}>/userinfo.php?uid=<{$news.uid}>"><{$news.uid_name}></a>
                                ·
                                <a href="<{$xoops_url}>/modules/tadnews/<{$news.link_page}>?ncsn=<{$news.ncsn}>"><{$news.cate_name}></a>
                                ·
                                <{$news.post_date}>
                                ·
                                <{$smarty.const._TADNEWS_HOT}> <{$news.counter}>
                            </span>
                            <{$news.star}>
                        </div>
                        <div class="d-flex flex-wrap gap-1"><{$news.fun}></div>
                    </div>

                    <div class="mod-article-body">
                        <{$news.pic}>
                        <{$news.content}>
                        <div class="clearfix"></div>
                    </div>
                </div>

                <{if $news.files|default:false}>
                    <div class="my-4">
                        <{$news.files}>
                    </div>
                <{/if}>

                <{if $news.have_read_chk|default:false}>
                    <div class="text-center my-4">
                        <{$news.have_read_chk}>
                    </div>
                <{/if}>

                <{if $news.push|default:false}>
                    <div class="text-end my-4">
                        <{$news.push}>
                    </div>
                <{/if}>
            </article>
        <{else}>
            <h2 class="visually-hidden"><{$smarty.const._MD_TADNEWS_HIDDEN}></h2>
            <div class="alert alert-danger">
                <p class="mb-0"><{$smarty.const._MD_TADNEWS_HIDDEN}></p>
            </div>
        <{/if}>

        <{if $show_next_btn|default:false}>
            <nav class="mod-article-nav" aria-label="Article navigation">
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
    <{/foreach}>
<{else}>
    <h2 class="visually-hidden"><{$smarty.const._MD_TADNEWS_HIDDEN}></h2>
    <div class="alert alert-danger">
        <p class="mb-0"><{$smarty.const._MD_TADNEWS_HIDDEN}></p>
    </div>
<{/if}>
