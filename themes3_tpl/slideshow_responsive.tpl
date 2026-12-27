<{if $use_slide|default:false}>
  <div <{if $theme_kind|truncate:9:'':true=="bootstrap"}>class="row"<{/if}>>
    <div <{if $theme_kind|truncate:9:'':true=="bootstrap"}>class="col-sm-12"<{/if}> style="position:relative;<{if $theme_kind=="html"}>width:100%px;<{/if}> ">

    <{if $logo_img and $logo_position=="slide"}>
      <{include file="$xoops_rootpath/modules/tadtools/themes3_tpl/logo.tpl"}>
    <{/if}>

    <!-- 滑動圖 -->
    <{include file="$xoops_rootpath/modules/tadtools/themes_common/slider/tad_slide.tpl"}>
    </div>
  </div>
<{/if}>