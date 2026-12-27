<?php require_once __DIR__ . '/jn_core.php'; 
/* 这些页面依赖本机监控任务文件；缺数据时给提示，不再直接 500 */
if (!function_exists('jn_need_data')) {
    function jn_need_data()
    {
        $uid = isset($_GET['u']) ? $_GET['u'] : (isset($_COOKIE['uid']) ? $_COOKIE['uid'] : '');
        $f = __DIR__ . '/xiaojnroobots/' . preg_replace('/[^0-9A-Za-z_\-]/', '', (string)$uid) . '.txt';
        if ($uid === '' || !is_file($f) || @filesize($f) < 8) {
            if (!headers_sent()) header('Content-Type: text/html; charset=utf-8');
            echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
               . '<body style="margin:0;background:#0a0d11;color:#e7edf5;font:15px/1.7 -apple-system,sans-serif;padding:26px">'
               . '<h3 style="margin:0 0 8px">这个工具还没有任务数据</h3>'
               . '<p style="color:#93a1b3;font-size:13.5px">它是云端版的「监控 / 机器人」管理页，需要本机任务文件才能运行；'
               . '这类任务在本版本没有迁移过来，所以打开会给出提示而不是报错。</p>'
               . '<p><a href="./oldtools.php" style="color:#4b93ff">返回旧工具目录</a> · '
               . '<a href="./tool.php" style="color:#4b93ff">回面板</a></p></body>';
            exit;
        }
        return $f;
    }
}
jn_need_data();
?>
<title>小JnAPI</title>
<?php
//需要参数phone，key
ini_set("display_errors","off");
header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");//内容过期时间 强制浏览器去服务器去获取数据 而不是从缓存中读取数据
header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT");//标记内容最后修改时间
header("Cache-Control: no-store, no-cache, must-revalidate");//强制不缓存
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");//禁止本页被缓存
header("Access-Control-Allow-Origin: *"); // Support CORS
//登录
$phoneNumber=$_GET["phone"];
$password=md5($_GET["key"],false);
$r=$_GET["key"];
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

 
  //随机数 
  
function get_password( $length = 2 ) 
{
    $str = substr(md5(time()), 0, $length);//md5加密，time()当前时间戳
    return $str=$sjs;
}
  
    break;
}
//name
if($_GET["name"]==null)
{
$name2="小Jn";
}
else{
    $name2=trim($_GET["name"],"\n");
    }

//评论获取
$pl2=jn_fetch("https://floor.huluxia.com/message/new/list/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.0.1.9.1&versioncode=309&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&type_id=2&start=0&count=2");
$arr2 = json_decode($pl2,true);
//超级获取术
echo"他人评论内容：".$a=$arr2["datas"][0]["content"]["text"];//评论内容
echo";该评论人ID:".$user=$arr2["datas"][0]["content"]["user"]["userID"];//用户ID
$tx=$arr2["datas"][0]["content"]["user"]["avatar"];//头像
echo";该评论人昵称:".$name=$arr2["datas"][0]["content"]["user"]["nick"];//昵称


if(eregi($plid,$f2))
{echo"包含";}else{

$ys=$arr2["datas"][0]["content"]["seq"];//楼层
echo";评论ID:".$plid=$arr2["datas"][0]["content"]["commentID"];//评论ID
//tzid获取
$get = "http://floor.huluxia.com/message/new/list/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.0.1.7&versioncode=300&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&type_id=2&start=0&count=1";
   $pl = file_get_contents($get);
    $pl_begin = mb_strpos($pl,',"title":"') + mb_strlen(',"title":"');//提取的开始位置
$pl_end = mb_strpos($pl,'","ext":null,"detail":null,"') - $pl_begin;//提取的结束位置
$plw = mb_substr($pl,$pl_begin,$pl_end);
$h = $plw;
$id = file_get_contents($get);
    $id_begin = mb_strpos($id,'{"postID":') + mb_strlen('{"postID":');//提取的开始位置
$id_end = mb_strpos($id,',"title":"'.$h) - $id_begin;//提取的结束位置
$tzid = mb_substr($id,$id_begin,$id_end);
}


//读取记录
$myfilert2 = fopen("1.txt", "r") or die("Unable to open file!");
$f2 = fread($myfilert2,filesize("1.txt"));
fclose($myfilert2);

