<div class="container-fluid mod-tadnews-admin">
    <form action="tag.php" method="post" id="myForm" role="form">
        <div class="mod-table-wrap" tabindex="0" role="region" aria-label="<{$smarty.const._MA_TADNEWS_TAG_TITLE}>">
            <table class="table table-hover mod-table">
                <thead>
                    <tr>
                        <th><{$smarty.const._MA_TADNEWS_TAG_DEMO}></th>
                        <th><{$smarty.const._MA_TADNEWS_TAG_TITLE}></th>
                        <th><{$smarty.const._MA_TADNEWS_TAG_FONTCOLOR}></th>
                        <th><{$smarty.const._MA_TADNEWS_TAG_COLOR}></th>
                        <th><{$smarty.const._MA_TADNEWS_TAG_ENABLE}></th>
                        <th><{$smarty.const._MA_TADNEWS_TAG_FUNC}></th>
                    </tr>
                </thead>
                <tbody>
                    <{assign var="show_form" value=true}>
                    <{foreach from=$tagarr key=i item=tag}>
                        <{if $tag.mode=="edit"}>
                            <{assign var="show_form" value=false}>
                            <tr class="mod-row-edit">
                                <td><{$tag.prefix_tag}></td>
                                <td><input type="text" name="tag" value="<{$tag.tag}>" class="form-control"></td>
                                <td>
                                    <div class="input-group">
                                        <input type="text" name="font_color" class="form-control color-picker" value="<{$tag.font_color}>" id="font_color_<{$i}>" data-hex="true">
                                    </div>
                                </td>
                                <td>
                                    <div class="input-group">
                                        <input type="text" name="color" class="form-control color-picker" value="<{$tag.color}>" id="color_<{$i}>" data-hex="true">
                                    </div>
                                </td>
                                <td>
                                    <div class="form-check form-check-inline">
                                        <label class="form-check-label">
                                            <input class="form-check-input" type="radio" name="enable" value="1" <{if $tag.enable==1 || $tag.enable==''}>checked<{/if}>>
                                            <{$smarty.const._YES}>
                                        </label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <label class="form-check-label">
                                            <input class="form-check-input" type="radio" name="enable" value="0" <{if $tag.enable==0}>checked<{/if}>>
                                            <{$smarty.const._NO}>
                                        </label>
                                    </div>
                                </td>
                                <td class="mod-actions-cell">
                                    <input type="hidden" name="tag_sn" value="<{$tag_sn|default:''}>">
                                    <input type="hidden" name="op" value="update_tad_news_tags">
                                    <{$XOOPS_TOKEN|default:''}>
                                    <button class="btn btn-sm btn-primary" type="submit"><{$smarty.const._MA_TADNEWS_SAVE_CATE}></button>
                                </td>
                            </tr>
                        <{else}>
                            <tr>
                                <td><{$tag.prefix_tag}></td>
                                <td class="fw-semibold"><{$tag.tag}></td>
                                <td><code><{$tag.font_color}></code></td>
                                <td><code><{$tag.color}></code></td>
                                <td><{$tag.enable_txt}><span class="mod-meta-muted"><{$tag.amount}></span></td>
                                <td class="mod-actions-cell">
                                    <a href="tag.php?tag_sn=<{$tag.tag_sn}>" class="btn btn-sm btn-info"><i class="fa fa-pencil" aria-hidden="true"></i> <{$smarty.const._TAD_EDIT}></a>
                                    <{if $tag.enable|default:false}>
                                        <button type="submit" form="tag_stat_<{$tag.tag_sn}>" class="btn btn-sm btn-warning"><{$smarty.const._MA_TADNEWS_TAG_UNABLE}></button>
                                    <{else}>
                                        <button type="submit" form="tag_stat_<{$tag.tag_sn}>" class="btn btn-sm btn-success"><{$smarty.const._MA_TADNEWS_TAG_ABLE}></button>
                                    <{/if}>
                                    <{if !$tag.enable and $tag.tag_amount == 0}>
                                        <a href="javascript:delete_tag(<{$tag.tag_sn}>);" class="btn btn-sm btn-danger"><i class="fa fa-times" aria-hidden="true"></i> <{$smarty.const._TAD_DEL}></a>
                                    <{/if}>
                                </td>
                            </tr>
                        <{/if}>
                    <{/foreach}>
                    <{if $show_form}>
                        <tr class="mod-row-edit">
                            <td class="fw-semibold"><{$smarty.const._MA_TADNEWS_TAG_NEW}></td>
                            <td><input type="text" name="tag" value="<{$tag|default:''}>" class="form-control"></td>
                            <td>
                                <div class="input-group">
                                    <input type="text" name="font_color" class="form-control color-picker" value="<{$font_color|default:''}>" id="font_color" data-hex="true">
                                </div>
                            </td>
                            <td>
                                <div class="input-group">
                                    <input type="text" name="color" class="form-control color-picker" value="<{$color|default:''}>" id="color" data-hex="true">
                                </div>
                            </td>
                            <td>
                                <div class="form-check form-check-inline">
                                    <label class="form-check-label">
                                        <input class="form-check-input" type="radio" name="enable" value="1" <{if $enable!='0'}>checked<{/if}>>
                                        <{$smarty.const._YES}>
                                    </label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <label class="form-check-label">
                                        <input class="form-check-input" type="radio" name="enable" value="0" <{if $enable=='0'}>checked<{/if}>>
                                        <{$smarty.const._NO}>
                                    </label>
                                </div>
                            </td>
                            <td class="mod-actions-cell">
                                <input type="hidden" name="op" value="insert_tad_news_tags">
                                <{$XOOPS_TOKEN|default:''}>
                                <button class="btn btn-sm btn-primary" type="submit"><{$smarty.const._MA_TADNEWS_SAVE_CATE}></button>
                            </td>
                        </tr>
                    <{/if}>
                </tbody>
            </table>
        </div>
    </form>
    <{* 啟用／停用標籤的表單放在主表單外，避免巢狀 form；按鈕以 form 屬性指向這裡 *}>
    <{foreach from=$tagarr item=stat_tag}>
        <{if $stat_tag.mode!="edit"}>
            <form id="tag_stat_<{$stat_tag.tag_sn}>" action="tag.php" method="post">
                <input type="hidden" name="op" value="stat">
                <input type="hidden" name="enable" value="<{if $stat_tag.enable|default:false}>0<{else}>1<{/if}>">
                <input type="hidden" name="tag_sn" value="<{$stat_tag.tag_sn}>">
                <input type="hidden" name="XOOPS_TOKEN_REQUEST" value="<{$tadnews_token|default:''}>">
            </form>
        <{/if}>
    <{/foreach}>
</div>
