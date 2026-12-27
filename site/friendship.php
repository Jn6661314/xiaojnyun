<?php require_once __DIR__ . '/jn_core.php'; ?>
<?php
if (empty($_GET['user_id']) && !empty($_GET['uid'])) { $_GET['user_id'] = $_GET['uid']; }
if (empty($_GET['user_id']) && !empty($_COOKIE['uid'])) { $_GET['user_id'] = $_COOKIE['uid']; }
if (empty($_GET['user_id']) && function_exists('jn_uid') && jn_uid() !== '') { $_GET['user_id'] = jn_uid(); }
require 'cfg2.php';
$following = getInput('following');
$follower = getInput('follower');
/* 什么都不带时默认看自己的关注列表，别弹“参数错误” */
if ($following === null && $follower === null) { $_GET['following'] = 1; $following = 1; }
$use_follower = ($follower == true && $following != true);
$data_following = json_decode(curl_get($follow_address . 'type=friendship/following/list&_key='.$_key.'&user_id='.$user_id.'&start='.$start), true);
$data_follower = json_decode(curl_get($follow_address . 'type=friendship/follower/list&_key='.$_key.'&user_id='.$user_id.'&start='.$start), true);
$src = $use_follower ? $data_follower : $data_following;
$title_fp = $use_follower ? '粉丝列表' : '关注列表';
$data_list = '';
if (!isset($user_id)) {
$data_list .= '<div class="mdui-valign mdui-m-y-5"><p class="mdui-center mdui-typo-display-1 mdui-p-y-5" style="font-weight:900;">当前页面缺少user_id参数！</p></div>';
} elseif (!$user_id) {
$data_list .= '<div class="mdui-valign mdui-m-y-5"><p class="mdui-center mdui-typo-display-1 mdui-p-y-5" style="font-weight:900;">当前页面user_id值不能为空！</p></div>';
}
if ($following == true || $follower == true) {
foreach (isset($src['friendships']) ? $src['friendships'] : array() as $post) {
$post_user_userIDs = $post['user']['userID'];
$post_user_nick = $post['user']['nick'];
$post_user_avatar = $post['user']['avatar'];
if($post['user']['gender'] == 1){
$genders='<div class="mdui-chip mdui-color-pink-accent" style="height: 20px;"><span class="mdui-chip-icon mdui-color-pink-accent" style="width: 20px;height: 20px;line-height: 20px;vertical-align: baseline;"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-gender-female" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M8 1a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM3 5a5 5 0 1 1 5.5 4.975V12h2a.5.5 0 0 1 0 1h-2v2.5a.5.5 0 0 1-1 0V13h-2a.5.5 0 0 1 0-1h2V9.975A5 5 0 0 1 3 5z"/></svg></span><span class="mdui-chip-title" style="line-height: 20px;">'.$post['user']['age'].'</span></div>';
}else{
$genders='<div class="mdui-chip mdui-color-blue-accent" style="height: 20px;"><span class="mdui-chip-icon mdui-color-blue-accent" style="width: 20px;height: 20px;line-height: 20px;vertical-align: baseline;"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-gender-male" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M9.5 2a.5.5 0 0 1 0-1h5a.5.5 0 0 1 .5.5v5a.5.5 0 0 1-1 0V2.707L9.871 6.836a5 5 0 1 1-.707-.707L13.293 2H9.5zM6 6a4 4 0 1 0 0 8 4 4 0 0 0 0-8z"/></svg></span><span class="mdui-chip-title" style="line-height: 20px;">'.$post['user']['age'].'</span></div>';
}
$post_user_identityColor = numberToRgb(intval($post['user']['identityColor']));
$post_user_identityTitle = isset($post['user']['identityTitle']) && $post['user']['identityTitle'] ? '<div class="mdui-chip mdui-text-color-white" style="height: 20px; background-color: '.$post_user_identityColor.'"><span class="mdui-chip-title" style="line-height: 20px;">'.$post['user']['identityTitle'].'</span></div>' : ' ';
$data_list .= <<<EOF
<li class="mdui-list-item mdui-ripple" style="align-items: stretch;">
<div class="mdui-list-item-avatar" style="top: 10px;position: relative;"><a href="$user_z?user_id=$post_user_userIDs"><img src="$post_user_avatar"/></a></div>
<div class="mdui-list-item-content">
<div class="mdui-list-item-title">$post_user_nick</div>
<div class="mdui-list-item-text mdui-list-item-one-line">userID：$post_user_userIDs</div>
<div class="mdui-list-item-text">$genders $post_user_identityTitle</div>
</div>
</li>

EOF;
}
$start_data = isset($data_following['start']) ? $data_following['start'] : 0;
} elseif ($follower == true) {
$title_fp = '粉丝列表';
foreach ($data_follower['friendships'] as $post) {
$post_user_userIDs = $post['user']['userID'];
$post_user_nick = $post['user']['nick'];
$post_user_avatar = $post['user']['avatar'];
if($post['user']['gender'] == 1){
$genders='<div class="mdui-chip mdui-color-pink-accent" style="height: 20px;"><span class="mdui-chip-icon mdui-color-pink-accent" style="width: 20px;height: 20px;line-height: 20px;vertical-align: baseline;"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-gender-female" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M8 1a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM3 5a5 5 0 1 1 5.5 4.975V12h2a.5.5 0 0 1 0 1h-2v2.5a.5.5 0 0 1-1 0V13h-2a.5.5 0 0 1 0-1h2V9.975A5 5 0 0 1 3 5z"/></svg></span><span class="mdui-chip-title" style="line-height: 20px;">'.$post['user']['age'].'</span></div>';
}else{
$genders='<div class="mdui-chip mdui-color-blue-accent" style="height: 20px;"><span class="mdui-chip-icon mdui-color-blue-accent" style="width: 20px;height: 20px;line-height: 20px;vertical-align: baseline;"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-gender-male" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M9.5 2a.5.5 0 0 1 0-1h5a.5.5 0 0 1 .5.5v5a.5.5 0 0 1-1 0V2.707L9.871 6.836a5 5 0 1 1-.707-.707L13.293 2H9.5zM6 6a4 4 0 1 0 0 8 4 4 0 0 0 0-8z"/></svg></span><span class="mdui-chip-title" style="line-height: 20px;">'.$post['user']['age'].'</span></div>';
}
$post_user_identityColor = numberToRgb(intval($post['user']['identityColor']));
$post_user_identityTitle = isset($post['user']['identityTitle']) && $post['user']['identityTitle'] ? '<div class="mdui-chip mdui-text-color-white" style="height: 20px; background-color: '.$post_user_identityColor.'"><span class="mdui-chip-title" style="line-height: 20px;">'.$post['user']['identityTitle'].'</span></div>' : ' ';
$data_list .= <<<EOF
<li class="mdui-list-item mdui-ripple" style="align-items: stretch;">
<div class="mdui-list-item-avatar" style="top: 10px;position: relative;"><a href="$user_z?user_id=$post_user_userIDs"><img src="$post_user_avatar"/></a></div>
<div class="mdui-list-item-content">
<div class="mdui-list-item-title">$post_user_nick</div>
<div class="mdui-list-item-text mdui-list-item-one-line">userID：$post_user_userIDs</div>
<div class="mdui-list-item-text">$genders $post_user_identityTitle</div>
</div>
</li>

EOF;
}
$start_data = isset($data_follower['start']) ? $data_follower['start'] : 0;
} else {
$title_fp = '页面错误';
$data_list .= '<div class="mdui-valign mdui-m-y-5"><p class="mdui-center mdui-typo-display-1 mdui-p-y-5" style="font-weight:900;">该页面出现参数错误！</p></div>';
}
head_themes($title_fp);
?>
<main class="mdui-container">
<section class="mdui-list mdui-color-white" id="postslist"><?php echo $data_list; ?></section>
</main>
<div class="mdui-fab-wrapper">
<div class="mdui-fab-dial mdui-fab-dial-show" style="height: auto">
<button id="scrollBtn" onclick="scrollToTop()" class="mdui-fab mdui-ripple mdui-color-blue-600"><i class="mdui-icon material-icons">arrow_upward</i></button>
</div>
</div>
<script>
var $ = mdui.$;
<?php script_themes(); ?>
// 参数配置
const scrollBtn = $('#scrollBtn');
// 参数
let isLoadtrue = true;
let isLoading = false;
let start = <?php if(isset($start_data)){echo $start_data;}else{echo '0';} ?>;
// 隐藏返回顶部按钮
scrollBtn.hide();
// 滚动监控
window.addEventListener('scroll', function() {if (window.pageYOffset > 600) {scrollBtn.show();} else {scrollBtn.hide();}if (window.innerHeight + window.scrollY >= document.body.offsetHeight - 100 && !isLoading) {isLoading = true;if (isLoadtrue) {loadMoreArticles();}}});
// 加载列表内容
<?php
if ($following == true) { ?>
const loadMoreArticles = () => {const dialog = mdui.dialog({content: '加载中<div class="mdui-progress"><div class="mdui-progress-indeterminate"></div></div>',});makeAjaxRequest('POST', 'hlx2.php?type=friendship/following/list&user_id=<?php echo $user_id; ?>', {start: start}, function(data) {dialog.close();$.each(data.friendships, function(index, item) {const genders = (item.user.gender == 1) ? '<div class="mdui-chip mdui-color-pink-accent" style="height: 20px;"><span class="mdui-chip-icon mdui-color-pink-accent" style="width: 20px;height: 20px;line-height: 20px;vertical-align: baseline;"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-gender-female" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M8 1a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM3 5a5 5 0 1 1 5.5 4.975V12h2a.5.5 0 0 1 0 1h-2v2.5a.5.5 0 0 1-1 0V13h-2a.5.5 0 0 1 0-1h2V9.975A5 5 0 0 1 3 5z"/></svg></span><span class="mdui-chip-title" style="line-height: 20px;">'+item.user.age+'</span></div>' : '<div class="mdui-chip mdui-color-blue-accent" style="height: 20px;"><span class="mdui-chip-icon mdui-color-blue-accent" style="width: 20px;height: 20px;line-height: 20px;vertical-align: baseline;"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-gender-male" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M9.5 2a.5.5 0 0 1 0-1h5a.5.5 0 0 1 .5.5v5a.5.5 0 0 1-1 0V2.707L9.871 6.836a5 5 0 1 1-.707-.707L13.293 2H9.5zM6 6a4 4 0 1 0 0 8 4 4 0 0 0 0-8z"/></svg></span><span class="mdui-chip-title" style="line-height: 20px;">'+item.user.age+'</span></div>';const post_user_identityTitle = item.user.identityTitle ? '<div class="mdui-chip mdui-text-color-white" style="height: 20px;background-color: '+numberToRgb(item.user.identityColor)+'"><span class="mdui-chip-title" style="line-height: 20px;">'+item.user.identityTitle+'</span></div>' : ' ';$('#postslist').append(`<li class="mdui-list-item mdui-ripple" style="align-items: stretch;"><div class="mdui-list-item-avatar" style="top: 10px;position: relative;"><a href="<?php echo $user_z; ?>?user_id=${item.user.userID}"><img src="${item.user.avatar}"/></a></div><div class="mdui-list-item-content"><div class="mdui-list-item-title">${item.user.nick}</div><div class="mdui-list-item-text mdui-list-item-one-line">userID：${item.user.userID}</div><div class="mdui-list-item-text">${genders} ${post_user_identityTitle}</div></div></li>`);});if (data.friendships.length === 0) {mdui.snackbar({message: '关注列表以到底',position: 'top',});isLoadtrue = false;}start = data.start;isLoading = false;});};
<?php } elseif ($follower == true) { ?>
const loadMoreArticles = () => {const dialog = mdui.dialog({content: '加载中<div class="mdui-progress"><div class="mdui-progress-indeterminate"></div></div>',});makeAjaxRequest('POST', 'hlx2.php?type=friendship/follower/list&user_id=<?php echo $user_id; ?>', {start: start}, function(data) {dialog.close();$.each(data.friendships, function(index, item) {const genders = (item.user.gender == 1) ? '<div class="mdui-chip mdui-color-pink-accent" style="height: 20px;"><span class="mdui-chip-icon mdui-color-pink-accent" style="width: 20px;height: 20px;line-height: 20px;vertical-align: baseline;"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-gender-female" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M8 1a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM3 5a5 5 0 1 1 5.5 4.975V12h2a.5.5 0 0 1 0 1h-2v2.5a.5.5 0 0 1-1 0V13h-2a.5.5 0 0 1 0-1h2V9.975A5 5 0 0 1 3 5z"/></svg></span><span class="mdui-chip-title" style="line-height: 20px;">'+item.user.age+'</span></div>' : '<div class="mdui-chip mdui-color-blue-accent" style="height: 20px;"><span class="mdui-chip-icon mdui-color-blue-accent" style="width: 20px;height: 20px;line-height: 20px;vertical-align: baseline;"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-gender-male" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M9.5 2a.5.5 0 0 1 0-1h5a.5.5 0 0 1 .5.5v5a.5.5 0 0 1-1 0V2.707L9.871 6.836a5 5 0 1 1-.707-.707L13.293 2H9.5zM6 6a4 4 0 1 0 0 8 4 4 0 0 0 0-8z"/></svg></span><span class="mdui-chip-title" style="line-height: 20px;">'+item.user.age+'</span></div>';const post_user_identityTitle = item.user.identityTitle ? '<div class="mdui-chip mdui-text-color-white" style="height: 20px;background-color: '+numberToRgb(item.user.identityColor)+'"><span class="mdui-chip-title" style="line-height: 20px;">'+item.user.identityTitle+'</span></div>' : ' ';$('#postslist').append(`<li class="mdui-list-item mdui-ripple" style="align-items: stretch;"><div class="mdui-list-item-avatar" style="top: 10px;position: relative;"><a href="<?php echo $user_z; ?>?user_id=${item.user.userID}"><img src="${item.user.avatar}"/></a></div><div class="mdui-list-item-content"><div class="mdui-list-item-title">${item.user.nick}</div><div class="mdui-list-item-text mdui-list-item-one-line">userID：${item.user.userID}</div><div class="mdui-list-item-text">${genders} ${post_user_identityTitle}</div></div></li>`);});if (data.friendships.length === 0) {mdui.snackbar({message: '粉丝列表以到底',position: 'top',});isLoadtrue = false;}start = data.start;isLoading = false;});};
<?php } ?>
</script>
</body>
</html>
