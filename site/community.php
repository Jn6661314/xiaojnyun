<?php require_once __DIR__ . '/jn_core.php'; ?>
<?php
if (empty($_GET['user_id']) && !empty($_GET['uid'])) { $_GET['user_id'] = $_GET['uid']; }
if (empty($_GET['user_id']) && !empty($_COOKIE['uid'])) { $_GET['user_id'] = $_COOKIE['uid']; }
if (empty($_GET['user_id']) && function_exists('jn_uid') && jn_uid() !== '') { $_GET['user_id'] = jn_uid(); }
require 'cfg2.php';?>
<?php // 推送
$data_q = json_decode(curl_get($follow_address . 'type=post/slide&_key='.$_key), true);
$data_1 = '';
if (isset($data_q['postList'])) {
foreach ($data_q['postList'] as $post) {
$post_title = $post['title']; //标题
$post_coverUrl = $post['coverUrl']; // 链接 + postID 下面判断
if (preg_match('/^[0-9]+$/', $post['jumpMode'])) {
$jumpMode = $post_z.'?post_id='.$post['jumpMode'];
}else{
$jumpMode = $post['jumpMode'];
}
$data_1 .= <<<EOF
<div class="swiper-slide"><div class="mdui-card"><div class="mdui-card-media">
<a href="$jumpMode"><img src="$post_coverUrl" alt="$post_title"/></a>
<div class="mdui-card-media-covered"><div class="mdui-card-primary"><div class="mdui-card-primary-title mdui-text-truncate">$post_title</div></div></div>
</div></div></div>

EOF;
}
}
$data_w = json_decode(curl_get($follow_address . 'type=category/list&_key='.$_key), true);
$data_2 = '';
if (isset($data_w['categories'])) {
foreach ($data_w['categories'] as $post) {
$post_categoryID = $post['categoryID']; // 板块ID
$post_title = $post['title']; // 板块标题
$post_icon = $post['icon']; // 板块图标
if (!$post_icon) {
$data_2 .= <<<EOF
<div class="mdui-col-xs-12">
<div class="mdui-m-l-2 mdui-m-y-1 mdui-typo-title mdui-text-color-theme" style="font-weight:900;">$post_title</div>
</div> 
EOF;
} else {
$data_2 .= <<<EOF
<div class="mdui-col">
<a class="mdui-list-item mdui-ripple mdui-card mdui-shadow-1" style="margin-bottom: 4px !important;" href="$plate_z?cat_id=$post_categoryID">
<div class="mdui-list-item-avatar"><img src="$post_icon" alt="Image"/></div>
<div class="mdui-list-item-content mdui-text-truncate">$post_title</div>
</a>
</div> 

EOF;
}
}
}

$data_e = json_decode(curl_get($follow_address . 'type=user/info&_key='.$_key.'&user_id='.$user_id), true);
$nick = isset($data_e['nick']) ? $data_e['nick'] : '昵称 （nickname）';  // 用户昵称
$avatar = isset($data_e['avatar']) ? $data_e['avatar'] : './themes/icon.png'; // 用户头像
$signature = isset($data_e['signature']) ? $data_e['signature'] : '个性签名（Signature of the individual）';  // 用户个性签名
$followingCount = isset($data_e['followingCount']) ? $data_e['followingCount'] : '0';  
$followerCount = isset($data_e['followerCount']) ? $data_e['followerCount'] : '0';  
$postCount = isset($data_e['postCount']) ? $data_e['postCount'] : '0';  
$commentCount = isset($data_e['commentCount']) ? $data_e['commentCount'] : '0';  
$favoriteCount = isset($data_e['favoriteCount']) ? $data_e['favoriteCount'] : '0';  
?>
<!DOCTYPE html>
<html lang="ZH-cn">
<head>
<meta charset="UTF-8" />
<title>HLX 社区 - 实时更新内容</title>
<meta name="referrer" content="no-referrer">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="viewport" content="width=device-width,initial-scale=1,minimum-scale=1,maximum-scale=1,user-scalable=no" />
<meta name="keywords" content="HLX 社区, 社区在线版">
<meta name="description" content="HLX 社区，提供高效的在线查询服务，帮助用户轻松获取关注、粉丝、帖子和收藏信息。">
<link rel="icon" type="image/svg+xml" href="./themes/icon.png">
<link rel="stylesheet" href="./themes/css/mdui.min.css">
<link rel="stylesheet" href="./themes/default.css">
<script src="./themes/js/mdui.min.js"></script>

