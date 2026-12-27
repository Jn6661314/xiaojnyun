<?php require_once __DIR__ . '/jn_core.php'; ?>
<?php
//屏蔽错误
ini_set("error_reporting","E_ALL & ~E_NOTICE");

    
    

 $filename='xiaojnroobots/'.'14839325.txt';
 $ex=file_exists($filename);//检测文件存在与否
if($ex==1)
{
$b=@file($filename); if(!is_array($b)) $b=array();
$c=count($b)/4;
$d=$c;

//关注
for($i=0;$i<$c;$i++)
{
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
echo"<br>关注成功!已关注";
echo$i+1;
echo"个";
$q=jn_fetch("https://floor.huluxia.com/friendship/follow/ANDROID/4.1.8?user_id=".$_GET["bq"]."&platform=2&gkey=000000&app_version=4.1.1.2.2&versioncode=318&market_id=tool_tencent&_key=".$key2."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e");


    

}}
?>
<br>注意!重复提交无效