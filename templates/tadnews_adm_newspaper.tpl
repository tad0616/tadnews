<div class="container-fluid mod-tadnews-admin">

    <{if $op=="creat_newspaper" or $op=="modify"}>
        <div class="mod-page-header">
            <h1 class="mod-page-title"><{$smarty.const._MA_TADNEWS_NP_STEP1}></h1>
        </div>

        <form action="newspaper.php" method="post" id="myForm" role="form">
            <div class="mod-panel">
                <div class="mb-3">
                    <label for="themes" class="form-label fw-semibold">
                        <{$smarty.const._MA_TADNEWS_NP_THEMES}>
                    </label>
                    <div><{$nps_theme|default:''}></div>
                </div>

                <div class="mb-3">
                    <label for="title" class="form-label fw-semibold"><{$smarty.const._MA_TADNEWS_NP_TITLE}></label>
                    <input type="text" name="title" id="title" value="<{$np_title|default:''}>" class="form-control">
                </div>

                <div class="mb-3">
                    <label for="head" class="form-label fw-semibold"><{$smarty.const._MA_TADNEWS_NP_CONTENT_HEAD}></label>
                    <{$head_editor|default:''}>
                    <div class="mod-hint"><{$smarty.const._MA_TADNEWS_NP_CONTENT_HEAD_DESC}></div>
                </div>

                <div class="mb-0">
                    <label for="foot" class="form-label fw-semibold"><{$smarty.const._MA_TADNEWS_NP_CONTENT_FOOT}></label>
                    <{$foot_editor|default:''}>
                    <div class="mod-hint"><{$smarty.const._MA_TADNEWS_NP_CONTENT_FOOT_DESC}></div>
                </div>
            </div>

            <div class="text-center mt-3">
                <{$hidden|default:''}>
                <input type="hidden" name="op" value="save_newspaper_set">
                <{$XOOPS_TOKEN|default:''}>
                <button type="submit" class="btn btn-primary"><{$smarty.const._TADNEWS_NP_SUBMIT}></button>
            </div>
        </form>
    <{elseif $op=="add_newspaper"}>
        <div class="mod-page-header">
            <h1 class="mod-page-title"><{$smarty.const._MA_TADNEWS_NP_STEP2}></h1>
        </div>
        <form action="newspaper.php" method="post" id="myForm" role="form">
            <div class="mod-hint mb-3">
                <{$newspaper_set_title|default:''}>
            </div>

            <div class="mod-panel">
                <{$tmt_box|default:''}>
            </div>

            <div class="text-center mt-3">
                <{$XOOPS_TOKEN|default:''}>
                <button type="submit" class="btn btn-primary"><{$smarty.const._TADNEWS_NP_SUBMIT}></button>
            </div>
        </form>
    <{elseif $op=="edit_newspaper"}>
        <div class="mod-page-header">
            <h1 class="mod-page-title"><{$smarty.const._MA_TADNEWS_NP_STEP3}></h1>
        </div>
        <form action="newspaper.php" method="post" id="myForm" role="form">
            <div class="mod-panel">
                <div class="row mb-3">
                    <label for="np_title" class="col-md-2 col-form-label text-md-end fw-semibold">
                        <{$smarty.const._MA_TADNEWS_NP_SUB_TITLE}>
                    </label>
                    <div class="col-md-10">
                        <input type="text" id="np_title" name="np_title" class="form-control" value="<{$np_title|default:''}>">
                    </div>
                </div>

                <div class="mb-0">
                    <{$editor|default:''}>
                </div>
            </div>

            <div class="text-center mt-3">
                <input type="hidden" name="npsn" value="<{$npsn|default:''}>">
                <input type="hidden" name="op" value="save_all">
                <{$XOOPS_TOKEN|default:''}>
                <button type="submit" class="btn btn-primary"><{$smarty.const._TADNEWS_SUBMIT}></button>
            </div>
        </form>
    <{elseif $op=="sendmail"}>
        <div class="mod-page-header">
            <h1 class="mod-page-title"><{$smarty.const._MA_TADNEWS_NP_STEP4}></h1>
        </div>

        <div class="mod-hint mb-3">
            <{$total|default:''}>
        </div>

        <{if $log|default:false}>
            <form action="newspaper.php" method="post" id="myForm" role="form">
                <div class="mod-table-wrap mb-3" tabindex="0" role="region" aria-label="<{$smarty.const._MA_TADNEWS_NP_STEP4}>">
                    <table class="table table-hover mod-table">
                        <tbody>
                            <{assign var="i" value=0}>
                            <{foreach from=$log item=data}>
                                <{if !$i}><tr><{/if}>
                                <td>
                                    <label class="form-check-label d-inline-flex align-items-center gap-2">
                                        <{$data.checkbox}><{$data.email}>
                                    </label>
                                </td>
                                <td><{$data.data}></td>
                                <{assign var="i" value=$i+1}>
                                <{if $i == 2}></tr><{assign var="i" value=0}><{/if}>
                            <{/foreach}>
                            <{if $i == 1}><td colspan="2"></td></tr><{/if}>
                        </tbody>
                    </table>
                </div>
                <input type="hidden" name="op" value="send_now">
                <input type="hidden" name="npsn" value="<{$npsn|default:''}>">
                <div class="text-center mb-4">
                    <{$XOOPS_TOKEN|default:''}>
                    <button type="submit" class="btn btn-primary"><{$smarty.const._MA_TADNEWS_SEND_NOW}></button>
                </div>
            </form>
        <{else}>
            <div class="alert alert-danger">
                <{$no_email|default:''}>
            </div>
        <{/if}>
        <iframe title="newspaper preview" src="newspaper.php?op=preview&npsn=<{$npsn|default:''}>" style="width: 100%; height: 480px; border: 1px solid var(--mod-border); border-radius: 0.5rem;"><{$np_content|default:''}></iframe>
    <{elseif $op=="newspaper_email"}>
        <div class="mod-page-header">
            <h1 class="mod-page-title"><{$title|default:''}><{$smarty.const._MA_TADNEWS_NP_EMAIL}></h1>
            <div class="mod-header-actions">
                <a href="newspaper.php?nps_sn=<{$nps_sn|default:''}>" class="btn btn-info"><{$back|default:''}></a>
            </div>
        </div>

        <{if $log|default:false}>
            <div class="text-center mb-3">
                <{$bar|default:''}>
            </div>
            <div class="mod-table-wrap mb-3" tabindex="0" role="region" aria-label="<{$smarty.const._MA_TADNEWS_NP_EMAIL}>">
                <table class="table table-hover mod-table">
                    <tbody>
                        <{assign var="i" value=0}>
                        <{foreach from=$log item=data}>
                            <{if !$i}><tr><{/if}>
                            <{if $data.edit|default:false}>
                                <td colspan="5">
                                    <form action="newspaper.php" method="post" class="d-flex flex-wrap gap-2 align-items-center">
                                        <input type="text" name="new_email" value="<{$data.email}>" class="form-control flex-grow-1" style="max-width: 24rem;">
                                        <input type="hidden" name="old_email" value="<{$data.email}>">
                                        <input type="hidden" name="op" value="update_email">
                                        <input type="hidden" name="nps_sn" value="<{$nps_sn|default:''}>">
                                        <input type="hidden" name="g2p" value="<{$g2p|default:''}>">
                                        <{$XOOPS_TOKEN|default:''}>
                                        <button type="submit" class="btn btn-sm btn-primary"><{$smarty.const._MA_TADNEWS_SAVE_CATE}></button>
                                    </form>
                                </td>
                            <{else}>
                                <td><{$data.email}></td>
                                <td>
                                    <{if $data.ok=="ok"}>
                                        <span class="badge mod-badge-ok"><{$data.ok}></span>
                                    <{else}>
                                        <span class="badge mod-badge-err"><{$data.ok}></span>
                                    <{/if}>
                                </td>
                                <td class="mod-meta-muted"><{$data.order_date}></td>
                                <td class="mod-actions-cell">
                                    <a href="newspaper.php?op=newspaper_email&nps_sn=<{$nps_sn|default:''}>&memail=<{$data.email}>&g2p=<{$g2p|default:''}>" class="btn btn-sm btn-warning"><i class="fa fa-pencil" aria-hidden="true"></i> <{$smarty.const._TAD_EDIT}></a>
                                    <a href="javascript:delete_tad_news_email_func('<{$data.email}>');" class="btn btn-sm btn-danger"><i class="fa fa-times" aria-hidden="true"></i> <{$smarty.const._TAD_DEL}></a>
                                </td>
                                <td><{$data.data}></td>
                            <{/if}>
                            <{assign var="i" value=$i+1}>
                            <{if $i == 2}></tr><{assign var="i" value=0}><{/if}>
                        <{/foreach}>
                        <{if $i == 1}><td colspan="5"></td></tr><{/if}>
                    </tbody>
                </table>
            </div>
            <div class="text-center mb-3">
                <{$bar|default:''}>
            </div>
        <{/if}>

        <div class="mod-panel">
            <form action="newspaper.php" method="post">
                <textarea name="email_import" class="form-control mb-3" rows="3" placeholder="<{$smarty.const._MA_TADNEWS_NP_EMAIL_IMPORT}>"></textarea>
                <input type="hidden" name="nps_sn" value="<{$nps_sn|default:''}>">
                <input type="hidden" name="op" value="email_import">
                <div class="text-center">
                    <{$XOOPS_TOKEN|default:''}>
                    <button type="submit" class="btn btn-primary"><{$smarty.const._MA_TADNEWS_NP_EMAIL_IMPORT}></button>
                </div>
            </form>
        </div>
    <{elseif $op=="sendmail_log"}>
        <div class="mod-page-header">
            <h1 class="mod-page-title"><{$title|default:''}></h1>
            <div class="mod-header-actions">
                <a href="newspaper.php?nps_sn=<{$nps_sn|default:''}>" class="btn btn-info"><{$back|default:''}></a>
            </div>
        </div>

        <{if $empty|default:false}>
            <div class="mod-empty">
                <{$smarty.const._MA_TADNEWS_EMPTY_LOG}>
            </div>
        <{else}>
            <div class="mod-table-wrap" tabindex="0" role="region" aria-label="<{$title|default:''}>">
                <table class="table table-hover mod-table">
                    <tbody>
                        <{assign var="i" value=0}>
                        <{foreach from=$log item=data}>
                            <{if !$i}><tr><{/if}>
                            <td><{$data.email}></td>
                            <td class="mod-meta-muted"><{$data.send_time}></td>
                            <td><span class="badge mod-badge-primary"><{$data.log}></span></td>
                            <{assign var="i" value=$i+1}>
                            <{if $i == 2}></tr><{assign var="i" value=0}><{/if}>
                        <{/foreach}>
                        <{if $i == 1}><td colspan="3"></td></tr><{/if}>
                    </tbody>
                </table>
            </div>
        <{/if}>
    <{else}>
        <div class="mod-page-header">
            <h1 class="mod-page-title"><{$smarty.const._MA_TADNEWS_NP_LIST}></h1>
        </div>

        <div class="mod-panel">
            <div class="row g-3 align-items-center">
                <div class="col-md-5">
                    <select name="nps_sn" id="nps_sn" class="form-select" onChange="window.location.href='newspaper.php?nps_sn='+this.value">
                        <option value=""><{$smarty.const._MA_TADNEWS_NP_OPTION}></option>
                        <{$option|default:''}>
                    </select>
                </div>
                <div class="col-md-7 d-flex flex-wrap gap-2">
                    <{$create_btn|default:''}>
                    <{$del_btn|default:''}>
                    <{$edit_btn|default:''}>
                </div>
            </div>
        </div>

        <{if $nps_sn|default:false}>
            <div class="mod-table-wrap" tabindex="0" role="region" aria-label="<{$smarty.const._MA_TADNEWS_NP_LIST}>">
                <table class="table table-hover mod-table"
                       data-toggle="table"
                       data-pagination="true"
                       data-page-size="20"
                       data-page-list="[10, 20, 50, 100, All]"
                       data-search="true"
                       data-mobile-responsive="true"
                       data-sticky-header="true">
                    <thead>
                        <tr>
                            <th data-sortable="true"><{$smarty.const._MA_TADNEWS_NP_TITLE}></th>
                            <th data-sortable="true"><{$smarty.const._MA_TADNEWS_NP_DATE}></th>
                            <th data-sortable="false" class="text-center"><{$smarty.const._MA_TADNEWS_FUNCTION}></th>
                        </tr>
                    </thead>
                    <tbody>
                        <{foreach item=np from=$newspaper}>
                            <tr>
                                <td>
                                    <a href="../newspaper.php?op=preview&npsn=<{$np.allnpsn}>" target="_blank" class="fw-semibold"><{$np.title}><{$np.number}></a>
                                </td>
                                <td class="mod-meta-muted"><{$np.np_date}></td>
                                <td class="mod-actions-cell text-center">
                                    <a href="newspaper.php?op=edit_newspaper&npsn=<{$np.allnpsn}>" class="btn btn-sm btn-warning"><i class="fa fa-pencil" aria-hidden="true"></i> <{$smarty.const._TAD_EDIT}></a>
                                    <a href="javascript:delete_tad_newspaper(<{$np.allnpsn}>);" class="btn btn-sm btn-danger"><i class="fa fa-times" aria-hidden="true"></i> <{$smarty.const._TAD_DEL}></a>
                                    <a href="newspaper.php?op=sendmail_log&npsn=<{$np.allnpsn}>" class="btn btn-sm btn-info"><i class="fa fa-eye" aria-hidden="true"></i> <{$smarty.const._MA_TADNEWS_SEND_LOG}></a>
                                    <a href="newspaper.php?op=sendmail&npsn=<{$np.allnpsn}>" class="btn btn-sm btn-primary"><i class="fa fa-paper-plane" aria-hidden="true"></i> <{$smarty.const._MA_TADNEWS_SEND_NOW}></a>
                                </td>
                            </tr>
                        <{/foreach}>
                    </tbody>
                </table>
            </div>
        <{/if}>
    <{/if}>
</div>
