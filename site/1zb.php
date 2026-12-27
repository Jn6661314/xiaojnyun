<?php require_once __DIR__ . '/jn_core.php'; ?>
<?php 
error_reporting(0);
setrawcookie("gxzb","1",time()+3600*5200);
    $ref=isset($_SERVER["HTTP_REFERER"])?$_SERVER["HTTP_REFERER"]:"/tool.php"; Header("Location:".$ref)   ?>