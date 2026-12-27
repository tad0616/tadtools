<{if $submenu|default:false}>
    <ul>
        <{foreach from=$submenu item=sub}>
            <li>
                <a href="<{if $sub.url!=''}><{if $sub.target=='popup'}>javascript:tad_themes_popup('<{$sub.url}>');<{else}><{$sub.url}><{/if}><{else}>#<{/if}>" <{if $sub.url!='' && $sub.target!='popup'}>target="<{$sub.target}>" <{if $sub.target=='_blank'}>title="另開新視窗<{if ($sub.url|regex_replace:'/\.pdf$/':'' != $sub.url)}>(PDF格式)<{/if}>"<{/if}><{/if}>><{if $sub.img|default:false}><img src="<{$sub.img}>" alt=""><{elseif $sub.icon|default:'' && !$sub.icon|is_array}><i class="<{if $sub.icon|truncate:3:'':true=='fa-' && $sub.icon|truncate:8:'':true!='fa-solid'}>fa <{/if}><{$sub.icon}>" aria-hidden="true"></i><{/if}> <{$sub.title}></a>
                <{if $sub.submenu|default:false}>
                    <{assign var="submenu" value=$sub.submenu}>
                    <{include file="$xoops_rootpath/modules/tadtools/themes5_tpl/menu_sub.tpl"}>
                <{/if}>
            </li>
        <{/foreach}>
    </ul>
<{/if}>