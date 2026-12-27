<{if $auto_mainmenu|default:false}>
    <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle"  href="index.php">
            <{if $auto_mainmenu_icon|default:false}><span class="<{if $auto_mainmenu_icon|truncate:3:'':true=='fa-'}>fa <{/if}><{$auto_mainmenu_icon|default:''}>"></span><{/if}>
            <{$smarty.const._THEME_MODULE0}>
        </a>
        <ul class="dropdown-menu">
            <{foreach from=$main_menu_var item=menu}>
                <li><a href="<{$menu.url}>" class="dropdown-item" target="<{$menu.target}>"><span class="<{if $menu.icon|truncate:3:'':true=='fa-'}>fa <{/if}><{$menu.icon}>"></span> <{$menu.title}></a></li>
            <{/foreach}>
        </ul>
    </li>
<{/if}>