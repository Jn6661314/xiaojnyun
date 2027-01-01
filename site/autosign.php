<?php require_once __DIR__ . '/jn_core.php'; ?>
<?php ob_start(); ?>
<!doctype html>
<html lang="zh-cmn-Hans">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, shrink-to-fit=no"/>
    <meta name="renderer" content="webkit"/>
    <meta name="force-rendering" content="webkit"/>
    <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1"/>

    <!-- MDUI CSS -->
    <link rel="stylesheet" href="./themes/css/mdui.min.css"/>
    
  </head>
  <body>
   

    <!-- MDUI JavaScript -->
    <script src="./themes/js/mdui.min.js"></script>
  </body>
</html>
<div class="mdui-typo-display-2"><div class="mdui-center" style="width: 200px">
<?php
error_reporting(0);

$getCatJson=jn_fetch("https://floor.huluxia.com/user/info/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.2.0.4.2&versioncode=20141472&market_id=floor_web&_key=".$_COOKIE["ekey"]."&device_code=%5Bd%5D16485814-230d-424c-8af1-fda8f42d1e25&phone_brand_type=UN&user_id=".$_COOKIE["uid"]);
$catArray=array();  /* 老的 4.1.8 探活接口经常误报，登录态改用 jn_logged() 判 */
$cats = jn_logged() ? null : '未登录';
if($cats!=null){
echo '<script>window.alert("登录过期，请返回主页面重新登录");</script>';
}

/* 官方签到接口要求原生签名：纯网页没有签名库，逐个打只会全报参数异常 */
if (!jn_can_sign()) {
    echo '<div style="font-size:16px;line-height:1.8">官方签到接口现在必须带 App 原生签名（cat_id + time + sign），网页版算不出来。<br>请用「小Jn 葫芦侠 APK」打开本页点签到，或用官方 App 签到。<br><a href="/tool.php">返回面板</a></div>';
    exit;
}

/* 今天已经签过：别再一个一个板块打接口 */
if (jn_sign_already()) {
    echo '<div style="font-size:16px;line-height:1.8">今天已经签到过了，不用重复签。<br><a href="/tool.php">返回面板</a></div>';
    exit;
}
$getCatJson=jn_fetch("https://floor.huluxia.com/category/list/ANDROID/4.2.3?platform=2&gkey=000000&app_version=4.2.0.4.2&versioncode=20141472&market_id=floor_web&_key="."&phone_brand_type=OP&is_hidden=1");

$catArray=json_decode($getCatJson,true);
$cats=$catArray["categories"];
$cats[count($cats)+1]["categoryID"] = 15;	//葫芦山
$cats[count($cats)+1]["categoryID"] = 34;	//审核部
$cats[count($cats)+1]["categoryID"] = 94;	//三楼活动
$cats[count($cats)+1]["categoryID"] = 84;	//三楼精选
$cats[count($cats)+1]["categoryID"] = 69;	//优秀资源
$cats[count($cats)+1]["categoryID"] = 67;	//MC帖子
$cats[count($cats)+1]["categoryID"] = 68;	//资源审核

if($_GET["jn"]==null)
{
$catOid=0;
Header("Location:/autosign.php?jn=0");ob_end_flush();
}else{
    if($_GET["jn"]<count($cats))
    {
    $catOid=$_GET["jn"]+1;
    $cd=0.1*rand(5,12);
 echo'<meta http-equiv="refresh" content="'.$cd.';url=/autosign.php?jn='.$catOid.' "> ';

echo'<div class="mdui-spinner mdui-spinner-colorful"></div>';
 echo"正在高仿人类速度以随机速度签到<br>已签到:".$catOid."个<br>共:".count($cats)."个";
 $wl=100*$catOid/count($cats);
 echo <<<EOF
<div class="mdui-progress">
  <div class="mdui-progress-determinate" style="width:  $wl%;"></div>
</div>
EOF;
}else{
echo <<<EOF
<i class="mdui-icon material-icons">&#xe5ca;</i>
EOF;
echo"已全部签到完成<br>请不要理我后面那个破玩意说什么参数不能为空→";}
{
$cid=$cats[$catOid]["categoryID"];
/* 老实现用已废弃的旧盐，必然报「参数异常」；改用统一内核签到 */
$sr = jn_signin((int)$cid);
if (isset($sr['status']) && $sr['status'] == 1) { echo "<br>当前板块签到成功"; }
else { echo "<br>" . (isset($sr['msg']) && $sr['msg'] !== '' ? htmlspecialchars($sr['msg'], ENT_QUOTES, 'UTF-8') : '签到失败'); }

}
}
?>
