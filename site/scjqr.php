<?php require_once __DIR__ . '/jn_core.php'; ?>
<?php
header("Location:/jqrcz.php");
ini_set("error_reporting","E_ALL & ~E_NOTICE");
$getCatJson=jn_fetch("https://floor.huluxia.com/user/info/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.2.0.4.2&versioncode=20141472&market_id=floor_web&_key=".$_COOKIE["ekey"]."&device_code=%5Bd%5D16485814-230d-424c-8af1-fda8f42d1e25&phone_brand_type=UN&user_id=".$_COOKIE["uid"]);
$catArray=array();  /* 老的 4.1.8 探活接口经常误报，登录态改用 jn_logged() 判 */
$cats = jn_logged() ? null : '未登录';
if($cats==null){
$uid=$_COOKIE["uid"];
 $filename='xiaojnroobots/'.$uid.'.txt';
unlink($filename);
}