<{foreach from=$menu_var item=m1}>
    <li>
        <a href="<{if $m1.url!=''}><{if $m1.target=='popup'}>javascript:tad_themes_popup('<{$m1.url}>');<{else}><{$m1.url}><{/if}><{else}>#<{/if}>" <{if $m1.url!='' && $m1.target!='popup'}>target="<{$m1.target}>" <{if $m1.target=='_blank'}>title="另開新視窗<{if ($m1.url|regex_replace:'/\.pdf$/':'' != $m1.url)}>(PDF格式)<{/if}>"<{/if}><{/if}>><{if $m1.img|default:false}><img src="<{$m1.img}>" alt=""><{elseif $m1.icon}><i class="<{if $m1.icon|truncate:3:'':true=='fa-'}>fa <{/if}><{$m1.icon}>" aria-hidden="true"></i><{/if}> <{$m1.title}></a>
        <{if $m1.submenu|default:false}>
            <{assign var="submenu" value=$m1.submenu}>
            <{include file="$xoops_rootpath/modules/tadtools/themes5_tpl/menu_sub.tpl"}>
        <{/if}>
    </li>
<{/foreach}>