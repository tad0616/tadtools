<h1 class="text-center"><{$lang_siteclosemsg|default:''}></h1>
<div class="p-4 p-md-5 mb-4 bg-light rounded-3">
    <form action="<{$xoops_url}>/user.php" method="post" role="form">
        <div class="row mb-3">
            <label class="col-md-2 col-form-label text-md-end">
                <{$smarty.const._TF_USER_S_ID}>
            </label>
            <div class="col-md-3">
                <input type="text" name="uname"  id="uname" placeholder="<{$smarty.const._TF_USER_ID}>"  class="form-control">
            </div>
            <label class="col-md-2 col-form-label text-md-end">
                <{$smarty.const._TF_USER_S_PASS}>
            </label>
            <div class="col-md-3">
            <input type="password" name="pass" id="pass" placeholder="<{$smarty.const._TF_USER_PASS}>" class="form-control">
            </div>

            <div class="col-md-2 d-grid gap-2">
                <{assign var="safe_redirect" value=$xoops_requesturi|default:''}>
                <{if $safe_redirect|strstr:'//'}>
                  <{assign var="safe_redirect" value=""}>
                <{/if}>
                <input type="hidden" name="xoops_redirect" value="<{$safe_redirect}>">
                <input type="hidden" name="rememberme" value="On">
                <input type="hidden" name="op" value="login">
                <input type="hidden" name="xoops_login" value="1">
                <button type="submit" class="btn btn-primary"><{$smarty.const._TF_USER_ENTER}></button>
            </div>
        </div>

    </form>
</div>