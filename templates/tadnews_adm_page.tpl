<script>
    $(function() {
        $("#clickAll").on("click", function() {
            var checked = this.checked;
            $(".news").prop("checked", checked);
            coint_checked();
        });

        $(".news").on("change", function() {
            coint_checked();
        });

        $("#sort").sortable({
            opacity: 0.6,
            cursor: "move",
            update: function() {
                var order = $(this).sortable("serialize");
                $.post("../save_sort.php", order + "&XOOPS_TOKEN_REQUEST=<{$tadnews_token|default:''}>", function(theResponse) {
                    $("#save_msg").html(theResponse);
                });
            }
        });
    });

    function coint_checked() {
        var $b = $(".news");
        if ($b.filter(":checked").length > 0) {
            $("#batch_tool").show();
        } else {
            $("#batch_tool").hide();
        }
    }

    function check_one(id_name, change) {
        if (document.getElementById(id_name).checked && change) {
            document.getElementById(id_name).checked = false;
        } else {
            document.getElementById(id_name).checked = true;
        }
    }
</script>

<div class="container-fluid mod-tadnews-admin">
    <div class="row g-4">
        <div class="col-md-3">
            <div class="mod-side-panel">
                <div id="save_msg"></div>
                <div class="mod-side-tree">
                    <{$ztree_code|default:''}>
                </div>

                <{if $ncsn|default:false}>
                    <div class="mod-cate-info">
                        <div class="mod-cate-info-head">
                            <h2 class="mod-cate-info-title">
                                <{include file="$xoops_rootpath/modules/tadnews/templates/sub_cate_pic.tpl"}>
                                <a href="../page.php?ncsn=<{$cate.ncsn}>"><{$cate.nc_title|escape}></a>
                            </h2>
                            <{if $now_op!="tad_news_cate_form" and $ncsn}>
                                <div class="d-flex gap-1">
                                    <{if !$cate.count}>
                                        <a href="javascript:delete_tad_news_cate_func(<{$cate.ncsn}>);" class="btn btn-sm btn-danger"><i class="fa fa-times" aria-hidden="true"></i> <{$smarty.const._TAD_DEL}></a>
                                    <{/if}>
                                    <a href="page.php?op=modify_page_cate&ncsn=<{$ncsn|default:''}>" class="btn btn-sm btn-warning"><i class="fa fa-pencil" aria-hidden="true"></i> <{$smarty.const._TAD_EDIT}></a>
                                </div>
                            <{/if}>
                        </div>
                        <ul class="mod-cate-meta">
                            <li><{$smarty.const._MA_TADNEWS_CATE_COUNTER}><{$smarty.const._TAD_FOR}><{$cate.count}></li>
                            <li><{$smarty.const._MA_TADNEWS_CAN_READ_CATE_GROUP_S}><{$smarty.const._TAD_FOR}><{$cate.g_txt}></li>
                            <li><{$smarty.const._MA_TADNEWS_CAN_POST_CATE_GROUP_S}><{$smarty.const._TAD_FOR}><{$cate.gp_txt}></li>
                        </ul>
                    </div>
                <{/if}>

                <div class="d-grid gap-2">
                    <{if $now_op!="tad_news_cate_form" or $ncsn!=""}>
                        <a href="page.php?op=modify_page_cate" class="btn btn-primary">
                            <i class="fa fa-plus" aria-hidden="true"></i> <{$smarty.const._MA_TADNEWS_ADD_CATE}>
                        </a>
                    <{/if}>
                </div>
            </div>
        </div>

        <div class="col-md-9">
            <{if $now_op=="modify_page_cate"}>
                <{include file="$xoops_rootpath/modules/tadnews/templates/op_`$now_op`.tpl"}>
            <{elseif $page}>
                <div class="mod-page-header">
                    <{if $ncsn!=""}>
                        <h1 class="mod-page-title">
                            <{include file="$xoops_rootpath/modules/tadnews/templates/sub_cate_pic.tpl"}>
                            <a href="../page.php?ncsn=<{$cate.ncsn}>"><{$cate.nc_title|escape}></a>
                        </h1>
                        <{if $now_op!="tad_news_cate_form" and $ncsn}>
                            <div class="mod-header-actions">
                                <{if $cate.count > 0}>
                                    <span class="d-inline-block" title="<{$smarty.const._MA_TADNEWS_CATE_COUNTER}><{$smarty.const._TAD_FOR}><{$cate.count}>">
                                        <a href="javascript:void(0);" class="btn btn-danger disabled" aria-disabled="true" tabindex="-1"><i class="fa fa-times" aria-hidden="true"></i> <{$smarty.const._TAD_DEL}></a>
                                    </span>
                                <{else}>
                                    <a href="javascript:delete_tad_news_cate_func(<{$cate.ncsn}>);" class="btn btn-danger"><i class="fa fa-times" aria-hidden="true"></i> <{$smarty.const._TAD_DEL}></a>
                                <{/if}>
                                <form action="page.php" method="post" class="d-inline">
                                    <input type="hidden" name="op" value="change_kind">
                                    <input type="hidden" name="not_news" value="0">
                                    <input type="hidden" name="ncsn" value="<{$ncsn|default:''}>">
                                    <input type="hidden" name="XOOPS_TOKEN_REQUEST" value="<{$tadnews_token|default:''}>">
                                    <button type="submit" class="btn btn-success"><i class="fa fa-retweet" aria-hidden="true"></i> <{$smarty.const._MA_TADNEWS_CHANGE_TO_NEWS}></button>
                                </form>
                                <a href="page.php?op=modify_page_cate&ncsn=<{$ncsn|default:''}>" class="btn btn-warning"><i class="fa fa-pencil" aria-hidden="true"></i> <{$smarty.const._TAD_EDIT}></a>
                            </div>
                        <{/if}>
                    <{else}>
                        <h1 class="mod-page-title"><{$smarty.const._MA_TADNEWS_ALL_NEWS}></h1>
                    <{/if}>
                </div>

                <form action="page.php" method="post" role="form">
                    <div class="mod-table-wrap" tabindex="0" role="region" aria-label="<{$smarty.const._MA_TADNEWS_ALL_NEWS}>">
                        <table class="table table-hover mod-table">
                            <thead>
                                <tr>
                                    <th>
                                        <label class="form-check-label d-inline-flex align-items-center gap-2">
                                            <input class="form-check-input m-0" type="checkbox" id="clickAll">
                                            <span><{$smarty.const._MA_TADNEWS_NEWS_CATE}></span>
                                        </label>
                                    </th>
                                    <th><{$smarty.const._MA_TADNEWS_NEWS_TITLE}></th>
                                    <{if $show_admin_tool_title|default:false}>
                                        <th><{$smarty.const._MA_TADNEWS_CAN_READ_NEWS_GROUP}></th>
                                        <th><{$smarty.const._MA_TADNEWS_FUNCTION}></th>
                                    <{/if}>
                                </tr>
                            </thead>
                            <tbody id="sort">
                                <{foreach from=$page item=news}>
                                    <tr id="tr_<{$news.nsn}>">
                                        <td>
                                            <label class="form-check-label d-inline-flex align-items-center gap-2">
                                                <input name="nsn_arr[]" value="<{$news.nsn}>" type="checkbox" class="news form-check-input m-0">
                                                <a href="page.php?ncsn=<{$news.ncsn}>" title="<{$news.cate_name}>"><{$news.cate_name}></a>
                                            </label>
                                        </td>
                                        <td>
                                            <span class="badge mod-badge-primary rounded-pill me-1"><{$news.page_sort}></span>
                                            <{$news.prefix_tag}>
                                            <{if $news.need_sign|default:false}>
                                                <img src="<{$news.need_sign}>" alt="<{$news.news_title}>" style="margin:3px;">
                                            <{/if}>
                                            <{$news.enable_txt}>
                                            <{$news.today_pic}>
                                            <span class="mod-meta-muted me-1"><{$news.post_date}></span>
                                            <a href="<{$xoops_url}>/modules/tadnews/<{$news.link_page}>?nsn=<{$news.nsn}>" class="fw-semibold"><{$news.news_title}></a>
                                            <span class="mod-meta-muted"> (<a href="page.php?show_uid=<{$news.uid}>"><{$news.uid_name}></a> / <{$news.counter}>)</span> <{$news.passwd}>
                                        </td>
                                        <{if $news.show_admin_tool|default:false}>
                                            <td><{$news.g_txt}></td>
                                            <td class="mod-actions-cell">
                                                <a href="javascript:delete_tad_news_func(<{$news.nsn}>);" class="btn btn-sm btn-danger" id="del<{$news.nsn}>"><i class="fa fa-times" aria-hidden="true"></i> <{$smarty.const._TAD_DEL}></a>
                                                <a href="<{$xoops_url}>/modules/tadnews/post.php?op=tad_news_form&nsn=<{$news.nsn}>" class="btn btn-sm btn-warning" id="update<{$news.nsn}>"><i class="fa fa-pencil" aria-hidden="true"></i> <{$smarty.const._TAD_EDIT}></a>
                                            </td>
                                        <{/if}>
                                    </tr>
                                <{/foreach}>
                            </tbody>
                        </table>
                    </div>

                    <div class="my-4">
                        <{$bar|default:''}>
                    </div>

                    <div class="mod-panel" id="batch_tool" style="display: none;">
                        <div class="row g-3 align-items-center">
                            <div class="col-md-2">
                                <label class="form-check-label d-inline-flex align-items-center gap-2">
                                    <input type="radio" name="act" value="del_news" class="form-check-input m-0">
                                    <span><{$smarty.const._TAD_DEL}></span>
                                </label>
                            </div>
                            <div class="col-md-2">
                                <label class="form-check-label d-inline-flex align-items-center gap-2">
                                    <input type="radio" name="act" value="move_news" id="move" class="form-check-input m-0">
                                    <span><{$smarty.const._TADNEWS_MOVE_TO}></span>
                                </label>
                            </div>
                            <div class="col-md-5">
                                <select name="ncsn" class="form-select" onChange="check_one('move',false)"><{$options|default:''}></select>
                            </div>
                            <div class="col-md-3 text-md-end">
                                <input type="hidden" name="kind" value="news">
                                <input type="hidden" name="op" value="batch">
                                <{$XOOPS_TOKEN|default:''}>
                                <button type="submit" class="btn btn-primary"><i class="fa fa-floppy-disk" aria-hidden="true"></i> <{$smarty.const._TAD_SUBMIT}></button>
                            </div>
                        </div>
                    </div>
                </form>
            <{else}>
                <div class="mod-empty">
                    <h2 class="h5 mb-0"><{$smarty.const._MA_TADNEWS_NO_NEWS}></h2>
                </div>
            <{/if}>
        </div>
    </div>
</div>
