<?php

error_reporting(0);
// 配置地址
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'];
$path = '/hlx2.php';

$follow_address = $protocol . $host . $path . '?';




// 伪静态配置
$Pseudo_static = false; // true 开启 false 关闭
if($Pseudo_static == true) {
$community_z = 'community'; // 社区
$post_z = 'post'; // 帖子
$user_z = 'user'; // 个人信息
$plate_z = 'plate'; // 版块
$mpost_z = 'mpost'; // 我的帖子
$reply_z = 'reply'; // 我的回复
$message_z = 'message'; // 消息
$favorites_z = 'favorites'; // 我的收藏
$friendship_z = 'friendship'; // 关注 & 粉丝
$z_url = $_SERVER['REQUEST_URI'];
if (strpos($z_url, '.php') !== false) {
header('Location: '.str_replace('.php', '', $z_url));
exit;
}
} else {
$community_z = 'community.php';
$post_z = 'post.php';
$user_z = 'user.php';
$plate_z = 'plate.php';
$mpost_z = 'mpost.php';
$reply_z = 'reply.php';
$message_z = 'message.php';
$favorites_z = 'favorites.php';
$friendship_z = 'friendship.php';
}


$type = getInput('type');
$openid =  getInput('openid');
$access_token = getInput('access_token');
$account = getInput('account');
$password = md5(getInput('password'));
$_key = getInput('_key');
$user_id = getInput('user_id');
$sort_by = getInput('sort_by', 0);
$cat_id = getInput('cat_id');
$tag_id = getInput('tag_id');
$start = getInput('start', 0);
$detail = getInput('detail');
$images = getInput('images');
$title = getInput('title');
$post_id = getInput('post_id');
$page_no = getInput('page_no', 1);
$comment_id = getInput('comment_id', 0);
$text = getInput('text');
$type_id = getInput('type_id', 8);
$groupId = getInput('groupId', 0);

function getInput($key, $default = null) {
return isset($_POST[$key]) ? $_POST[$key] : 
(isset($_GET[$key]) ? $_GET[$key] : 
(isset($_COOKIE[$key]) ? $_COOKIE[$key] : $default));
}

function curl_get($url) {
// 初始化cURL会话
$curl = curl_init($url);
// 设置cURL选项
curl_setopt($curl, CURLOPT_RETURNTRANSFER, true); // 将curl_exec()获取的信息以文件流的形式返回，而不是直接输出。
curl_setopt($curl, CURLOPT_HEADER, false); // 不需要头文件信息
curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 8);
curl_setopt($curl, CURLOPT_TIMEOUT, 20);
// 执行cURL会话
$response = curl_exec($curl);
// 检查是否有错误发生
if(curl_errno($curl)) {
return 'cURL Error: ' . curl_error($curl);
}
// 关闭cURL资源，并且释放系统资源
curl_close($curl);
// 返回请求结果
return $response;
}

function numberToRgb($number) {
$red = $number % 256; // 取余数得到0-255之间的值
$green = ($number / 256) % 256; // 先除以256，再取余数
$blue = ($number / (256 * 256)) % 256; // 先除以65536，再取余数
return "rgb(" . intval($red) . "," . intval($green) . "," . intval($blue) . ")";
}

function getRelativeTime($timeStamp) {
$currentTimestamp = time(); // 获取当前时间的时间戳
$timeStamp = $timeStamp / 1000;
$timeDifference = $currentTimestamp - $timeStamp; // 计算时间差
if ($timeDifference < 60) {
return "刚刚";
} elseif ($timeDifference < 3600) {
return round($timeDifference / 60) . " 分钟前";
} elseif ($timeDifference < 86400) {
$hours = floor($timeDifference / 3600);
return $hours . " 小时前";
} else {
$formattedDate = date('Y-m-d H:i:s', $timeStamp);
$currentDate = date('Y-m-d', $currentTimestamp);
$dateStamp = strtotime($formattedDate);
if (date('Y-m-d', $dateStamp) == $currentDate) {
return "今天 " . date('H:i', $timeStamp);
} elseif (date('Y-m-d', $dateStamp) == date('Y-m-d', strtotime('yesterday'))) {
return "昨天 " . date('H:i', $timeStamp);
} elseif (date('Y-m-d', $dateStamp) == date('Y-m-d', strtotime('the day before yesterday'))) {
return "前天 " . date('H:i', $timeStamp);
} else {
return date('Y年m月d日 H:i', $timeStamp);
}
}
}

