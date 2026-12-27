<{if $auto_mainmenu|default:false}>
    <li>
        <a href="#">
            <{if $auto_mainmenu_icon|default:false}><span class="<{if $auto_mainmenu_icon|truncate:3:'':true=='fa-'}>fa <{/if}><{$auto_mainmenu_icon|default:''}>" aria-hidden="true"></span><{/if}>
            <{$smarty.const._THEME_MODULE0}>
        </a>
        <ul>
            <{foreach from=$main_menu_var item=menu}>
                <li><a href="<{$menu.url}>" target="<{$menu.target}>"><span class="<{if $menu.icon|truncate:3:'':true=='fa-'}>fa <{/if}><{$menu.icon}>" aria-hidden="true"></span> <{$menu.title}></a></li>
            <{/foreach}>
        </ul>
    </li>
<{/if}>