<!-- 引入 Swiper 的 CSS -->
<link rel="stylesheet" href="./themes/swiper/swiper-bundle.min.css"/>
<!-- 引入 Swiper 的 JS -->
<script src="./themes/swiper/swiper-bundle.min.js"></script>
</head>
<body class="mdui-appbar-with-toolbar mdui-bottom-nav-fixed mdui-theme-layout-auto">
<header class="mdui-card">
<div class="mdui-appbar mdui-appbar-fixed">
<div class="mdui-container mdui-toolbar">
<a href="javascript:mdui.alert('该功能请在官方葫芦侠 APP 里操作。');;" class="mdui-btn mdui-btn-icon">
<i class="mdui-icon material-icons">widgets</i>
</a>
<div class="mdui-toolbar-spacer"></div>
<a href="javascript:;" class="mdui-typo-headline">HLX 社区</a>
<div class="mdui-toolbar-spacer"></div>
<a href="javascript:location.reload();" class="mdui-btn mdui-btn-icon">
<i class="mdui-icon material-icons">notifications</i>
</a>
</div>
</div>
<div class="mdui-hidden mdui-appbar mdui-appbar-fixed">
<div class="mdui-container mdui-toolbar">
<a href="javascript:;" class="mdui-typo-headline">发现</a>
<div class="mdui-toolbar-spacer"></div>
<a href="javascript:location.reload();" class="mdui-btn mdui-btn-icon">
<i class="mdui-icon material-icons">notifications</i>
</a>
</div>
</div>
<div class="mdui-hidden mdui-appbar mdui-appbar-fixed">
<div class="mdui-container mdui-toolbar">
<a href="javascript:mdui.alert('该功能请在官方葫芦侠 APP 里操作。');;" class="mdui-btn mdui-btn-icon">
<i class="mdui-icon material-icons">settings</i>
</a>
<div class="mdui-toolbar-spacer"></div>
<a href="javascript:;" class="mdui-typo-headline">空间</a>
<div class="mdui-toolbar-spacer"></div>
<a href="javascript:;" id="theme" class="mdui-btn mdui-btn-icon">
<i class="mdui-icon material-icons">brightness_4</i>
</a>
<a href="javascript:;" class="mdui-btn mdui-btn-icon">
<i class="mdui-icon material-icons">notifications</i>
</a>
</div>
</div>

</header>
<main class="mdui-container">
<section class="mdui-m-b-3">

<div class="swiper">
<div class="swiper-wrapper"><?php echo $data_1; ?></div>
<div class="swiper-pagination"></div>
<div class="swiper-button-prev"></div>
<div class="swiper-button-next"></div>
</div>
<div class="mdui-row-xs-2 mdui-row-sm-3 mdui-row-md-4 mdui-row-lg-5 mdui-grid-list mdui-list"><?php echo $data_2; ?></div>