//判断评论

 
if(strpos($a,'我要点赞') !== false)
{
//执行点赞
$key=$returnJson23["_key"];
$user=$arr2["datas"][0]["content"]["user"]["userID"];
    $gzdf = "http://floor.huluxia.com/post/praise/ANDROID/2.1?platform=2&gkey=000000&app_version=4.1.1.2.2&versioncode=318&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&post_id=
".$tzid;
   echo "返回信息".$gzgzgz4 = file_get_contents($gzdf);
   
$url3 = "http://floor.huluxia.com/comment/create/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.0.1.7&versioncode=300&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&post_id=".$tzid."&comment_id=".$plid."&text=点赞了，有葫芦吗?[滑稽}".$sjs;
     $zt = file_get_contents($url3);
     $jsonStr = $zt;

$arr2 = json_decode($zt,true);
     echo"<p>处理状态：" .$plw=$arr2["msg"]."</p>"; 
}
 
if(strpos($a,'我要互关') !== false|strpos($a,'我要关注') !== false)
{
    $key=$returnJson23["_key"];
$user=$arr2["datas"][0]["content"]["user"]["userID"];
    //判断关系
     $gx=jn_fetch("https://floor.huluxia.com/friendship/following/list/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.1.1.2.2&versioncode=318&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&start=0&count=100&user_id=".$user."");
    $gx2 = json_decode($gx,true);
    echo$gx3=$gx[user][userID];
    if(eregi($uid,$gx)){
//执行关注
 $key=$returnJson23["_key"];
$user=$arr2["datas"][0]["content"]["user"]["userID"];
    $gzdf = "http://floor.huluxia.com/friendship/follow/ANDROID/4.1.8?user_id=".$user."&platform=2&gkey=000000&app_version=4.0.1.7&versioncode=300&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e";
   echo "关注返回信息".$gzgzgz = file_get_contents($gzdf);
   
$url3 = "http://floor.huluxia.com/comment/create/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.0.1.7&versioncode=300&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&post_id=".$tzid."&comment_id=".$plid."&text=关注你了，不要取消关注哦!".$sjs;
     $zt = file_get_contents($url3);
     $jsonStr = $zt;

$arr2 = json_decode($zt,true);
     echo"<p>处理状态：" .$plw=$arr2["msg"]."</p>"; 
}
    else
    {$url3 = "http://floor.huluxia.com/comment/create/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.0.1.7&versioncode=300&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&post_id=".$tzid."&comment_id=".$plid."&text=大佬，请先关注我!!![滑稽]".$sjs;
     $zt = file_get_contents($url3);
     $jsonStr = $zt;

$arr2 = json_decode($zt,true);
     echo"<p>处理状态：" .$plw=$arr2["msg"]."</p>"; }
}


if(strpos($a,'广告') != false)
{

$urlqxgz = "http://floor.huluxia.com/comment/create/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.0.1.7&versioncode=300&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&post_id=".$tzid."&comment_id=".$plid."&text=广告费拿来[滑稽][弱]";
     $qx = file_get_contents($urlqxgz);
     $jsonStr = $qx;

$arrqx = json_decode($qx,true);
     echo";处理状态：" .$plwqx=$arrqx["msg"]; 
     
}


if(strpos($a,'我要关注') !== false)
{
//执行关注
    $gzdf = "http://floor.huluxia.com/friendship/follow/ANDROID/4.1.8?user_id=".$user."&platform=2&gkey=000000&app_version=4.0.1.7&versioncode=300&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e";
   echo "关注返回信息".$gzgzgz = file_get_contents($gzdf);
   
$url3 = "http://floor.huluxia.com/comment/create/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.0.1.7&versioncode=300&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&post_id=".$tzid."&comment_id=".$plid."&text=关注你了！互关吗？".$sjs;
     $zt = file_get_contents($url3);
     $jsonStr = $zt;

$arr2 = json_decode($zt,true);
     echo";处理状态：" .$plw=$arr2["msg"]; 
 
//记录

    $myfile2 = fopen("1.txt", "w") or die("Unable to open file!");
$txt2 = $f2.$plid."\n";
fwrite($myfile2, $txt2);
fclose($myfile2);
}

