<ul>
    <{if $xoops_isadmin|default:false}>
        <{foreach from=$admin_menu_var item=admin_menu}>
            <li>
                <a href="<{$admin_menu.url}>" target="<{$admin_menu.target}>">
                    <span class="<{if $admin_menu.icon|truncate:3:'':true=='fa-'}>fa <{/if}><{$admin_menu.icon}>"></span>
                    <{$admin_menu.title}>
                </a>
            </li>
        <{/foreach}>
    <{/if}>
    <li>
        <a href="<{$xoops_url}>/modules/tadtools/ajax_file.php?op=remove_json" title="重整畫面圖示" onclick="this.nextElementSibling.submit(); return false;">
            <i class="fa fa-refresh" aria-hidden="true"></i> 重取設定
        </a><form method="post" action="<{$xoops_url}>/modules/tadtools/ajax_file.php" hidden><input type="hidden" name="op" value="remove_json"><{if $xoops_isuser|default:false}><{securityToken}><{/if}></form>
    </li>
    <{foreach from=$user_menu_var item=user_menu}>
        <li>
            <a href="<{$user_menu.url}>" target="<{$user_menu.target}>">
                <span class="<{if $user_menu.icon|truncate:3:'':true=='fa-'}>fa <{/if}><{$user_menu.icon}>"></span>
                <{$user_menu.title}>
            </a>
        </li>
    <{/foreach}>
</ul>