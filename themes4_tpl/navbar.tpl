<{if $navbar_pos!="not-use"}>

    <script>
        function tad_themes_popup(URL) {
            $.colorbox({iframe:true, width:"80%", height:"90%",href : URL});
        }
    </script>

    <!-- Navbar -->
    <nav id="main-nav" class="navbar navbar-light navbar-expand-lg navbar-custom <{$navbar_pos|default:''}>" aria-label="<{$smarty.const._TAD_O_NAV_ZONE|default:'導覽工具列'}>">
        <{if $show_sitename !='2' }>
            <{if $navlogo_img|default:false}>
                <a class="navbar-brand" href="<{$xoops_url}>/index.php"><img src="<{$navlogo_img|default:''}>" alt="<{$xoops_sitename|default:''}>" class="img-fluid"></a>
            <{elseif $show_sitename=='1'}>
                <a class="navbar-brand" href="<{$xoops_url}>/index.php" style="color:<{$navbar_color|default:''}>"><{$xoops_sitename|default:''}></a>
            <{/if}>
        <{/if}>

        <button class="navbar-toggler custom-toggler" type="button" data-toggle="collapse" data-target="#navbarNavDropdown" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNavDropdown">
            <a accesskey="U" href="#main-nav" id="xoops_theme_nav_key" class="sr-only-focusable" aria-label="跳到導覽工具列">:::</a>

            <!-- Left nav -->
            <ul id="main-menu" class="nav navbar-nav mr-auto">

                <{if $show_sitename==0 or $show_sitename==''}>
                    <li><a class="nav-link" href="<{$xoops_url}>/index.php"><i class="fa fa-home" aria-hidden="true"></i> <{$smarty.const._TAD_HOME}></a></li>
                <{/if}>
                <{include file="$xoops_rootpath/modules/tadtools/themes4_tpl/menu_main.tpl"}>
                <{if "$xoops_rootpath/uploads/docs_top_menu_b4.tpl"|file_exists}>
                    <{include file="$xoops_rootpath/uploads/docs_top_menu_b4.tpl"}>
                <{/if}>

                <li class="nav-item">
                    <a class="nav-link" href="<{$xoops_url}>/modules/tadtools/ajax_file.php?op=remove_json" title="重取設定" onclick="this.nextElementSibling.submit(); return false;"><i class="fa fa-refresh" title="重整畫面圖示"></i><span class="sr-only visually-hidden">重新取得佈景設定</span>
                    </a><form method="post" action="<{$xoops_url}>/modules/tadtools/ajax_file.php" hidden><input type="hidden" name="op" value="remove_json"><{if $xoops_isuser|default:false}><{securityToken}><{/if}></form>
                </li>

                <{include file="$xoops_rootpath/modules/tadtools/themes4_tpl/menu_my.tpl"}>
            </ul>

            <!-- Right nav -->
            <ul class="nav navbar-nav">
                <{if $xoops_isadmin|default:false}>
                    <li class="nav-item">
                        <a class="nav-link" href="<{$xoops_url}>/modules/tad_themes/admin/dropdown.php" title="<{$smarty.const._TAD_MENU_CONFIG}>"><i class="fa fa-plus-circle"></i><span class="sr-only visually-hidden"><{$smarty.const._TAD_MENU_CONFIG}></span></a>
                    </li>
                    <{if $xoops_dirname=="" || $xoops_dirname=="system" || $xoops_dirname|truncate:3:'':true=="kw_" || !$tad_module_hasadmin|default:true}>
                        <li class="nav-item">
                            <a class="nav-link" href="<{$xoops_url}>/admin.php" title="<{$smarty.const._TF_MODULE_CONFIG}>"><span class="fa fa-wrench"></span></a>
                        </li>
                    <{else}>
                        <li class="nav-item">
                            <a class="nav-link" href="<{$xoops_url}>/modules/<{$xoops_dirname|default:''}>/admin/index.php" title="<{$smarty.const._TF_MODULE_CONFIG}>"><span class="fa fa-wrench"></span></a>
                        </li>
                    <{/if}>
                <{/if}>

                <{if $xoops_isuser|default:false}>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" title="<{$smarty.const._TF_USER_WELCOME}>">
                            <{$smarty.const._TF_USER_WELCOME}><{$xoops_name|default:''}>
                        </a>
                        <{include file="$xoops_rootpath/modules/tadtools/themes4_tpl/menu_user.tpl"}>
                    </li>
                <{elseif $openid_login!="3"}>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle">
                        <{if $login_text|default:false}><{$login_text|default:''}><{else}>
                        <{$smarty.const._TF_USER_ENTER}><{/if}>
                        </a>
                        <{include file="$xoops_rootpath/modules/tadtools/themes4_tpl/menu_login.tpl"}>
                    </li>
                <{/if}>
            </ul>
        </div>
    </nav>

    <{if $use_pin|default:false}>
        <script type="text/javascript" src="<{$xoops_url}>/modules/tadtools/jquery.sticky/jquery.sticky.js"></script>
        <script type="text/javascript">
        $(document).ready(function(){
            $("#nav-container").sticky({topSpacing:0 , zIndex: 100});
        });
        </script>
    <{/if}>
<{/if}>
