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
<?php
header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");//内容过期时间 强制浏览器去服务器去获取数据 而不是从缓存中读取数据
header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT");//标记内容最后修改时间
header("Cache-Control: no-store, no-cache, must-revalidate");//强制不缓存
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");//禁止本页被缓存
header("Access-Control-Allow-Origin: *"); // Support CORS

//需要参数phone，key
ini_set("display_errors","off");

     $filename2='jkkey/'.$_GET["u"].'.txt';

$b2=file_get_contents($filename2);

if($b2==$_GET['jkkey']|$b2==null)
{
 $filename='xiaojnroobots/'.$_GET["u"].'.txt';

$b=@file($filename); if(!is_array($b)) $b=array();
$c=count($b)/4;
$d=$c;
$i=$_GET["id"];

echo "<br>批量管理名字:".$name=$b[4*$i];

$str = $b[1+$i*4];;
 $phone=trim($str,"\n");
$key333=$b[4*$i+2];
 $keyj=trim($key333,"\n");
echo"功能:".$gn=$b[4*$i+3];

//登录
$phoneNumber2=$phone;
$password2=md5($keyj,false);
$result23=jn_fetch("https://floor.huluxia.com/account/login/ANDROID/4.2.6?device_code=1&account=".$phoneNumber2."&login_type=2&password=".$password2);
$returnJson23=json_decode($result23,true);
$msg23=$returnJson23["msg"];
$key=$returnJson23["_key"];
$uid=$returnJson23["user"]["userID"];

switch($msg23)
{
  case "账号或密码错误":
   
    peak;
  case "参数不合法":
    
    peak;
  case "账号不存在":
   
    peak;
  case "":

 
  
//name
$name2=$name;

//评论获取
$pl2=jn_fetch("https://floor.huluxia.com/message/new/list/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.0.1.9.1&versioncode=309&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&type_id=2&start=0&count=2");
$arr2 = json_decode($pl2,true);
//超级获取术
echo"<p>他人评论内容：".$a=$arr2["datas"][0]["content"]["text"];echo"</p>";//评论内容
echo"<p>评论ID:".$plid=$arr2["datas"][0]["content"]["commentID"]."</p>";//评论ID
echo"<p>该评论人ID:".$user=$arr2["datas"][0]["content"]["user"]["userID"];//用户ID
$tx=$arr2["datas"][0]["content"]["user"]["avatar"];//头像
echo"<p>该评论人昵称:".$name=$arr2["datas"][0]["content"]["user"]["nick"]."</p>";//昵称




$ys=$arr2["datas"][0]["content"]["seq"];//楼层
$plid=$arr2["datas"][0]["content"]["commentID"];//评论ID


//读取记录
$myfilert2 = fopen("1.txt", "r") or die("Unable to open file!");
$f2 = fread($myfilert2,filesize("1.txt"));
fclose($myfilert2);
  
 

$myfilert3 = fopen($uid."hh.txt", "r") or  $myfile2 = fopen($uid."hh.txt", "w");
 $txt2 = "开始".$f3;
fwrite($myfile2, $txt2);
fclose($myfile2);;
$f3 = fread($myfilert3,filesize($uid."hh.txt"));
fclose($myfilert3);



$plid=$arr2["datas"][0]["content"]["commentID"];//评论ID
if(eregi($plid,$f2))
{echo"已回复，空参数防止多次回复";}else{

   //记录

    $myfile2 = fopen("1.txt", "w") or die("Unable to open file!");
$txt2 = $f2.$plid."\n";
fwrite($myfile2, $txt2);
fclose($myfile2);

  $myfile2 = fopen($uid."hh.txt", "w") or die("Unable to open file!");
$txt2 = $f3.$a."\n";
fwrite($myfile2, $txt2);
fclose($myfile2);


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

$plid=$arr2["datas"][0]["content"]["commentID"];//评论ID






if(strpos($a,$f3) == false){
if(eregi($plid,$f2))
{echo"已回复，空参数防止多次回复";}else{


if(eregi(8,$gn)){echo"签到功能开启";
if(strpos($a,'签到') !== false)
{
    $filename='qdxz/'.$uid.'.txt';
      $ex=file_exists($filename);//检测文件存在与否
    
if($ex!=1)
{
$myfile = fopen($filename, "w") or die("Unable to open file!");//创建名字
fwrite($myfile, "开始");//写入次数

fclose($myfile);
echo '<br>签到器创建成功';
$url3 = "http://floor.huluxia.com/comment/create/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.0.1.7&versioncode=300&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&post_id=".$tzid."&comment_id=".$plid."&text=您是第一个使用者，请再发一次签到".$content."&patcha=&images=".$tp;
    echo $zt = file_get_contents($url3);
    
	}
	else
	{
	    
 $myfilert2 = fopen($filename, "r") or die("Unable to open file!");
echo$f2 = fread($myfilert2,filesize($filename));
fclose($myfilert2);

   if (eregi($user,$f2)) {
       echo"签到过了";
    $url3 = "http://floor.huluxia.com/comment/create/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.0.1.7&versioncode=300&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&post_id=".$tzid."&comment_id=".$plid."&text=你签到过啦。。。".$content."&patcha=&images=".$tp;
    echo $zt = file_get_contents($url3);
   }
   else{
       
       //操作送葫芦给签到者
      echo $zt=jn_fetch("https://floor.huluxia.com/credits/transfer/ANDROID/4.2.4?_key=".$key."&post_id=".$plid."&type_id=2&isadmin=0&score=1&score_txt=签到送葫芦！");
       $jn='{"msg":"","iscredits":1,"status":1}';
   if($zt==$jn){
   //签到成功
       $myfilert2 = fopen($filename, "r") or die("Unable to open file!");
echo$f2 = fread($myfilert2,filesize($filename));
fclose($myfilert2);
$myfile = fopen($filename, "w") or die("Unable to open file!");//创建名字
fwrite($myfile, $f2."\n".$user);//写入UID

fclose($myfile);
echo '<br>签到记录';
   }else{
       //签到失败
        $url3 = "http://floor.huluxia.com/comment/create/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.0.1.7&versioncode=300&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&post_id=".$tzid."&comment_id=".$plid."&text=今天葫芦上限或者是我没葫芦啦，请明天再来试试。。。".$content."&patcha=&images=".$tp;
    echo $zt = file_get_contents($url3);
       
   }

    
    } 
    
}}}



if(eregi(7,$gn)){echo"涩图功能开启";
if(strpos($a,'涩图') != false)
{
    
   
   //获取评论拟人
$file = file("pl.txt");
//随机读取一行
//$arr  = mt_rand( 0, count( $file ) - 1 );
//echo"<br>回复内容:";
//echo$content  = trim($file[$arr],"\n");
 //获取评论图片轮换
//$file2 = file("st.txt");
//随机读取一行
//$arr2  = mt_rand( 0, count( $file2 ) - 1 );

//echo$tp  = trim($file2[$arr2],"\n");
$tps=file_get_contents("http://api.lq520.club/api/hlxacg2.php?type=text");
echo $tp=str_replace("http://cdn.u1.huluxia.com/","",$tps);

$url3 = "http://floor.huluxia.com/comment/create/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.0.1.7&versioncode=300&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&post_id=".$tzid."&comment_id=".$plid."&text=给你涩图，给我个葫芦?".$content."&patcha=&images=".$tp;
    echo $zt = file_get_contents($url3);
    file_put_contents("pid.txt",$pid);
  }}
    
     
    

   if(eregi(6,$gn)){echo"我要点赞功能开启";
if(strpos($a,'我要点赞') !== false)
{
//执行点赞
$key=$returnJson23["_key"];
$user=$arr2["datas"][0]["content"]["user"]["userID"];
    $gzdf = "http://floor.huluxia.com/post/praise/ANDROID/2.1?platform=2&gkey=000000&app_version=4.1.1.2.2&versioncode=318&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&post_id=
".$tzid;
   echo "返回信息".$gzgzgz4 = file_get_contents($gzdf);
   
$url3 = "http://floor.huluxia.com/comment/create/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.0.1.7&versioncode=300&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&post_id=".$tzid."&comment_id=".$plid."&text=点赞了，有葫芦吗?[滑稽]".$sjs;
     $zt = file_get_contents($url3);
     $jsonStr = $zt;

$arr2 = json_decode($zt,true);
     echo"<p>处理状态：" .$plw=$arr2["msg"]."</p>"; 
}}
 

 if(eregi(5,$gn)){echo"我要互关功能开启";
if(strpos($a,'互关') !== false|strpos($a,'关注') !== false)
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
   
$url3 = "http://floor.huluxia.com/comment/create/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.0.1.7&versioncode=300&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&post_id=".$tzid."&comment_id=".$plid."&text=好了，别取消哦!".$sjs;
     $zt = file_get_contents($url3);
     $jsonStr = $zt;

$arr2 = json_decode($zt,true);
     echo"<p>处理状态：" .$plw=$arr2["msg"]."</p>"; 
}
    else
    {$url3 = "http://floor.huluxia.com/comment/create/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.0.1.7&versioncode=300&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&post_id=".$tzid."&comment_id=".$plid."&text=大佬，请先关注我!!![滑稽]".$sjs;
     $zt = file_get_contents($url3);
     $jsonStr = $zt;
//执行取关

    $qxgz = "http://floor.huluxia.com/friendship/unfollow/ANDROID/4.1.8?user_id=".$user."&platform=2&gkey=000000&app_version=4.1.1.1.2&versioncode=313&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e";
   echo "关注返回信息".$qx = file_get_contents($qxgz);
   
$arr2 = json_decode($zt,true);
     echo"<p>处理状态：" .$plw=$arr2["msg"]."</p>"; }
}}
}
if(eregi(4,$gn)){echo"要广告费功能开启";
if(strpos($a,'广告') != false)
{

$urlqxgz = "http://floor.huluxia.com/comment/create/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.0.1.7&versioncode=300&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&post_id=".$tzid."&comment_id=".$plid."&text=广告费拿来[滑稽][弱]";
     $qx = file_get_contents($urlqxgz);
     $jsonStr = $qx;

$arrqx = json_decode($qx,true);
     echo";处理状态：" .$plwqx=$arrqx["msg"]; 
     
}
}

if(eregi(3,$gn)){echo"我要取关功能开启";
   $key=$returnJson23["_key"];
$user=$arr2["datas"][0]["content"]["user"]["userID"];
if(strpos($a,'不要')|strpos($a,'取关')|strpos($a,'不互关') !== false|strpos($a,'下次一定') !== false)
{
//执行取关

    $qxgz = "http://floor.huluxia.com/friendship/unfollow/ANDROID/4.1.8?user_id=".$user."&platform=2&gkey=000000&app_version=4.1.1.1.2&versioncode=313&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e";
   echo "关注返回信息".$qx = file_get_contents($qxgz);
   
$urlqxgz = "http://floor.huluxia.com/comment/create/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.0.1.7&versioncode=300&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&post_id=".$tzid."&comment_id=".$plid."&text=好的，取关了[滑稽][弱]".$sjs;
     $qx = file_get_contents($urlqxgz);
     $jsonStr = $qxgzhh;

$arrqx = json_decode($qx,true);
     echo";处理状态：" .$plwqx=$arrqx["msg"]; 
}

}
  
  
  if(strpos($a,'举报') !== false)
{

$url3 = "http://floor.huluxia.com/comment/create/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.0.1.7&versioncode=300&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&post_id=".$tzid."&comment_id=".$plid."&text=为什么，能给个理由吗?".$sjs;
     $zt = file_get_contents($url3);
     $jsonStr = $zt;

$arr2 = json_decode($zt,true);
     echo"<p>处理状态：" .$plw=$arr2["msg"]."</p>"; 
}


   if(eregi(2,$gn)){echo"我要关注功能开启";
if(strpos($a,'我要关注') !== false|strpos($a,'关注') !== false)
{
//执行关注
$key=$returnJson23["_key"];
$user=$arr2["datas"][0]["content"]["user"]["userID"];
    $gzdf = "http://floor.huluxia.com/friendship/follow/ANDROID/4.1.8?user_id=".$user."&platform=2&gkey=000000&app_version=4.0.1.7&versioncode=300&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e";
   echo "关注返回信息".$gzgzgz = file_get_contents($gzdf);
   
$url3 = "http://floor.huluxia.com/comment/create/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.0.1.7&versioncode=300&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&post_id=".$tzid."&comment_id=".$plid."&text=好了！互关吗？".$sjs;
     $zt = file_get_contents($url3);
     $jsonStr = $zt;

$arr2 = json_decode($zt,true);
     echo"<p>处理状态：" .$plw=$arr2["msg"]."</p>"; 
     
}
 if(eregi(1,$gn)){echo"聊天功能开启";
   //回复
   $plid=$arr2["datas"][0]["content"]["commentID"];//评论ID


    //处理评论（默认）
$url2 = "http://". $_SERVER['HTTP_HOST']."/jnjqrapi.php?name=".$name2."&q=".$a;
   echo";批量管理回复内容：" .$html=file_get_contents($url2).$_GET["hj"].$sjs;
  }
  //API异常
    if($html==$_GET["hj"])
   {$html=$name2."召唤成功![滑稽][玫瑰]".$sjs;}  
$url3b = "http://floor.huluxia.com/comment/create/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.0.1.7&versioncode=300&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&post_id=".$tzid."&comment_id=".$plid."&text=".$html;
    echo $zt = file_get_contents($url3b);
     $jsonStr = $zt;
$arr2 = json_decode($zt,true);
     echo";处理状态：" .$plw=$arr2["msg"]; }


  
}

if(eregi(1,$gn)){echo"聊天功能开启";
   //回复
   $plid=$arr2["datas"][0]["content"]["commentID"];//评论ID


//判断参数
if(!isset($a)){
  
  
}
//获取仓ck.txt数据
$ck2 = file_get_contents("ck/".$_GET["u"].'.txt');
$ck = json_decode($ck2);
foreach($ck as $key5548554=>$value){
  if($a==$key5548554){
    echo"内容:".$value;
    $html=$value;
  }else {
      $filename='ckd/'.$uid.'.txt';
      
      $b=file_get_contents($filename);
if ($b==null|$b=="123") {}
else {
    
      //处理评论（默认）
$url2 = "http://". $_SERVER['HTTP_HOST']."/jnjqrapi.php?u=".$_GET["u"]."name=".$name2."&q=".$a;
   echo";批量管理回复内容：" .$html = file_get_contents($url2).$_GET["hj"].$sjs;}
      
  }
 
}


/**
*ck.txt文件示例
*{"Jn":"666","\u6ed1\u7a3dMC":"\u8d85\u7ea7\u6c34","666":"\u597d"}
*
**/

    
  }
  
  
      //处理评论（默认）
$url2 = "http://". $_SERVER['HTTP_HOST']."/jnjqrapi.php?u=".$_GET["u"]."name=".$name2."&q=".$a;
   echo";批量管理回复内容：" .$html = file_get_contents($url2).$_GET["hj"].$sjs;
  //API异常
    if($html=="[滑稽][玫瑰]")
   {$html=$name2."召唤成功![滑稽][玫瑰]".$sjs;}  
$url3b = "http://floor.huluxia.com/comment/create/ANDROID/4.1.8?platform=2&gkey=000000&app_version=4.0.1.7&versioncode=300&market_id=tool_tencent&_key=".$key."&device_code=%5Bw%5D02%3A00%3A00%3A00%3A00%3A00%5Bd%5De2f734cc-549b-4349-a311-244c64fcc71e&post_id=".$tzid."&comment_id=".$plid."&text=".$html;
    echo $zt = file_get_contents($url3b);
     $jsonStr = $zt;
$arr2 = json_decode($zt,true);
     echo";处理状态：" .$plw=$arr2["msg"];
}
    peak;

}}
else{echo"请输入监控key!";}
?>