</section>
<section class="mdui-hidden mdui-m-b-3">
<ul class="mdui-list mdui-card">
<li class="mdui-subheader">发现</li>
<li class="mdui-divider mdui-m-y-0"></li>
<li class="mdui-list-item mdui-ripple" mdui-dialog="{target: '#Dialog1'}">
<i class="mdui-list-item-avatar mdui-icon material-icons mdui-color-blue-600">gavel</i>
<div class="mdui-list-item-content">玩游戏赚葫芦</div>
<i class="mdui-icon material-icons">chevron_right</i>
</li>
<li class="mdui-divider mdui-m-y-0"></li>
<li class="mdui-list-item mdui-ripple" mdui-dialog="{target: '#Dialog2'}">
<i class="mdui-list-item-avatar mdui-icon material-icons mdui-color-red-400">toys</i>
<div class="mdui-list-item-content">个性装扮【背景空间】（仅支持预览）</div>
<i class="mdui-icon material-icons">chevron_right</i>
</li>
<li class="mdui-divider mdui-m-y-0"></li>
<li class="mdui-list-item mdui-ripple" id="Dialog3">
<i class="mdui-list-item-avatar mdui-icon material-icons mdui-color-orange-900">flag</i>
<div class="mdui-list-item-content">活动【三楼活动】</div>
<i class="mdui-icon material-icons">chevron_right</i>
</li>
<li class="mdui-divider mdui-m-y-0"></li>
<li class="mdui-list-item mdui-ripple" mdui-dialog="{target: '#Dialog4'}">
<i class="mdui-list-item-avatar mdui-icon material-icons mdui-color-light-green-800">http</i>
<div class="mdui-list-item-content">Snapdrop【局域网共享】</div>
<i class="mdui-icon material-icons">chevron_right</i>
</li>
<li class="mdui-subheader">工具</li> 
<li class="mdui-divider mdui-m-y-0"></li>
<li class="mdui-list-item mdui-ripple" mdui-dialog="{target: '#Dialog5'}">
<i class="mdui-list-item-avatar mdui-icon material-icons mdui-color-blue-600">assignment_turned_in</i>
<div class="mdui-list-item-content">一键签到</div>
<i class="mdui-icon material-icons">chevron_right</i>
</li>
<li class="mdui-divider mdui-m-y-0"></li>
<li class="mdui-list-item mdui-ripple">
<i class="mdui-list-item-avatar mdui-icon material-icons mdui-color-blue-800">assignment_turned_in</i>
<div class="mdui-list-item-content">批量送葫芦【仅支持帖子】</div>
<i class="mdui-icon material-icons">chevron_right</i>
</li>
<li class="mdui-divider mdui-m-y-0"></li>
<li class="mdui-list-item mdui-ripple">
<i class="mdui-list-item-avatar mdui-icon material-icons mdui-color-blue-900">assignment_turned_in</i>
<div class="mdui-list-item-content">评论助手</div>
<i class="mdui-icon material-icons">chevron_right</i>
</li>
<li class="mdui-divider mdui-m-y-0"></li>
<li class="mdui-list-item mdui-ripple">
<i class="mdui-list-item-avatar mdui-icon material-icons mdui-color-blue-a200">assignment_turned_in</i>
<div class="mdui-list-item-content">发帖助手</div>
<i class="mdui-icon material-icons">chevron_right</i>
</li>
</ul>
</section>
<section class="mdui-hidden mdui-m-b-3">
<div class="mdui-m-y-5">
<div class="mdui-valign mdui-m-b-2">
  <img class="mdui-center mdui-img-rounded mdui-card" style="width:200px" src="<?php echo $avatar;?>" />
</div>
  <div class="mdui-text-center mdui-typo-title">Title</div>
<div class="mdui-text-center mdui-typo-body-2">Body 2</div>
</div>

<div class="mdui-m-a-3 mdui-p-a-1 mdui-card mdui-clearfix mdui-card-actions">
  <div class="mdui-btn mdui-ripple mdui-float-left"><span class="mdui-text-color-teal mdui-typo-headline">0</span>关注</div>
  <div class="mdui-btn mdui-ripple mdui-float-right"><san class="mdui-text-color-teal mdui-typo-headline">0</san>粉丝</div>
</div>

