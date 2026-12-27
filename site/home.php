<?php require_once __DIR__ . '/jn_core.php'; ?>
<?php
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
    echo '账号或密码错误！';
    break;
  case "参数不合法":
    echo '参数不合法！';
    break;
  case "账号不存在":
    echo '账号不存在';
    break;
  case "":
 
     
 $userMsg=jn_fetch("https://floor.huluxia.com/user/info/ANDROID/4.1.8?_key=".$key."&user_id=".$uid);
$user=json_decode($userMsg,true);
$name=$user["nick"];
$userMsg=jn_fetch("https://floor.huluxia.com/user/info/ANDROID/4.1.8?_key=".$key."&user_id=".$uid);
$user=json_decode($userMsg,true);

$tp=$user["avatar"];
echo
<<<EOF
【 $name 】
[ $uid ]
# $tp &

EOF;
   
   
        
   
   
    break;
}
?>