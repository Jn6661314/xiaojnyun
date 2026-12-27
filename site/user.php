<?php
require_once __DIR__ . '/jn_core.php';
if (empty($_GET['user_id']) && !empty($_GET['uid'])) { $_GET['user_id'] = $_GET['uid']; }
if (empty($_GET['user_id']) && jn_uid() !== '') { $_GET['user_id'] = jn_uid(); }
require 'cfg2.php';
$data = json_decode(curl_get($follow_address . 'type=user/info&_key='.$_key.'&user_id='.$user_id), true);
$data_q = '';
if ($data['status'] === 1) {
$userID = isset($data['userID']) ? $data['userID'] : '0';  // userID
$nick = isset($data['nick']) ? $data['nick'] : '昵称 （nickname）'; // 昵称
$avatar = isset($data['avatar']) ? $data['avatar'] : './themes/icon.png'; // 头像
$age = isset($data['age']) ? $data['age'] : '0'; // 年龄
$gender = isset($data['gender']) ? $data['gender'] : '0'; // 性别判断 1 女 2 男
$credits = isset($data['credits']) ? $data['credits'] : '0'; // 葫芦
$integral = isset($data['integral']) ? $data['integral'] : '0'; // 贡献值
$integralNick = isset($data['integralNick']) ? $data['integralNick'] : '0'; // 贡献称号
$identityTitle = isset($data['identityTitle']) ? $data['identityTitle'] : '0'; // 用户称号
$identityColor= isset($data['identityColor']) ? numberToRgb(intval($data['identityColor'])) : '0'; // 用户称号颜色
$level = isset($data['level']) ? $data['level'] : '0'; // 等级
$exp = isset($data['exp']) ? $data['exp'] : '0'; // 当前经验
$nextExp = isset($data['nextExp']) ? $data['nextExp'] : '0'; // 下一级经验
$followingCount = isset($data['followingCount']) ? $data['followingCount'] : '0'; // 关注人数
$followerCount = isset($data['followerCount']) ? $data['followerCount'] : '0'; // 粉丝人数
$postCount = isset($data['postCount']) ? $data['postCount'] : '0'; // 帖子数量
$commentCount = isset($data['commentCount']) ? $data['commentCount'] : '0'; // 回复数量
$favoriteCount = isset($data['favoriteCount']) ? $data['favoriteCount'] : '0'; // 收藏数量
$ipAddr = isset($data['ipAddr']) ? $data['ipAddr'] : '0'; // ip地址
$medalList = isset($data['medalList']) ? $data['medalList'] : []; // 勋章列表
$medalList_name = '';
if (is_array($medalList)) {
foreach($medalList as $url){$medalList_name .='<img class="mdui-img-rounded mdui-m-r-1 mdui-m-b-1" src="'.$url['url'].'" title="'.$url['name'].'" width="60" height="60" style="object-fit: cover;"/>';}
}
$photos = isset($data['photos']) ? $data['photos'] : []; // 照片墙
$photos_id = '';
if (is_array($photos)) {
foreach($photos as $url){$photos_id .='<img class="mdui-img-rounded mdui-m-r-1 mdui-m-b-1" src="'.$url['url'].'" title="'.$url['fid'].'" width="160" height="160" style="object-fit: cover;"/>';}
}
$signature = isset($data['signature']) ? $data['signature'] : '个性签名（Signature of the individual）'; // 个性签名
$space_imgurl = isset($data['space']['imgurl']) ? $data['space']['imgurl'] : './themes/icon.png'; // 背景图
$hometown_province = isset($data['hometown']['hometown_province']) ? $data['hometown']['hometown_province'] : '0'; // 省
$hometown_city = isset($data['hometown']['hometown_city']) ? $data['hometown']['hometown_city'] : '0'; // 市
$school_name = isset($data['schoolInfo']['school_name']) ? $data['schoolInfo']['school_name'] : '0'; // 学校
$school_enteryear = isset($data['schoolInfo']['school_enteryear']) ? $data['schoolInfo']['school_enteryear'].'级' : '0'; // 级
$tags = isset($data['tags']) ? $data['tags'] : []; // 标签
$tags_id = '';
if (is_array($tags)) {
foreach($tags as $url){$tags_id .='<div class="mdui-chip mdui-color-green-600 mdui-m-l-1 mdui-p-b-1" style="height: 20px;"><span class="mdui-chip-title" style="line-height: 20px;">'.$url['title'].'</span></div>';}
}
$beenLocations = isset($data['beenLocations']) ? $data['beenLocations'] : []; // 去过的地方
$beenLocations_id = '';
if (is_array($beenLocations)) {
foreach($beenLocations as $url){$beenLocations_id .='<div class="mdui-chip mdui-color-green-600 mdui-m-l-1 mdui-p-b-1" style="height: 20px;"><span class="mdui-chip-title" style="line-height: 20px;">'.$url.'</span></div>';}
}
if($gender == 1){
$genders = '<div class="mdui-chip mdui-color-pink-accent" style="height: 20px;"><span class="mdui-chip-icon mdui-color-pink-accent" style="width: 20px;height: 20px;line-height: 20px;vertical-align: baseline;"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-gender-female" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M8 1a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM3 5a5 5 0 1 1 5.5 4.975V12h2a.5.5 0 0 1 0 1h-2v2.5a.5.5 0 0 1-1 0V13h-2a.5.5 0 0 1 0-1h2V9.975A5 5 0 0 1 3 5z"/></svg></span><span class="mdui-chip-title" style="line-height: 20px;">'.$age.'</span></div>';
}else{
$genders = '<div class="mdui-chip mdui-color-blue-accent" style="height: 20px;"><span class="mdui-chip-icon mdui-color-blue-accent" style="width: 20px;height: 20px;line-height: 20px;vertical-align: baseline;"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-gender-male" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M9.5 2a.5.5 0 0 1 0-1h5a.5.5 0 0 1 .5.5v5a.5.5 0 0 1-1 0V2.707L9.871 6.836a5 5 0 1 1-.707-.707L13.293 2H9.5zM6 6a4 4 0 1 0 0 8 4 4 0 0 0 0-8z"/></svg></span><span class="mdui-chip-title" style="line-height: 20px;">'.$age.'</span></div>';
}
$exps = '<div class="mdui-chip mdui-color-green-600" style="height: 20px;"><span class="mdui-chip-title" style="line-height: 20px;">LV'.$age.'</span></div>';
$identityTitles = '<div class="mdui-chip mdui-text-color-white" style="height: 20px;background-color: '.$identityColor.'"><span class="mdui-chip-title" style="line-height: 20px;">'.$identityTitle.'</span></div>';
$data_q .= <<<EOF
<div class="mdui-card">
<div class="mdui-card-header">
<img class="mdui-card-header-avatar" src="$avatar"/>
<div class="mdui-card-header-subtitle mdui-float-right">$ipAddr</div>
<div class="mdui-card-header-title">$nick</div>
<div class="mdui-card-header-subtitle">userID：$userID</div>
<div class="mdui-card-header-subtitle">$exps $genders $identityTitles</div>
<div class="mdui-card-header-subtitle">$integralNick <span style="font-weight: 900;">$integral</span>贡献值 <span style="font-weight: 900;">$credits</span>葫芦</div>
</div>
<div class="mdui-divider"></div>
<section class="mdui-row-xs-2 mdui-row-gapless" style="margin-right: 0px;margin-left: 0px;">
<div class="mdui-col"><a href="javascript:;" onclick="uid($userID)" class="mdui-btn mdui-btn-block mdui-color-grey-100 mdui-ripple" style="border-radius: 0px;">葫芦侠(APP内)打开用户</a></div>
<div class="mdui-col"><a href="javascript:mdui.alert('暂无，功能遥遥无期');" class="mdui-btn mdui-btn-block mdui-color-grey-100 mdui-ripple" style="border-radius: 0px;">待定（遥遥无期）</a></div>
</section>
<div class="mdui-card-primary">
<div class="mdui-row-xs-3">
<div class="mdui-col"><a href="$mpost_z?user_id=$userID" class="mdui-btn mdui-btn-block mdui-ripple">($postCount) 帖子</a></div>
<div class="mdui-col"><a href="$friendship_z?following=true&user_id=$userID" class="mdui-btn mdui-btn-block mdui-ripple">($followingCount) 关注</a></div>
<div class="mdui-col"><a href="$friendship_z?follower=true&user_id=$userID" class="mdui-btn mdui-btn-block mdui-ripple">($followerCount) 粉丝</a></div>
<div class="mdui-col"><a href="$reply_z?user_id=$userID" class="mdui-btn mdui-btn-block mdui-ripple">($commentCount) 回复</a></div>
<div class="mdui-col"><a href="$favorites_z?group&user_id=$userID" class="mdui-btn mdui-btn-block mdui-ripple">($favoriteCount) 收藏</a></div>
</div>
</div>
</div>
<div class="mdui-m-y-2"></div>
<div class="mdui-card">
<div class="mdui-card-primary mdui-card-primary-title">勋章</div>
<div class="mdui-card-content">$medalList_name</div>
</div>
<div class="mdui-m-y-2"></div>
<div class="mdui-card">
<div class="mdui-card-primary mdui-card-primary-title">照片</div>
<div class="mdui-card-content">$photos_id</div>
</div>
<div class="mdui-m-y-2"></div>
<div class="mdui-card">
<div class="mdui-card-primary mdui-card-primary-title">个人信息</div>
<div class="mdui-card-content"><span class="mdui-m-r-2">签名</span>$signature</div>
<div class="mdui-card-content"><span class="mdui-m-r-2">家乡</span>$hometown_province - $hometown_city</div>
<div class="mdui-card-content"><span class="mdui-m-r-2">学校</span>$school_name - $school_enteryear</div>
<div class="mdui-card-content"><span class="mdui-m-r-2">去过的地方</span><br>$beenLocations_id</div>
<div class="mdui-card-content"><span class="mdui-m-r-2">标签</span><br>$tags_id</div>
</div>
EOF;
} else {
$data_q .= '<div class="mdui-valign mdui-m-y-5"><p class="mdui-center mdui-typo-display-1 mdui-p-y-5" style="font-weight:900;">'.$data['msg'].'</p></div>';
}
//die(curl_get($follow_address . 'type=friendship/check&_key='.$_key.'&user_id='.$user_id));
$data_w = json_decode(curl_get($follow_address . 'type=friendship/check&_key='.$_key.'&user_id='.$user_id), true);
$data_e = '';
if (isset($data_w['friendship'])) {
if ($data_w['friendship'] === 3) {
$data_e = '<button class="mdui-btn mdui-color-orange-900" id="follow"><i class="mdui-icon material-icons">person_add</i>关注</button>';
} elseif ($data_w['friendship'] === 2) {
$data_e = '<button class="mdui-btn mdui-color-green-600" id="unfollow"><span><i class="mdui-icon material-icons">person</i><i class="mdui-icon material-icons" style="position: absolute;left: 10px;top: 12px;font-size: 14px;">swap_horiz</i></span>互相关注</button>';
} elseif ($data_w['friendship'] === 1) {
$data_e = '<button class="mdui-btn mdui-color-blue-grey-400" id="unfollow"><span><i class="mdui-icon material-icons">person</i><i class="mdui-icon material-icons" style="position: absolute;left: 10px;top: 12px;font-size: 14px;">check</i></span>以关注</button>';
} elseif ($data_w['friendship'] === 0) {
$data_e = '<button class="mdui-btn mdui-color-orange-900" id="follow"><i class="mdui-icon material-icons">person_add</i>关注</button>';
}
}
head_themes('个人信息');
?>
<main class="mdui-container">
<?php echo $data_q; ?>
<div class="mdui-appbar mdui-color-white mdui-bottom-nav mdui-bottom-nav-scroll-hide">
<div class="mdui-container mdui-toolbar">
<?php echo $data_e; ?>
</div>
</div>
</main>
<script>
var $ = mdui.$;
<?php script_themes(); ?>
// 参数配置
const follow = $('#follow');
const unfollow = $('#unfollow');
// 关注
follow.on('click', function (e) {
makeAjaxRequest('POST', 'hlx2.php?type=friendship/follow', {user_id: getQuery('user_id')}, function(data) {if (data.status === 1) {mdui.alert('关注成功！', function(){flusheds();});} else {mdui.alert(data.msg);}});
});
// 取关
unfollow.on('click', function (e) {
makeAjaxRequest('POST', 'hlx2.php?type=friendship/unfollow', {user_id: getQuery('user_id')}, function(data) {if (data.status === 1) {mdui.alert('取消关注成功！', function(){flusheds();});} else {mdui.alert(data.msg);}});
});
</script>
<?php include 'loginbar.php'; ?>
</body>
</html>