<ul class="mdui-list mdui-card" id="space">
<li class="mdui-list-item mdui-ripple">
<i class="mdui-list-item-avatar mdui-icon material-icons mdui-text-color-yellow">library_books</i>
<div class="mdui-list-item-content">我的帖子</div>
<div><san class="mdui-text-color-teal mdui-m-r-1">0</san><i class="mdui-icon material-icons">chevron_right</i></div>
</li>
<li class="mdui-divider mdui-m-y-0"></li>
<li class="mdui-list-item mdui-ripple">
<i class="mdui-list-item-avatar mdui-icon material-icons mdui-text-color-blue-accent">message</i>
<div class="mdui-list-item-content">我的回复</div>
<div><san class="mdui-text-color-teal mdui-m-r-1">0</san><i class="mdui-icon material-icons">chevron_right</i></div>
</li>
<li class="mdui-divider mdui-m-y-0"></li>
<li class="mdui-list-item mdui-ripple" onclick="mdui.alert('该功能请在官方葫芦侠 APP 里操作。');;">
<i class="mdui-list-item-avatar mdui-icon material-icons mdui-text-color-deep-orange-accent">games</i>
<div class="mdui-list-item-content">游戏评论【未开发】</div>
<div><san class="mdui-text-color-teal mdui-m-r-1">0</san><i class="mdui-icon material-icons">chevron_right</i></div>
</li><li class="mdui-divider mdui-m-y-0"></li>
<li class="mdui-list-item mdui-ripple">
<i class="mdui-list-item-avatar mdui-icon material-icons mdui-text-color-red">favorite</i>
<div class="mdui-list-item-content">我的收藏</div>
<div><san class="mdui-text-color-teal mdui-m-r-1">0</san><i class="mdui-icon material-icons">chevron_right</i></div>
</li>
</ul>

</section>
</div>
<div class="wh-100 mdui-dialog" id="Dialog1">
<div class="mdui-appbar"><div class="mdui-toolbar mdui-color-theme">
<a href="javascript:;" class="mdui-typo-title">玩游戏赚葫芦</a>
<div class="mdui-toolbar-spacer"></div>
<a href="javascript:;" class="mdui-btn mdui-btn-icon" mdui-dialog-close><i class="mdui-icon material-icons">close</i></a>
</div></div>
<div class="mdui-dialog-content" style="padding: 0px;"></div>
</div>
<div class="wh-100 mdui-dialog" id="Dialog2">
<div class="mdui-appbar"><div class="mdui-toolbar mdui-color-theme">
<a href="javascript:;" class="mdui-typo-title">个性装扮【背景空间】</a>
<div class="mdui-toolbar-spacer"></div>
<a href="javascript:;" class="mdui-btn mdui-btn-icon" mdui-dialog-close><i class="mdui-icon material-icons">close</i></a>
</div></div>
<div class="mdui-dialog-content" style="padding: 4px;"></div>
</div>
<div class="wh-100 mdui-dialog" id="Dialog4">
<div class="mdui-appbar"><div class="mdui-toolbar mdui-color-theme">
<a href="javascript:;" class="mdui-typo-title">Snapdrop【局域网共享】</a>
<div class="mdui-toolbar-spacer"></div>
<a href="javascript:;" class="mdui-btn mdui-btn-icon" mdui-dialog-close><i class="mdui-icon material-icons">close</i></a>
</div></div>
<div class="mdui-dialog-content" style="padding: 0px;"></div>
</div>
<div class="wh-100 mdui-dialog" id="Dialog5">
<div class="mdui-appbar"><div class="mdui-toolbar mdui-color-theme">
<a href="javascript:;" class="mdui-typo-title">一键签到</a>
<div class="mdui-toolbar-spacer"></div>
<a href="javascript:;" class="mdui-btn mdui-btn-icon" mdui-dialog-close><i class="mdui-icon material-icons">close</i></a>
</div></div>
<div class="mdui-dialog-content"></div>
</div>

