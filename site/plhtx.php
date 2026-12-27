<?php require_once __DIR__ . '/jn_core.php'; ?>
<?php

//屏蔽错误
ini_set("error_reporting","E_ALL & ~E_NOTICE");
//批量管理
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
    
    

 $filename='xiaojnroobots/'.$uid.'.txt';
 $ex=file_exists($filename);//检测文件存在与否
if($ex==1)
{
$b=@file($filename); if(!is_array($b)) $b=array();
$c=count($b)/4;
$d=$c;

//关注
$i=$_GET["id"];
if ($i==null) {
    $i=1;
}
$phone=$b[1+$i*4];
$n=substr($phone,0,strlen($phone)-1); 
$keyj=$b[4*$i+2];
$keyx = substr($keyj,0,strlen($keyj)-1); 
//关注代码
$phoneNumber=$n;
$password=md5($keyx);
$result=jn_fetch("https://floor.huluxia.com/account/login/ANDROID/4.2.6?device_code=1&account=".$phoneNumber."&login_type=2&password=".$password);
$returnJson=json_decode($result,true);
$msg=$returnJson["msg"];
$key2=$returnJson["_key"];

$q=jn_fetch("https://floor.huluxia.com/user/info/update/ANDROID/4.2.2?platform=2&gkey=000000&app_version=4.1.1.6.1&versioncode=334&market_id=tool_tencent&_key=".$key2."&device_code=%5Bd%5Df6ec92f3-e2e4-43bc-a7f6-53677fe4d1a9&phone_brand_type=HW&images=".$_GET["bq"]."");


    echo"<br>已换头像成功:".$i."个，共:".$c."个";
    $b=$i+1;
$urltz="plhtx.php?id=".$b."&bq=".$_GET["bq"];
if($i<$c){
echo
<<<EOF
<br><br>PS:请耐心等待，换头像比较慢是因为要审核才生效!
<script type="text/javascript">

　　setTimeout("window.location.href='$urltz'",2000);

</script><a href="/">若卡住可点此刷新</a>
EOF;
}else {
    echo"<br>换头像完成，欢迎下次使用";
}
}}