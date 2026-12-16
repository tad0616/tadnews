<div class="mod-page-header">
    <h1 class="mod-page-title"><{$smarty.const._MD_TADNEWS_EDIT_CATE}></h1>
</div>
<form action="page.php" method="post" id="myForm" enctype="multipart/form-data" role="form">
    <div class="mod-panel">
        <div class="row mb-3">
            <label for="nc_title" class="col-md-2 col-form-label text-md-end">
                <{$smarty.const._MD_TADNEWS_CATE_TITLE}>
            </label>
            <div class="col-md-10">
                <input type="text" name="nc_title" id="nc_title" class="form-control" value="<{$nc_title|default:''}>">
            </div>
        </div>

        <div class="row mb-3">
            <label for="of_ncsn" class="col-md-2 col-form-label text-md-end">
                <{$smarty.const._MD_TADNEWS_PARENT_CATE}>
            </label>
            <div class="col-md-4">
                <select name="of_ncsn" size="1" id="of_ncsn" class="form-select">
                    <{$cate_select|default:''}>
                </select>
            </div>
            <label for="cate_pic" class="col-md-2 col-form-label text-md-end">
                <{$smarty.const._MD_TADNEWS_CATE_PIC}>
            </label>
            <div class="col-md-4">
                <input type="file" id="cate_pic" name="cate_pic" class="form-control">
            </div>
        </div>

        <div class="row mb-3">
            <label class="col-md-2 col-form-label text-md-end">
                <{$smarty.const._MD_TADNEWS_CAN_READ_CATE_GROUP}><br>
                <span class="mod-meta-muted"><{$smarty.const._MD_TADNEWS_CAN_POST_CATE_GROUP_TXT}></span>
            </label>
            <div class="col-md-4">
                <{$enable_group|default:''}>
            </div>

            <label class="col-md-2 col-form-label text-md-end">
                <{$smarty.const._MD_TADNEWS_CAN_POST_CATE_GROUP}><br>
                <span class="mod-meta-muted"><{$smarty.const._MD_TADNEWS_CAN_POST_CATE_GROUP_TXT}></span>
            </label>
            <div class="col-md-4">
                <{$enable_post_group|default:''}>
            </div>
        </div>

        <div class="row mb-3">
            <label class="col-md-2 col-form-label text-md-end">
                <{$smarty.const._MD_TADNEWS_CATE_SHOW_TITLE}><{$smarty.const._TAD_FOR}>
            </label>
            <div class="col-md-4 pt-2">
                <div class="form-check form-check-inline">
                    <label class="form-check-label">
                        <input class="form-check-input" type="radio" name="setup[title]" value="1" <{if $title!='0'}>checked<{/if}>>
                        <{$smarty.const._YES}>
                    </label>
                </div>
                <div class="form-check form-check-inline">
                    <label class="form-check-label">
                        <input class="form-check-input" type="radio" name="setup[title]" value="0" <{if $title=='0'}>checked<{/if}>>
                        <{$smarty.const._NO}>
                    </label>
                </div>
            </div>

            <label class="col-md-2 col-form-label text-md-end">
                <{$smarty.const._MD_TADNEWS_CATE_SHOW_TOOL}><{$smarty.const._TAD_FOR}>
            </label>
            <div class="col-md-4 pt-2">
                <div class="form-check form-check-inline">
                    <label class="form-check-label">
                        <input class="form-check-input" type="radio" name="setup[tool]" value="1" <{if $tool!='0'}>checked<{/if}>>
                        <{$smarty.const._YES}>
                    </label>
                </div>
                <div class="form-check form-check-inline">
                    <label class="form-check-label">
                        <input class="form-check-input" type="radio" name="setup[tool]" value="0" <{if $tool=='0'}>checked<{/if}>>
                        <{$smarty.const._NO}>
                    </label>
                </div>
            </div>
        </div>

        <div class="row mb-3">
            <label class="col-md-2 col-form-label text-md-end">
                <{$smarty.const._MD_TADNEWS_CATE_SHOW_NAV}><{$smarty.const._TAD_FOR}>
            </label>
            <div class="col-md-4 pt-2">
                <div class="form-check form-check-inline">
                    <label class="form-check-label">
                        <input class="form-check-input" type="radio" name="setup[nav]" value="1" <{if $nav!='0'}>checked<{/if}>>
                        <{$smarty.const._YES}>
                    </label>
                </div>
                <div class="form-check form-check-inline">
                    <label class="form-check-label">
                        <input class="form-check-input" type="radio" name="setup[nav]" value="0" <{if $nav=='0'}>checked<{/if}>>
                        <{$smarty.const._NO}>
                    </label>
                </div>
            </div>

            <label class="col-md-2 col-form-label text-md-end">
                <{$smarty.const._MD_TADNEWS_CATE_SHOW_PATH}><{$smarty.const._TAD_FOR}>
            </label>
            <div class="col-md-4 pt-2">
                <div class="form-check form-check-inline">
                    <label class="form-check-label">
                        <input class="form-check-input" type="radio" name="setup[breadcrumbs]" value="1" <{if $breadcrumbs=='1'}>checked<{/if}>>
                        <{$smarty.const._YES}>
                    </label>
                </div>
                <div class="form-check form-check-inline">
                    <label class="form-check-label">
                        <input class="form-check-input" type="radio" name="setup[breadcrumbs]" value="0" <{if $breadcrumbs!='1'}>checked<{/if}>>
                        <{$smarty.const._NO}>
                    </label>
                </div>
            </div>
        </div>
    </div>

    <div class="text-center mt-3">
        <input type="hidden" name="not_news" value="1">
        <input type="hidden" name="ncsn" value="<{$ncsn|default:''}>">
        <input type="hidden" name="op" value="<{$cate_op|default:''}>">
        <{$XOOPS_TOKEN|default:''}>
        <button type="submit" class="btn btn-primary">
            <{if $ncsn==""}>
                <{$smarty.const._MD_TADNEWS_ADD_CATE}>
            <{else}>
                <i class="fa fa-floppy-disk" aria-hidden="true"></i> <{$smarty.const._TAD_SAVE}>
            <{/if}>
        </button>
    </div>
</form>