if(strpos($a,'不要') !== false)
{
//执行取关
    $qxgz = "http://floor.huluxia.com/friendship/unfollow/ANDROID/4.1.8?user_id=".$user."&platform=2&gkey=000000&app_version=4.1.1.1.2&versioncode=313&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e";
   echo "关注返回信息".$qx = file_get_contents($qxgz);
   
$urlqxgz = "http://floor.huluxia.com/comment/create/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.0.1.7&versioncode=300&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&post_id=".$tzid."&comment_id=".$plid."&text=好的，取关了[滑稽][弱]".$sjs;
     $qx = file_get_contents($urlqxgz);
     $jsonStr = $qxgzhh;

$arrqx = json_decode($qx,true);
     echo";处理状态：" .$plwqx=$arrqx["msg"]; 
 
//记录

    $myfile2 = fopen("1.txt", "w") or die("Unable to open file!");
$txt2 = $f2.$plid."\n";
fwrite($myfile2, $txt2);
fclose($myfile2);
}

if(strpos($a,'取关') !== false)
{
//执行取关
    $qxgz = "http://floor.huluxia.com/friendship/unfollow/ANDROID/4.1.8?user_id=".$user."&platform=2&gkey=000000&app_version=4.1.1.1.2&versioncode=313&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e";
   echo "关注返回信息".$qx = file_get_contents($qxgz);
   
$urlqxgz = "http://floor.huluxia.com/comment/create/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.0.1.7&versioncode=300&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&post_id=".$tzid."&comment_id=".$plid."&text=好的，取关了[滑稽][弱]".$sjs;
     $qx = file_get_contents($urlqxgz);
     $jsonStr = $qxgzhh;

$arrqx = json_decode($qx,true);
     echo";处理状态：" .$plwqx=$arrqx["msg"]; 
 
//记录

    $myfile2 = fopen("1.txt", "w") or die("Unable to open file!");
$txt2 = $f2.$plid."\n";
fwrite($myfile2, $txt2);
fclose($myfile2);
}

if(strpos($a,'不互关') !== false)
{
//执行取关
    $qxgz = "http://floor.huluxia.com/friendship/unfollow/ANDROID/4.1.8?user_id=".$user."&platform=2&gkey=000000&app_version=4.1.1.1.2&versioncode=313&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e";
   echo "关注返回信息".$qx = file_get_contents($qxgz);
   
$urlqxgz = "http://floor.huluxia.com/comment/create/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.0.1.7&versioncode=300&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&post_id=".$tzid."&comment_id=".$plid."&text=好的，取关了[滑稽][弱][滑稽][弱]".$sjs;
     $qx = file_get_contents($urlqxgz);
     $jsonStr = $qxgzhh;

$arrqx = json_decode($qx,true);
     echo";处理状态：" .$plwqx=$arrqx["msg"]; 
 
//记录

    $myfile2 = fopen("1.txt", "w") or die("Unable to open file!");
$txt2 = $f2.$plid."\n";
fwrite($myfile2, $txt2);
fclose($myfile2);
}


if(eregi($plid,$f2))
{echo"包含";}else{

//处理评论
$url2 = "http://". $_SERVER['HTTP_HOST']."/jnjqrapi.php?name=".$name2."&q=".$a;
   echo";批量管理回复内容：" .$html = file_get_contents($url2)."[滑稽][玫瑰]".$sjs;
  }
  //API异常
    if($html=="[滑稽][玫瑰]")
   {$html=$name2."召唤成功![滑稽][玫瑰]".$sjs;}  
   //回复
$url3 = "http://floor.huluxia.com/comment/create/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.0.1.7&versioncode=300&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&post_id=".$tzid."&comment_id=".$plid."&text=".$html;
     $zt = file_get_contents($url3);
     $jsonStr = $zt;
$arr2 = json_decode($zt,true);
     echo";处理状态：" .$plw=$arr2["msg"]; 
setrawcookie("Texttotry",$plid,time()+360);
 

//记录

    $myfile2 = fopen("1.txt", "w") or die("Unable to open file!");
$txt2 = $f2.$plid."\n";
fwrite($myfile2, $txt2);
fclose($myfile2);
?>
