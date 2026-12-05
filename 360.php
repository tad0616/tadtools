<?php
use Xmf\Request;

require_once __DIR__ . '/tadtools_header.php';
require_once $GLOBALS['xoops']->path('/modules/system/include/functions.php');

// 關閉除錯訊息
header('HTTP/1.1 200 OK');
$xoopsLogger->activated = false;
$photo = Request::getString('photo');
// 輸出在 JavaScript 字串中，用 json_encode 跳脫（含 < > & ' "），避免跳出字串或 </script>
$photo_js = json_encode((string) $photo, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE HTML>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>A simple example</title>
    <link rel="stylesheet" href="/modules/tadtools/pannellum/pannellum.css">
    <script type="text/javascript" src="/modules/tadtools/pannellum/pannellum.js"></script>
    <style>
        html, body {
            height: 100%;
            margin: 0px;
        }

        #panorama {
          width: 100%;
          height: 100%;
        }
    </style>
</head>
<body>
<div id="panorama"></div>
<script>
pannellum.viewer('panorama', {
    "type": "equirectangular",
    "autoLoad":true,
    "panorama": <?php echo $photo_js; ?>,
    "compass":true
});
</script>

</body>
</html>