<div class="mdui-bottom-nav mdui-card mdui-bottom-nav-text-auto">
<a href="javascript:;" class="mdui-ripple mdui-bottom-nav-active"><i class="mdui-icon material-icons">dashboard</i><label>社区</label></a>
<a href="javascript:;" class="mdui-ripple"><i class="mdui-icon material-icons">dns</i><label>发现</label></a>
<a href="<?php echo empty($_COOKIE['_key']) ? 'login.php' : 'user.php?uid='.intval($_COOKIE['uid']); ?>" class="mdui-ripple"><i class="mdui-icon material-icons">account_box</i><label>空间</label></a>
</div>
</main>

<script>
var $ = mdui.$;
function getCurrentDateTime(){const now=new Date();const year=now.getFullYear();const month=now.getMonth()+1;const day=now.getDate();const hours=now.getHours();const minutes=now.getMinutes();const seconds=now.getSeconds();const formatNumber=(n)=>n<10?'0'+n:n;return`${year}年${formatNumber(month)}月${formatNumber(day)}日 ${formatNumber(hours)}:${formatNumber(minutes)}:${formatNumber(seconds)}`}
function isPureNumber(value){return/^\d+$/.test(value)}
function timeconversion(timestamp){const date=new Date(timestamp);const year=date.getFullYear();const month=date.getMonth()+1;const day=date.getDate();const hours=date.getHours();const minutes=date.getMinutes();const formattedMonth=month<10?'0'+month:month;const formattedDay=day<10?'0'+day:day;const formattedHours=hours<10?'0'+hours:hours;const formattedMinutes=minutes<10?'0'+minutes:minutes;return`${year}年${formattedMonth}月${formattedDay}日${formattedHours}:${formattedMinutes}`}
function convertTimestampToDateTime(timestamp){const date=new Date(parseInt(timestamp));const year=date.getFullYear();const month=(date.getMonth()+1).toString().padStart(2,'0');const day=date.getDate().toString().padStart(2,'0');const hours=date.getHours().toString().padStart(2,'0');const minutes=date.getMinutes().toString().padStart(2,'0');const colors=['#0000ff','#ff0000','#ff00e9','#00ffd2'];const colorClass=colors[day%colors.length];return`<span style="color: ${colorClass};">${year}-${month}-${day}&nbsp;${hours}:${minutes}</span>`}
function ajaxt(url,data,successCallback){$.ajax({method:'POST',url:url,data:data,dataType:'json',success:function(data){if(typeof successCallback==='function'){successCallback(data)}},error:function(xhr,status,error){mdui.dialog({title:'发生错误：',content:error,buttons:[{text:'取消'}]})}})}

const $swiper = new Swiper('.swiper', {autoplay: {delay: 3000,},direction: 'horizontal',loop: true,pagination: {el: '.swiper-pagination',},navigation: {nextEl: '.swiper-button-next',prevEl: '.swiper-button-prev',},scrollbar: {el: '.swiper-scrollbar',}});
const $menu = $('.mdui-bottom-nav').find('a.mdui-ripple');
const $main = $('main').find('section');
const $header = $('header').find('div.mdui-appbar');
const $hash = window.location.hash;
const $hashNumber = $hash.replace('#', '');
const $number = parseInt($hashNumber, 10);
const $theme = $('#theme');
const $onDialog1 = $('li[mdui-dialog="{target: \'#Dialog1\'}"]');
const $Dialog1 = $('#Dialog1');
const $onDialog2 = $('li[mdui-dialog="{target: \'#Dialog2\'}"]');
const $Dialog2 = $('#Dialog2');
const $Dialog3 = $('#Dialog3');
const $onDialog4 = $('li[mdui-dialog="{target: \'#Dialog4\'}"]');
const $Dialog4 = $('#Dialog4');
const $onDialog5 = $('li[mdui-dialog="{target: \'#Dialog5\'}"]');
const $Dialog5 = $('#Dialog5');


