<div class="mod-tadnews-front">
    <{$toolbar|default:''}>
    <!--TadNews Start-->
    <{if $path|default:''}>
        <div class="mb-4">
            <{$path|default:''}>
        </div>
    <{/if}>

    <{include file="$xoops_rootpath/modules/tadnews/templates/op_`$now_op`.tpl"}>
</div>

<script type="text/javascript">
    $(document).ready(function(){
        $('[data-toggle="tooltip"]').tooltip();
        $('[data-bs-toggle="tooltip"]').tooltip();
    });
</script>
