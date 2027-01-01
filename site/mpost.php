<?php require_once __DIR__ . '/jn_core.php'; ?>
<?php
if (empty($_GET['user_id']) && !empty($_GET['uid'])) { $_GET['user_id'] = $_GET['uid']; }
if (empty($_GET['user_id']) && !empty($_COOKIE['uid'])) { $_GET['user_id'] = $_COOKIE['uid']; }
if (empty($_GET['user_id']) && function_exists('jn_uid') && jn_uid() !== '') { $_GET['user_id'] = jn_uid(); }
require 'cfg2.php';
$data = json_decode(curl_get($follow_address . 'type=post/create/list&_key='.$_key.'&start='.$start.'&user_id='.$user_id), true);
$posts_data = '';
if (!isset($user_id)) {
$posts_data .= '<div class="mdui-valign mdui-m-y-5"><p class="mdui-center mdui-typo-display-1 mdui-p-y-5" style="font-weight:900;">当前页面缺少user_id参数！</p></div>';
} elseif (!$user_id) {
$posts_data .= '<div class="mdui-valign mdui-m-y-5"><p class="mdui-center mdui-typo-display-1 mdui-p-y-5" style="font-weight:900;">当前页面user_id值不能为空！</p></div>';
}
if (isset($data['posts'])) {
foreach ($data['posts'] as $post) {
$post_postID = $post['postID'];
$post_title = $post['title'];
$post_detail = $post['detail'];
$post_user_nick = $post['user']['nick'];
$psot_Time = $sort_by == 0 ? getRelativeTime($post['activeTime']) : getRelativeTime($post['createTime']);
$post_hit = $post['hit'];
$post_commentCount = $post['commentCount'];
$posts_data .= <<<EOF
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
<li class="mdui-divider mdui-m-y-0"></li>

EOF;
}
$start_data = isset($data['start']) ? $data['start'] : 0;
}
head_themes('我的帖子');
?>
<main class="mdui-container">
<div class="mdui-container" style="padding:10px 0 0">
<a class="mdui-btn mdui-btn-block mdui-color-theme-accent mdui-ripple" href="./audit.php" style="text-transform:none">审核中 / 未通过的帖子也能看 →</a>
</div>
<section class="mdui-list mdui-color-white" id="postslist"><?php echo $posts_data; ?></section>
<div class="mdui-fab-wrapper">
<div class="mdui-fab-dial mdui-fab-dial-show" style="height: auto">
<button id="scrollBtn" onclick="scrollToTop()" class="mdui-fab mdui-ripple mdui-color-blue-600"><i class="mdui-icon material-icons">arrow_upward</i></button>
</div>
</div>
</main>
<script>
var $ = mdui.$;
<?php script_themes(); ?>
// 参数配置
const scrollBtn = $('#scrollBtn');
// 参数
let isLoadtrue = true;
let isLoading = false;
let start = <?php if ($start_data) { echo $start_data;} else {echo '0';} ?>;
// 隐藏返回顶部按钮
scrollBtn.hide();
// 滚动监控
window.addEventListener('scroll', function() {if (window.pageYOffset > 600) {scrollBtn.show();} else {scrollBtn.hide();}if (window.innerHeight + window.scrollY >= document.body.offsetHeight - 100 && !isLoading) {isLoading = true;if (isLoadtrue) {loadMoreArticles();}}});
// 加载列表内容
const loadMoreArticles = () => {const dialog = mdui.dialog({content: '加载中<div class="mdui-progress"><div class="mdui-progress-indeterminate"></div></div>',});makeAjaxRequest('POST', 'hlx2.php?type=post/create/list&user_id=<?php echo $user_id;?>', {start: start}, function(data) {dialog.close();$.each(data.posts, function(index, item) {const psot_Time = <?php echo $sort_by;?> === 0 ? getRelativeTime(item.activeTime) : getRelativeTime(item.createTime);$('#postslist').append(`<a class="mdui-list-item mdui-ripple" href="<?php echo $post_z; ?>?post_id=${item.postID}"><div class="mdui-list-item-content"><div class="mdui-list-item-title mdui-list-item-one-line">${item.title}</div><div class="mdui-list-item-text mdui-list-item-two-line">${item.detail}</div><div class="mdui-list-item-text mdui-list-item-one-line"><div class="mdui-float-left">${item.user.nick} ${psot_Time}</div><div class="mdui-float-right"><i class="mdui-list-item-text mdui-icon material-icons">visibility</i>${item.hit} <i class="mdui-list-item-text mdui-icon material-icons">textsms</i>${item.commentCount}</div></div></div></a>`);});if (data.posts.length === 0) {mdui.snackbar({message: '话题内容以到底',position: 'top',});isLoadtrue = false;}start = data.start;isLoading = false;});};
</script>
</body>
</html>
