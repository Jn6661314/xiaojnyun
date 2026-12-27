<?php require_once __DIR__ . '/jn_core.php'; ?>
<?php require 'cfg2.php';

$group = getInput('group');
$favorite = getInput('favorite');
/* 没带任何参数时默认看「我的收藏」，不要弹“参数错误” */
if ($favorite === null && $group === null) $favorite = 1;
/* 没带 user_id 时用自己的 */
if (empty($user_id) && jn_uid() !== '') { $user_id = jn_uid(); $GLOBALS['user_id'] = $user_id; }
/* 分组接口对新客户端已不可用（返回 103），直接跳过，避免整页报错 */
$data = array('status' => 0, 'postFavoriteInfos' => array());
$data_q = json_decode(curl_get($follow_address . 'type=post/favorite/list&_key='.$_key.'&start='.$start.'&user_id='.$user_id.'&groupId='.$groupId), true);
$data_list = '';
if (isset($favorite)) {
foreach ($data_q['posts'] as $post) {
$post_postID = $post['postID'];
$post_title = $post['title'];
$post_detail = $post['detail'];
$post_user_nick = isset($post['user']['nick']) ? $post['user']['nick'] : '';
$psot_Time = isset($post['createTime']) ? getRelativeTime($post['createTime']) : '';
$post_hit = $post['hit'];
$post_commentCount = $post['commentCount'];
$data_list .= <<<EOF
<a class="mdui-list-item mdui-ripple" href="$post_z?post_id=$post_postID">
<div class="mdui-list-item-content">
<div class="mdui-list-item-title mdui-list-item-one-line">$post_title</div>
<div class="mdui-list-item-text mdui-list-item-two-line">$post_detail</div>
<div class="mdui-list-item-text mdui-list-item-one-line">
<div class="mdui-float-left">$post_user_nick $psot_Time</div>
<div class="mdui-float-right"><i class="mdui-list-item-text mdui-icon material-icons">visibility</i>$post_hit <i class="mdui-list-item-text mdui-icon material-icons">textsms</i>$post_commentCount</div>
</div>
</div>
</a>

EOF;
}
$start_data = isset($data_q['start']) ? $data_q['start'] : 0;
} elseif (isset($group)) {
if (isset($data['postFavoriteInfos'])) {
foreach ($data['postFavoriteInfos'] as $post) {
$post_id = $post['id'];
$post_title = $post['title'];
$post_context = $post['context'];
$post_imageUrl = !empty($post['imageUrl']) ? $post['imageUrl'] : './themes/icon.png';
$post_count = $post['count'];
$post_createTime = $post['createTime'];
$data_list .= <<<EOF
<a class="mdui-list-item mdui-ripple" href="$favorites_z?favorite&groupId=$post_id&user_id=$user_id">
<div class="mdui-list-item-avatar" style="min-width: 80px;max-width: 80px;height: 80px;"><img src="$post_imageUrl"/></div>
<span style="position: absolute;text-align: center;min-width: 80px;max-width: 80px;margin-bottom: -65px;background-color: #ffffff8a;">$post_count</span>
<div class="mdui-list-item-content">
<div class="mdui-list-item-title mdui-list-item-one-line">$post_title</div>
<div class="mdui-list-item-text mdui-list-item-two-line">$post_context</div>
</div>
</a>

EOF;
}
$start_data = isset($data['start']) ? $data['start'] : 0;
} else {
$data_list .= '<div class="mdui-valign mdui-m-y-5"><p class="mdui-center mdui-typo-display-1 mdui-p-y-5" style="font-weight:900;">'.$data['msg'].'！</p></div>';
}
} else {
$data_list .= '<div class="mdui-valign mdui-m-y-5"><p class="mdui-center mdui-typo-display-1 mdui-p-y-5" style="font-weight:900;">该页面出现参数错误！</p></div>';
}
head_themes('我的收藏');
?>
<main class="mdui-container">
<section class="mdui-list mdui-color-white" id="postslist"><?php echo $data_list; ?></section>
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
let start = <?php if (isset($start_data)) { echo $start_data;} else {echo '0';} ?>;
// 隐藏返回顶部按钮
scrollBtn.hide();
// 滚动监控
window.addEventListener('scroll', function() {if (window.pageYOffset > 600) {scrollBtn.show();} else {scrollBtn.hide();}if (window.innerHeight + window.scrollY >= document.body.offsetHeight - 100 && !isLoading) {isLoading = true;if (isLoadtrue) {loadMoreArticles();}}});
// 加载列表内容
<?php if (isset($favorite)) { ?>
const loadMoreArticles = () => {const dialog = mdui.dialog({content: '加载中<div class="mdui-progress"><div class="mdui-progress-indeterminate"></div></div>',});makeAjaxRequest('POST', 'hlx2.php?type=post/favorite/list&user_id=<?php echo $user_id;?>&groupId=<?php echo $groupId;?>', {start: start}, function(data) {dialog.close();$.each(data.posts, function(index, item) {const nick = item.user.nick ? item.user.nick : '';const psot_Time = item.createTime ? getRelativeTime(item.createTime) : '';$('#postslist').append(`<a class="mdui-list-item mdui-ripple" href="<?php echo $post_z; ?>?post_id=${item.postID}"><div class="mdui-list-item-content"><div class="mdui-list-item-title mdui-list-item-one-line">${item.title}</div><div class="mdui-list-item-text mdui-list-item-two-line">${item.detail}</div><div class="mdui-list-item-text mdui-list-item-one-line"><div class="mdui-float-left">${nick} ${psot_Time}</div><div class="mdui-float-right"><i class="mdui-list-item-text mdui-icon material-icons">visibility</i>${item.hit} <i class="mdui-list-item-text mdui-icon material-icons">textsms</i>${item.commentCount}</div></div></div></a>`);});if (data.posts.length === 0) {mdui.snackbar({message: '话题内容以到底',position: 'top',});isLoadtrue = false;}start = data.start;isLoading = false;});};
<?php } elseif (isset($group)) { ?>
const loadMoreArticles = () => {const dialog = mdui.dialog({content: '加载中<div class="mdui-progress"><div class="mdui-progress-indeterminate"></div></div>',});makeAjaxRequest('POST', 'hlx2.php?type=favorite/group/list&user_id=<?php echo $user_id;?>', {start: start}, function(data) {dialog.close();$.each(data.postFavoriteInfos, function(index, item) {$('#postslist').append(`<a class="mdui-list-item mdui-ripple" href="<?php echo $favorites_z; ?>?favorite&groupId=${item.id}&user_id=<?php echo $user_id; ?>"><div class="mdui-list-item-avatar" style="min-width: 80px;max-width: 80px;height: 80px;"><img src="${item.imageUrl}"/></div><span style="position: absolute;text-align: center;min-width: 80px;max-width: 80px;margin-bottom: -65px;background-color: #ffffff8a;">${item.count}</span><div class="mdui-list-item-content"><div class="mdui-list-item-title mdui-list-item-one-line">${item.title}</div><div class="mdui-list-item-text mdui-list-item-two-line">${item.context}</div></div></a>`);});if (data.postFavoriteInfos.length === 0) {mdui.snackbar({message: '话题内容以到底',position: 'top',});isLoadtrue = false;}start = data.start;isLoading = false;});};
<?php } ?>
</script>
</body>
</html>
