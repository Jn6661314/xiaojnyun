<?php require_once __DIR__ . '/jn_core.php'; ?>
<?php
header("Location:/jkcz.php");
ini_set("error_reporting","E_ALL & ~E_NOTICE");
if($_COOKIE["phone"]==null)
{
 echo '<script>window.alert("未登录！");</script>';
 }
$phoneNumber=$_COOKIE["phone"];
$password=$_COOKIE["key"];
$r=$_COOKIE["key"];
$result=jn_fetch("https://floor.huluxia.com/account/login/ANDROID/4.2.6?device_code=1&account=".$phoneNumber."&login_type=2&password=".$password);
$returnJson=json_decode($result,true);
$msg=$returnJson["msg"];
$key=$returnJson["_key"];
$uid=$returnJson["user"]["userID"];

switch($msg)
{
  case "账号或密码错误":
    echo '<script>window.alert("账号或密码错误！");</script>';
    break;
  case "参数不合法":
    echo '<script>window.alert("参数不合法！");</script>';
    break;
  case "账号不存在":
    echo '<script>window.alert("账号不存在");</script>';
    break;
  case "":
    
    
 $filename='jk3/'.$uid.'.txt';
unlink($filename);




unlink($filename);
}
