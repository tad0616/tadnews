<div class="mod-tadnews-block">
    <{if $block.option==""}>
        <p class="mod-meta-muted mb-0"><{$smarty.const._MB_TADNEWS_NO_NEWSPAPER}></p>
    <{else}>
        <div class="mod-meta-muted mb-2"><{$block.counter}></div>
        <form action="<{$xoops_url}>/modules/tadnews/email.php" method="post">
            <div class="mod-block-form-row">
                <label class="form-label" for="newspaper"><{$smarty.const._MB_TADNEWS_TITLE}></label>
                <div class="mod-block-field">
                    <select name="nps_sn" class="form-select" id="newspaper">
                        <{foreach item=opt from=$block.option}>
                            <option value="<{$opt.value}>"><{$opt.text}></option>
                        <{/foreach}>
                    </select>
                </div>
            </div>

            <div class="mod-block-form-row">
                <label class="form-label" for="newspaper_email"><{$smarty.const._MB_TADNEWS_EMAIL}></label>
                <div class="mod-block-field">
                    <input type="email" name="newspaper_email" id="newspaper_email" placeholder="<{$smarty.const._MB_TADNEWS_EMAIL}>" value="<{$block.email}>" class="form-control">
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <div class="form-check form-check-inline">
                        <label class="form-check-label">
                            <input class="form-check-input" type="radio" name="mode" value="add" checked>
                            <{$smarty.const._MB_TADNEWS_ORDER}>
                        </label>
                    </div>
                    <div class="form-check form-check-inline">
                        <label class="form-check-label">
                            <input class="form-check-input" type="radio" name="mode" value="del">
                            <{$smarty.const._MB_TADNEWS_CANCEL}>
                        </label>
                    </div>
                </div>
                <div>
                    <{$block.token|default:''}>
                    <button type="submit" class="btn btn-primary mod-block-submit"><{$smarty.const._MB_TADNEWS_SUBMIT}></button>
                </div>
            </div>
        </form>
    <{/if}>
</div>
