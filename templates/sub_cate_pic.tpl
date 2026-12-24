<{if $cate.cate_pic|default:false}>
    <img src="<{$cate_img_url|default:''}>/<{$cate.cate_pic}>" alt="<{$cate.nc_title|escape}>" title="<{$cate.nc_title|escape}>" class="cate_title_img" style="border-radius: 5px;">
<{else}>
    <img src="../images/no_cover.png" alt="<{$cate.nc_title|escape}>" title="<{$cate.nc_title|escape}>" class="cate_title_img">
<{/if}>