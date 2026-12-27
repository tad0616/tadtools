<{if $auto_mainmenu|default:false}>
    <li role="none">
        <{include file="$xoops_rootpath/modules/tadtools/themes5_tpl/tadnav-submenu.tpl" sub_title=$smarty.const._THEME_MODULE0}>
        <ul class="tadnav-submenu" role="menu" aria-label="<{$smarty.const._THEME_MODULE0}> 子選單">
            <{foreach from=$main_menu_var item=menu}>
                <li role="none"><a href="<{$menu.url}>" target="<{$menu.target}>" role="menuitem"><span class="<{if $menu.icon|truncate:3:'':true=='fa-'}>fa <{/if}><{$menu.icon}>" aria-hidden="true"></span> <{$menu.title}></a></li>
            <{/foreach}>
        </ul>
    </li>
<{/if}>