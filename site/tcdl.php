<?php require_once __DIR__ . '/jn_core.php'; ?>
<?php 
error_reporting(0);
setcookie("key");
setcookie("uid");
setcookie("phone");
setcookie("name");
$ref=isset($_SERVER["HTTP_REFERER"])?$_SERVER["HTTP_REFERER"]:"/tool.php"; Header("Location:".$ref)   ?>