$menu.each(function (index, item) {
$(item).on('click', function (e) {
$menu.removeClass('mdui-bottom-nav-active');
$(this).addClass('mdui-bottom-nav-active');
$main.removeClass('mdui-hidden');
$main.each(function(i,section){$(section).addClass('mdui-hidden')});
if (index < $main.length) {$($main[index]).removeClass('mdui-hidden')}
$header.removeClass('mdui-hidden');
$header.each(function(i,section){$(section).addClass('mdui-hidden')});
if (index < $header.length) {$($header[index]).removeClass('mdui-hidden')}

e.stopPropagation(); // 防止事件冒泡
});
});
if (!isNaN($number) && $number >= 0 && $number <= 2) {
$($menu[$number]).trigger("click");
}
$($theme).on('click', function (e) {
if ($('body').hasClass('mdui-theme-layout-dark')) {
$(this).find('i').text('brightness_4');
$('body').removeClass('mdui-theme-layout-dark');
} else {
$(this).find('i').text('brightness_low');
$('body').addClass('mdui-theme-layout-dark');
}
});
(function(){
$($onDialog1).on('click', function (e) {
$Dialog1.find('.mdui-dialog-content').append(`<div class="mdui-container"><div class="mdui-progress"><div class="mdui-progress-indeterminate"></div></div><div class="mdui-text-center mdui-typo-headline">请求中……</div></div>`);
$Dialog1.find('.mdui-dialog-content').empty().append(`<iframe src="https://floor.huluxia.com/view/game/3card_new_index?_key=<?php echo $_key;?>&firstload=1&mode=day" frameborder="0" allowfullscreen></iframe>`);
});
$($Dialog1).on('close.mdui.dialog', function (e) {
$Dialog1.find('.mdui-dialog-content').empty();
});
})();

$($onDialog2).on('click', function (e) {
ajaxt('hlx2.php?type=space/list', {type_id: 0}, function (data) {
const spacelist = $.map(data.spacelist, function(value, index) {return `<div class="mdui-col"><div class="mdui-grid-tile"><img src="${value.imgurl}"/><div class="mdui-grid-tile-actions"><div class="mdui-grid-tile-text"><div class="mdui-grid-tile-title">${value.title}</div></div></div></div></div>`;}).join('');
$Dialog2.find('.mdui-dialog-content').append(`<div class="mdui-container"><div class="mdui-row-xs-2 mdui-row-sm-3 mdui-row-md-4 mdui-row-lg-5 mdui-grid-list">${spacelist}</div></div>`);
});
});
$($Dialog2).on('close.mdui.dialog', function (e) {
$Dialog2.find('.mdui-dialog-content').empty();
});

$($Dialog3).on('click', function (e) {
window.location.href = '<?php echo $plate_z;?>?cat_id=94';
});

$($onDialog4).on('click', function (e) {
$Dialog4.find('.mdui-dialog-content').append(`<iframe src="https://snapdrop.net/#" frameborder="0" allowfullscreen></iframe>`);
});
$($Dialog4).on('close.mdui.dialog', function (e) {
$Dialog4.find('.mdui-dialog-content').empty();
});

$($onDialog5).on('click', function (e) {
$Dialog5.find('.mdui-dialog-content').append(`<div class="mdui-container"><div class="mdui-progress"><div class="mdui-progress-indeterminate"></div></div><div class="mdui-text-center mdui-typo-headline">服务器请求中……</div></div>`);
ajaxt('hlx2.php?type=one/click/sign/in', {text: '签到'}, function (data) {
const spacelist = $.map(data, function(value, index) {
const msg = value.data.msg ? value.data.msg : (value.data.experienceVal ? `签到成功，经验<span class="mdui-text-color-teal" style="font-weight:900;">+${value.data.experienceVal}</span>` : '云安全平台检测到您当前的访问行为存在异常，请稍后重试...');return `［${value.title}］${msg}<br>`;
}).join('');
$Dialog5.find('.mdui-dialog-content').empty().append(`<div class="mdui-container">${spacelist}</div>`);
});
});
$($Dialog5).on('close.mdui.dialog', function (e) {
$Dialog5.find('.mdui-dialog-content').empty();
});


</script>
</body>
</html>
