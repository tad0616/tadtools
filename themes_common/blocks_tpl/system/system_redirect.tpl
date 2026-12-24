<!DOCTYPE html>
<html lang="<{$xoops_langcode|default:''}>">
  <head>
    <meta http-equiv="Refresh" content="<{$time|default:''}>; url=<{$url|default:''|escape:'html'}>"/>
    <{assign var="theme_name" value=$xoTheme->folderName}>
    <{include file="$xoops_rootpath/modules/tadtools/themes_common/meta.tpl"}>
    <!-- 網站的標題及標語 -->
    <title><{$xoops_sitename|default:''}> - <{$xoops_pagetitle|default:''}></title>

    <script src="<{$xoops_url}>/modules/tadtools/sweet-alert/sweetalert2.all.min.js"></script>
    <link rel="stylesheet" href="<{$xoops_url}>/modules/tadtools/sweet-alert/sweetalert2.min.css">
  </head>

  <body>
    <main>
      <div role="alert" aria-live="assertive">
        <p><{$message|default:''|escape:'html'}></p>
      </div>
      <p><a href="<{$url|default:''|escape:'html'}>">繼續</a></p>
    </main>
    <script>
      Swal.fire({
        position: 'top-center',
        icon: 'info',
        title: <{$message|default:''|json_encode}>,
        showConfirmButton: false,
        timer: 3000
      })
    </script>
  </body>
</html>