function head_themes($title, $subtitle='') {
global $box_z;
global $message_z;
echo <<<EOF
<!doctype html>
<html lang="zh-cn">
<head>
<meta charset="utf-8">
<title>$title$subtitle</title>
<meta name="renderer" content="webkit">
<meta name="referrer" content="no-referrer">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<link rel="icon" type="image/svg+xml" href="./themes/icon.png">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, shrink-to-fit=no">
<link rel="stylesheet" href="./themes/css/mdui.min.css">
<script src="./themes/js/mdui.min.js"></script>
<link rel="stylesheet" href="./themes/swiper-bundle.min.css">
<script src="./themes/swiper-bundle.min.js"></script>
<script src="./themes/WebViewJsBridge.js"></script>
</head>
<noscript><div class="full-screen mdui-valign"><p class="mdui-center">当前浏览器禁用js，本站功能无法使用。</p></div></noscript>
<body class="mdui-color-blue-grey-50 mdui-appbar-with-toolbar mdui-bottom-nav-fixed">
<div class="mdui-appbar mdui-color-white mdui-appbar-fixed mdui-appbar-scroll-hide">
<div class="mdui-container mdui-toolbar">
<span class="mdui-typo-title" id="expand">$title</span>
<div class="mdui-toolbar-spacer"></div>
<a href="$message_z" class="mdui-btn mdui-btn-icon" mdui-tooltip="{content: '消息'}">
<i class="mdui-icon material-icons">notifications</i>
</a>
<a href="javascript:;" class="mdui-btn mdui-btn-icon" mdui-menu="{target: '#menu',align: 'right'}" mdui-tooltip="{content: '菜单'}">
<i class="mdui-icon material-icons">more_vert</i>
</a>
<ul class="mdui-menu" id="menu">
<li class="mdui-menu-item">
<a href="/" class="mdui-ripple">回博客</a>
</li>
<li class="mdui-menu-item">
<a href="/hlx" class="mdui-ripple">回首页</a>
</li>
<li class="mdui-menu-item">
<a href="/hlx/$box_z" class="mdui-ripple">回社区</a>
</li>
<li class="mdui-divider"></li>
<li class="mdui-menu-item">
<a href="javascript:;" onclick="Enquiry_online()" class="mdui-ripple">在线查询</a>
</li>
</ul>
</div>
</div>

EOF;
}
function script_themes() {
echo '
// 通用函数请求模块
const makeAjaxRequest=(method,url,data,successCallback)=>{$.ajax({method:method,url:url,data:data,dataType:\'json\',success: function(response){successCallback(response);}});};
// 通用函数地址参数获取模块
const getQuery = (name) => {const queryString = window.location.search.substring(1);if (!queryString) {return null;}const params = queryString.split(\'&\').map(param => {const [key, value] = param.split(\'=\');return [decodeURIComponent(key), decodeURIComponent(value)];});for (const [key, value] of params) {if (key === name) {return value;}}return null;};
// 通用函数cookie设置模块
const setCookie=(name,value,days)=>{var expires = "";if (days) {var date = new Date();date.setTime(date.getTime() + (days*24*60*60*1000));expires = "; expires=" + date.toUTCString();}document.cookie = name + "=" + (value || "")  + expires + "; path=/";}
// 通用函数数字转时间模块
const getRelativeTime = (timeStamp) => {return new Date(timeStamp).toLocaleDateString(\'zh-CN\', {year: \'numeric\',month: \'numeric\',day: \'numeric\',hour: \'numeric\',minute: \'numeric\'});};
// 通用函数数字转rgb模块
const numberToRgb = (number) => {const red = number % 256; const green = Math.floor(number / 256) % 256;const blue = Math.floor(number / (256 * 256)) % 256;return "rgb(" + Math.floor(red) + "," + Math.floor(green) + "," + Math.floor(blue) + ")";};
// 正则表达式
const isPureNumber=(value)=>{return /^\d+$/.test(value);};
// 刷新
const flusheds=()=>{setTimeout(function(){window.location.reload();},1000);};
// 返回顶部
const scrollToTop = () => {if (\'scrollBehavior\' in document.documentElement.style) {window.scrollTo({top: 0,behavior: \'smooth\'});} else {window.scrollTo(0, 0);}};
// 查询工具模块
const tiaozhuan=(aa)=>{window.open(aa, \'_blank\');};
const enquiry=(aa,bb,cc,dd)=>{mdui.prompt(aa,bb,function(value){if(isPureNumber(value)){tiaozhuan(cc+value);}else{mdui.alert(dd);}})};
const enquiry_url=(aa,bb,cc,dd)=>{mdui.prompt(aa,bb,function(value){makeAjaxRequest(\'POST\', cc, {text:value}, function(data) {if(data.message == \'查询成功\'){mdui.dialog({title: dd,content: \'postID：\'+data.userID,buttons: [{text: \'关闭\'},{text: \'查看帖子\',onClick: function(inst){tiaozhuan(\'post?post_id=\'+data.userID);}}]});}else{mdui.alert(data.message);}});})};
const Enquiry_online=()=>{
mdui.dialog({title: \'查询工具\',
content: \'<ul class="mdui-list"><a href="javascript:;" onclick="enquiry(`请输入userID`,`查询关注列表`,`friendship?following=true&user_id=`,`输入正确的userID`)" class="mdui-list-item mdui-ripple" mdui-dialog-close>userID查询关注列表</a>\'+
\'<a href="javascript:;" onclick="enquiry(`请输入userID`,`查询粉丝列表`,`friendship?follower=true&user_id=`,`输入正确的userID`)" class="mdui-list-item mdui-ripple" mdui-dialog-close>userID查询粉丝列表</a>\'+
\'<a href="javascript:;" onclick="enquiry(`请输入userID`,`查询帖子列表`,`mpost?user_id=`,`输入正确的userID`)" class="mdui-list-item mdui-ripple" mdui-dialog-close>userID查询帖子列表</a>\'+
\'<a href="javascript:;" onclick="enquiry(`请输入userID`,`查询收藏列表`,`favorites?group&user_id=`,`输入正确的userID`)" class="mdui-list-item mdui-ripple" mdui-dialog-close>userID查询收藏列表</a>\'+
\'<a href="javascript:;" onclick="enquiry(`请输入userID`,`查看用户信息`,`user?user_id=`,`输入正确的userID`)" class="mdui-list-item mdui-ripple" mdui-dialog-close>userID查看用户信息</a>\'+
\'<a href="javascript:;" onclick="enquiry(`请输入postID`,`查看帖子内容`,`post?post_id=`,`输入正确的postID`)" class="mdui-list-item mdui-ripple" mdui-dialog-close>postID查看帖子内容</a>\'+
\'<a href="javascript:;" onclick="enquiry_url(`请输入链接`,`链接查询postID`,`hlx2.php?type=get/the/post/id`,`查询成功`)" class="mdui-list-item mdui-ripple" mdui-dialog-close>地址链接查询postID</a></ul>\',
buttons: [{text: \'关闭\'}]});
};
const httpsimg=()=>{$(\'img\').each(function() {var s0=$(this).attr(\'src\')||\'\';if (s0.indexOf(\'http:\') === 0) {$(this).on(\'error\', function() {var s1=$(this).attr(\'src\')||\'\';if (s1.indexOf(\'http:\') === 0) {$(this).attr(\'src\', s1.replace(\'http:\', \'https:\'));}});}});};
httpsimg();
';
}

