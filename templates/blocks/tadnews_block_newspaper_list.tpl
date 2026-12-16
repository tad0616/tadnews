<div class="mod-tadnews-block">
    <{if $block.page|default:false}>
        <ul class="mod-block-list">
            <{foreach item=page from=$block.page}>
                <li>
                    <a href="<{$xoops_url}>/modules/tadnews/newspaper.php?op=preview&npsn=<{$page.npsn}>" target="_blank">
                        <i class="fa fa-newspaper me-1" aria-hidden="true"></i>
                        <{$page.title}>
                    </a>
                </li>
            <{/foreach}>
        </ul>
    <{else}>
        <p class="mod-meta-muted mb-0"><{$smarty.const._MB_TADNEWS_NO_NEWSPAPER}></p>
    <{/if}>
</div>
