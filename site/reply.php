<?php require_once __DIR__ . '/jn_core.php'; ?>
<?php
if (empty($_GET['user_id']) && !empty($_GET['uid'])) { $_GET['user_id'] = $_GET['uid']; }
if (empty($_GET['user_id']) && !empty($_COOKIE['uid'])) { $_GET['user_id'] = $_COOKIE['uid']; }
if (empty($_GET['user_id']) && function_exists('jn_uid') && jn_uid() !== '') { $_GET['user_id'] = jn_uid(); }
require 'cfg2.php';
$data = json_decode(curl_get($follow_address . 'type=comment/create/list&_key='.$_key.'&start='.$start.'&user_id='.$user_id), true);
$comments_data = '';
if (isset($data['comments'])) {
foreach ($data['comments'] as $post) {
$post_commentID = $post['commentID'];
$post_text = str_replace("\n", "<br>", $post['text']);
$post_user_userIDs = $post['user']['userID'];
$post_user_nick = $post['user']['nick'];
$post_user_avatar = $post['user']['avatar'];
$post_post_postID = $post['post']['postID'];
$post_post_title = $post['post']['title'];
$post_category_title = $post['category']['title'];
if($post['user']['gender'] == 1){
$genders='<div class="mdui-chip mdui-color-pink-accent" style="height: 20px;"><span class="mdui-chip-icon mdui-color-pink-accent" style="width: 20px;height: 20px;line-height: 20px;vertical-align: baseline;"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-gender-female" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M8 1a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM3 5a5 5 0 1 1 5.5 4.975V12h2a.5.5 0 0 1 0 1h-2v2.5a.5.5 0 0 1-1 0V13h-2a.5.5 0 0 1 0-1h2V9.975A5 5 0 0 1 3 5z"/></svg></span><span class="mdui-chip-title" style="line-height: 20px;">'.$post['user']['age'].'</span></div>';
}else{
$genders='<div class="mdui-chip mdui-color-blue-accent" style="height: 20px;"><span class="mdui-chip-icon mdui-color-blue-accent" style="width: 20px;height: 20px;line-height: 20px;vertical-align: baseline;"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-gender-male" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M9.5 2a.5.5 0 0 1 0-1h5a.5.5 0 0 1 .5.5v5a.5.5 0 0 1-1 0V2.707L9.871 6.836a5 5 0 1 1-.707-.707L13.293 2H9.5zM6 6a4 4 0 1 0 0 8 4 4 0 0 0 0-8z"/></svg></span><span class="mdui-chip-title" style="line-height: 20px;">'.$post['user']['age'].'</span></div>';
}
$post_user_identityColor = numberToRgb(intval($post['user']['identityColor']));
$post_user_identityTitle = isset($post['user']['identityTitle']) && $post['user']['identityTitle'] ? '<div class="mdui-chip mdui-text-color-white" style="height: 20px; background-color: '.$post_user_identityColor.'"><span class="mdui-chip-title" style="line-height: 20px;">'.$post['user']['identityTitle'].'</span></div>' : ' ';
$psot_createTime = getRelativeTime($post['createTime']);
$post_imagess ='';
if (isset($post['images'])) {
foreach($post['images'] as $img){$post_imagess .='<img class="mdui-img-rounded mdui-m-b-1 mdui-m-r-1" src="'.$img.'" width="80" height="80" style="object-fit: cover;"/>';}
}
$post_refComment = '';
if (isset($post['refComment'])) {
$post_refComment_nick = $post['refComment']['nick'];
$post_refComment_text = $post['refComment']['text'];
$post_refComment .= '<div class="mdui-color-grey-100 mdui-p-a-1"><div class="mdui-list-item-text mdui-list-item-one-line">回复 '.$post_refComment_nick.'</div><div class="mdui-list-item-text mdui-list-item-one-line">'.$post_refComment_text.'</div></div>';
} elseif ($post['remindUsers'] != null) {
$post_remindUsers_nick = $post['remindUsers']['nick'];
$post_refComment .= '<div class="mdui-color-grey-100 mdui-p-a-1"><div class="mdui-list-item-text mdui-list-item-one-line">'.$post_remindUsers_nick.'的评论@我</div><div class="mdui-list-item-text mdui-list-item-one-line">'.$post_post_title.'</div></div>';
}
$comments_data .= <<<EOF
<li class="mdui-list-item mdui-ripple" onclick="wpostID($post_post_postID)" style="align-items: stretch;">
<div class="mdui-list-item-avatar" style="top: 10px;position: relative;"><a href="$user_z?user_id=$post_user_userIDs"><img src="$post_user_avatar"/></a></div>
<div class="mdui-list-item-content">
<div class="mdui-list-item-title">$post_user_nick</div>
<div class="mdui-list-item-text mdui-list-item-one-line">$genders $post_user_identityTitle</div>
<div class="mdui-list-item-text mdui-list-item-one-line">$psot_createTime</div>
<div class="mdui-list-item-text mdui-text-color-black">$post_refComment $post_text</div>
<div class="mdui-list-item-text">$post_imagess</div>
<div class="mdui-list-item-text mdui-text-color-black">
<div class="mdui-color-grey-100 mdui-p-a-1">
<div class="mdui-list-item-text mdui-list-item-one-line">原帖：$post_post_title</div>
<div class="mdui-list-item-text mdui-list-item-one-line">版块：$post_category_title</div>
</div>
</div>
</div>
</li>

EOF;
}
$start_data = isset($data['start']) ? $data['start'] : 0;
}
head_themes('我的回复');
?>
<main class="mdui-container">
<section class="mdui-list mdui-color-white" id="postslist"><?php echo $comments_data; ?></section>
<div class="mdui-fab-wrapper">
<div class="mdui-fab-dial mdui-fab-dial-show" style="height: auto">
<button id="scrollBtn" onclick="scrollToTop()" class="mdui-fab mdui-ripple mdui-color-blue-600"><i class="mdui-icon material-icons">arrow_upward</i></button>
</div>
</div>
</main>
<script>
var $ = mdui.$;
<?php script_themes(); ?>
const wpostID = (postid) => {
window.location.href = '<?php echo $post_z; ?>?post_id='+postid;
};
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
const loadMoreArticles = () => {const dialog = mdui.dialog({content: '加载中<div class="mdui-progress"><div class="mdui-progress-indeterminate"></div></div>',});makeAjaxRequest('POST', 'hlx2.php?type=comment/create/list&user_id=<?php echo $user_id;?>', {start: start}, function(data) {dialog.close();
$.each(data.comments, function(index, item) {
    const genders = (item.user.gender == 1) ? '<div class="mdui-chip mdui-color-pink-accent" style="height: 20px;"><span class="mdui-chip-icon mdui-color-pink-accent" style="width: 20px;height: 20px;line-height: 20px;vertical-align: baseline;"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-gender-female" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M8 1a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM3 5a5 5 0 1 1 5.5 4.975V12h2a.5.5 0 0 1 0 1h-2v2.5a.5.5 0 0 1-1 0V13h-2a.5.5 0 0 1 0-1h2V9.975A5 5 0 0 1 3 5z"/></svg></span><span class="mdui-chip-title" style="line-height: 20px;">'+item.user.age+'</span></div>' : '<div class="mdui-chip mdui-color-blue-accent" style="height: 20px;"><span class="mdui-chip-icon mdui-color-blue-accent" style="width: 20px;height: 20px;line-height: 20px;vertical-align: baseline;"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-gender-male" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M9.5 2a.5.5 0 0 1 0-1h5a.5.5 0 0 1 .5.5v5a.5.5 0 0 1-1 0V2.707L9.871 6.836a5 5 0 1 1-.707-.707L13.293 2H9.5zM6 6a4 4 0 1 0 0 8 4 4 0 0 0 0-8z"/></svg></span><span class="mdui-chip-title" style="line-height: 20px;">'+item.user.age+'</span></div>';const post_user_identityTitle = item.user.identityTitle ? '<div class="mdui-chip mdui-text-color-white" style="height: 20px;background-color: '+numberToRgb(item.user.identityColor)+'"><span class="mdui-chip-title" style="line-height: 20px;">'+item.user.identityTitle+'</span></div>' : ' ';
let post_imagess='';if(item.images){item.images.forEach(img=>{post_imagess+=`<img class="mdui-img-rounded mdui-m-b-1 mdui-m-r-1"src="${img}"width="80"height="80"style="object-fit: cover;"/>`;})}

const post_refComment = item.refComment ? `<div class="mdui-color-grey-100 mdui-p-a-1"><div class="mdui-list-item-text mdui-list-item-one-line">回复 ${item.refComment.nick}</div><div class="mdui-list-item-text mdui-list-item-one-line">${item.refComment.text}</div></div>` : '';
    $('#postslist').append(`
    <li class="mdui-list-item mdui-ripple" onclick="wpostID(${item.postID})" href="<?php echo $post_z; ?>?post_id=${item.postID}" style="align-items: stretch;">
<div class="mdui-list-item-avatar" style="top: 10px;position: relative;"><a href=""<?php echo $user_z; ?>?user_id=${item.user.userID}"><img src="${item.user.avatar}"/></a></div>
<div class="mdui-list-item-content">
<div class="mdui-list-item-title">${item.user.nick}</div>
<div class="mdui-list-item-text mdui-list-item-one-line">${genders} ${post_user_identityTitle}</div>
<div class="mdui-list-item-text mdui-list-item-one-line">${getRelativeTime(item.createTime)}</div>
<div class="mdui-list-item-text mdui-text-color-black">${item.text.replace(/\n/g, "<br>")}</div>
<div class="mdui-list-item-text">${post_imagess}</div>
<div class="mdui-list-item-text mdui-text-color-black">


<div class="mdui-color-grey-100 mdui-p-a-1">
<div class="mdui-list-item-text mdui-list-item-one-line">原帖：${item.post.title}</div>
<div class="mdui-list-item-text mdui-list-item-one-line">版块：${item.category.title}</div>
</div>


</div>
</div>
</li>
`);});

if (data.comments.length === 0) {mdui.snackbar({message: '话题内容以到底',position: 'top',});isLoadtrue = false;}start = data.start;isLoading = false;});};

</script>
</body>
</html>
