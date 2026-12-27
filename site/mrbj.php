<?php require_once __DIR__ . '/jn_core.php'; ?>
<?php setcookie("bj");
    $ref=isset($_SERVER["HTTP_REFERER"])?$_SERVER["HTTP_REFERER"]:"/tool.php"; Header("Location:".$ref)   ?>