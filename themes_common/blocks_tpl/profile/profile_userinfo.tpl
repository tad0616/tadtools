<{assign var="this_file" value="profile_userinfo.tpl"}>
<{assign var="bootstrap" value=$smarty.session.bootstrap|default:$session.bootstrap|default:5}>
<{include file="$xoops_rootpath/modules/tadtools/themes`$bootstrap`_tpl/blocks_tpl/profile/`$this_file`"}>