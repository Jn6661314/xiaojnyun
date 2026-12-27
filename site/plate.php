<?php require_once __DIR__ . '/jn_core.php'; ?>
<?php require 'cfg2.php';
/* 直接进来没带 cat_id 时给默认板块，避免整页只剩“缺少参数” */
if (!isset($_GET['cat_id']) || $_GET['cat_id'] === '') { $_GET['cat_id'] = '94'; $cat_id = '94'; }
//die(curl_get($follow_address . 'type=post/list&_key='.$_key.'&cat_id='.$cat_id.'&tag_id='.$tag_id.'&start='.$start.'&sort_by='.$sort_by));
$data = json_decode(curl_get($follow_address . 'type=post/list&_key='.$_key.'&cat_id='.$cat_id.'&tag_id='.$tag_id.'&start='.$start.'&sort_by='.$sort_by), true);
$data_q = json_decode(curl_get($follow_address . 'type=activity/list&_key='.$_key.'&start='.$start), true);
$data_w = json_decode(curl_get($follow_address . 'type=category/detail&_key='.$_key.'&cat_id='.$cat_id), true);
$category_data = '';
if (isset($data['category'])) {
$category_icon = $data['category']['icon'];
$category_title = $data['category']['title'];
$category_viewCountFormated = $data['category']['viewCountFormated'];
$category_postCountFormated = $data['category']['postCountFormated'];
$category_moderator = '';
if (isset($data['category']['moderator'])) {
foreach ($data['category']['moderator'] as $post) {
$post_userID = $post['userID'];
$post_nick = $post['nick'];
$post_avatar = $post['avatar'];
$category_moderator .= '<a class="mdui-m-l-1" href="'.$user_z.'?user_id='.$post_userID.'" title="'.$post_nick.'"><img style="width: 40px;height: 40px;border-radius: 10px;" src="'.$post_avatar.'" alt="'.$post_nick.'"/></a>';
}
}
$weightAndTopPost_description = '';
if (isset($data['weightAndTopPost'])) {
foreach ($data['weightAndTopPost'] as $post) {
$post_postID = $post['postID'];
$post_title = $post['title'];
$weightAndTopPost_description .= '<a class="mdui-list-item mdui-ripple" href="'.$post_z.'?post_id='.$post_postID.'" title="'.$post_title.'">'.$post_title.'</a>';
}
}
$category_tags = '';
if (isset($data['category']['tags']) && $data['category']['tags']) {
$category_tags .= '<div class="mdui-tab mdui-color-white">';
foreach ($data['category']['tags'] as $post) {
$post_ID = $post['ID'];
$post_name = $post['name'];
$active = ($post_ID == $tag_id) ? ' mdui-tab-active' : '';
$category_tags .= '<a class="mdui-m-l-1'.$active.'" href="'.$plate_z.'?cat_id='.$cat_id.'&tag_id='.$post_ID.'&sort_by='.$sort_by.'" title="'.$post_name.'">'.$post_name.'</a>';
}
$category_tags .= '</div>';
}
if($sort_by == 0) {
$choose = '按回复时间';
} else if($sort_by == 2) {
$choose = '按版本精华';
} else if($sort_by == 1) {
$choose = '按发布时间';
}
$category_data .= <<<EOF
<div class="mdui-card">
<div class="mdui-card-header">
<img class="mdui-card-header-avatar" src="$category_icon"/>
<div class="mdui-card-header-title">$category_title</div>
<div class="mdui-card-header-subtitle">热度<span class="mdui-text-color-green-accent mdui-m-l-1 mdui-m-r-3">$category_viewCountFormated</span>话题<span class="mdui-text-color-green-accent mdui-m-l-1">$category_postCountFormated</span></div>
<div class="mdui-card-header-title">$category_moderator</div>
</div>
</div>
<div class="mdui-hidden">
<div id="Select_a_sort_method"><button class="mdui-btn mdui-color-theme-accent" mdui-menu="{target: '#choose'}">$choose</button><ul class="mdui-menu" id="choose"><li class="mdui-menu-item"><a href="$plate_z?cat_id=$cat_id&tag_id=$tag_id&sort_by=0" class="mdui-ripple">按回复时间</a></li><li class="mdui-menu-item"><a href="$plate_z?cat_id=$cat_id&tag_id=$tag_id&sort_by=2" class="mdui-ripple">按版本精华</a></li><li class="mdui-menu-item"><a href="$plate_z?cat_id=$cat_id&tag_id=$tag_id&sort_by=1" class="mdui-ripple">按发布时间</a></li></ul></div>
</div>
<section class="mdui-row-xs-2 mdui-row-gapless" style="margin-right: 0px;margin-left: 0px;">
<div class="mdui-col"><a href="javascript:mdui.alert('作者完善，功能遥遥无期');" class="mdui-btn mdui-btn-block mdui-color-grey-100 mdui-ripple" style="border-radius: 0px;">达人堂（未开放）</a></div>
<div class="mdui-col"><a href="javascript:mdui.alert('都有一键签到了，单独签到无需使用');" class="mdui-btn mdui-btn-block mdui-color-grey-100 mdui-ripple" style="border-radius: 0px;">签到（未开放）</a></div>
<div class="mdui-col"><a href="javascript:;" onclick="jumpPost($cat_id)" class="mdui-btn mdui-btn-block mdui-color-grey-100 mdui-ripple" style="border-radius: 0px;">葫芦侠(APP内)打开板块</a></div>
<div class="mdui-col"><a href="javascript:;" onclick="post($cat_id)" class="mdui-btn mdui-btn-block mdui-color-grey-100 mdui-ripple" style="border-radius: 0px;">葫芦侠(APP内)打开发帖</a></div>
</section>
<section class="mdui-list mdui-color-white">
$weightAndTopPost_description
</section>
<div class="mdui-m-y-2"></div>
$category_tags

EOF;
}
$posts_data = '';
if (!isset($cat_id)) {
$posts_data .= '<div class="mdui-valign mdui-m-y-5"><p class="mdui-center mdui-typo-display-1 mdui-p-y-5" style="font-weight:900;">当前页面缺少cat_id参数！</p></div>';
} elseif ($cat_id == null) {
$posts_data .= '<div class="mdui-valign mdui-m-y-5"><p class="mdui-center mdui-typo-display-1 mdui-p-y-5" style="font-weight:900;">当前页面cat_id参数不能为空！</p></div>';
} else {
if ($cat_id == 94) {
if (isset($data_q['list'])) {
foreach ($data_q['list'] as $post) {
if (preg_match('/^[0-9]+$/', $post['jump_mode'])) {
$post_jump_mode = $post_z.'?post_id='.$post['jump_mode'];
}else{
$post_jump_mode = $post['jump_mode'];
}
$post_title = $post['title'];
$post_synopsis = $post['synopsis'];
$post_picture_url = $post['picture_url'];
$psot_Time = getRelativeTime($post['startTime']);
$posts_data .= <<<EOF
<a class="mdui-list-item mdui-ripple" href="$post_jump_mode">
<div class="mdui-list-item-content">
<div class="mdui-list-item-title mdui-list-item-one-line">$post_title</div>
<div class="mdui-list-item-text mdui-list-item-two-line">$post_synopsis</div>
<div class="mdui-list-item-text mdui-list-item-one-line">
<div class="mdui-float-left">$psot_Time</div>
</div>
</div>
</a>
<li class="mdui-divider mdui-m-y-0"></li>

EOF;
}
}
$start_data = isset($data_q['start']) ? $data_q['start'] : 0;
} else {
if (isset($data['posts']) && $data['posts'] !== []) {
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
$start_data = isset($data['start']) ? ($data['start'] ? $data['start'] : 0) : 0;
} else {
$posts_data .= '<div class="mdui-valign mdui-m-y-5"><p class="mdui-center mdui-typo-display-1 mdui-p-y-5" style="font-weight:900;">当前页面列表内容为空！</p></div>';
}
}
}
$tags_text ='';
if (isset($data_w['tags'])) {
foreach ($data_w['tags'] as $post) {
$tags_text .= '<div class="mdui-col"><label class="mdui-radio"><input type="radio" name="tagID" value="'.$post['tagID'].'"/><i class="mdui-radio-icon"></i>'.$post['tagName'].'</label></div>';
}
} elseif ($cat_id == 2) {
$tags_text .= '<div class="mdui-col"><label class="mdui-radio"><input type="radio" name="tagID" value="-1"/><i class="mdui-radio-icon"></i>默认选择</label></div>';
}
$head_title = isset($category_title) ? $category_title : (($cat_id == 0) ? '我的关注' : '错误');
head_themes($head_title,' - 在线版');
?>
<main class="mdui-container">
<?php echo $category_data; ?>
<section class="mdui-list mdui-color-white" id="postslist"><?php echo $posts_data; ?></section>
<div class="mdui-dialog" id="Publish_content">
<div class="mdui-dialog-title">发布新话题</div>
<div class="mdui-dialog-content">
<div class="mdui-textfield"><input class="mdui-textfield-input" type="text" name="q_title" placeholder="请输入标题， 5-32个字符" maxlength="32"/></div>
<div class="mdui-textfield"><textarea class="mdui-textfield-input" rows="10" name="q_detail" placeholder="请输入正文，5-10000个字符"></textarea></div>
<div class="mdui-row mdui-row-xs-3 mdui-row-lg-4 mdui-row-gapless"><div>选择版块分区</div><form name="q_tag_id"><?php echo $tags_text; ?></form></div>
<form class="mdui-textfield" action="#" method="POST" enctype="multipart/form-data" id="upload-form">
<label class="mdui-textfield-label">选择一个图像文件：</label>
<input class="mdui-textfield-input" type="file" id="file" name="image" accept="image/*"><br>
<input class="mdui-btn mdui-color-blue-a700 mdui-ripple" type="submit" value="上传">
</form>
<div class="mdui-textfield"><input class="mdui-textfield-input" type="text" name="q_images" placeholder="images参数，不知道不用填" /></div>
<div class="mdui-textfield"><input class="mdui-textfield-input" type="text" name="q_user_ids" placeholder="user_ids参数，不知道不用填" /></div>
<div class="mdui-textfield"><input class="mdui-textfield-input" type="text" name="q_recommendTopics" placeholder="recommendTopics参数，不知道不用填" /></div>
</div>
<div class="mdui-dialog-actions">
<button class="mdui-btn mdui-color-deep-orange-600 mdui-ripple" mdui-dialog-close>取消</button>
<button class="mdui-btn mdui-color-green-600 mdui-ripple" mdui-dialog-confirm>发布内容</button>
</div>
</div>
<div class="mdui-fab-wrapper">
<div class="mdui-fab-dial mdui-fab-dial-show" style="height: auto">
<button id="publish" class="mdui-fab mdui-ripple mdui-color-light-green-800" mdui-dialog="{target: '#Publish_content'}"><i class="mdui-icon material-icons">border_color</i></button>
<button id="scrollBtn" onclick="scrollToTop()" class="mdui-fab mdui-ripple mdui-color-blue-600"><i class="mdui-icon material-icons">arrow_upward</i></button>
</div>
</div>
</main>
<script>
var $ = mdui.$;
<?php script_themes(); ?>
// 参数配置
const expand = $('#expand');
const Select_a_sort_method = $('#Select_a_sort_method');
const publish = $('#publish');
const scrollBtn = $('#scrollBtn');
const form = document.getElementById('upload-form');
const fileInput = document.getElementById('file');
// 参数
let imgdata_id = 0;
let imgdata = '';
let isLoading = false;
let start = <?php if (isset($start_data)) { echo $start_data;} else {echo '0';} ?>;
// 隐藏返回顶部按钮
scrollBtn.hide();
// 滚动监控
window.addEventListener('scroll', function() {if (window.pageYOffset > 600) {scrollBtn.show();} else {scrollBtn.hide();}if (window.innerHeight + window.scrollY >= document.body.offsetHeight - 100 && !isLoading) {isLoading = true;loadMoreArticles();}});
// 隐藏单独版块发布按钮
if (getQuery('cat_id') == 0 || getQuery('cat_id') == 94 || getQuery('cat_id') == null) {publish.hide();} else {expand.empty();Select_a_sort_method.appendTo(expand);}
// 加载列表内容
<?php if ($cat_id == 94) { ?>
const loadMoreArticles = () => {const dialog = mdui.dialog({content: '加载中<div class="mdui-progress"><div class="mdui-progress-indeterminate"></div></div>',});makeAjaxRequest('POST', 'hlx2.php?type=activity/list', {start: start}, function(data) {dialog.close();$.each(data.list, function(index, item) {const psot_Time = getRelativeTime(item.startTime);const post_jump_mode = isPureNumber(item.jump_mode) ? '<?php echo $post_z; ?>?post_id=' + item.jump_mode : item.jump_mode;$('#postslist').append(`<a class="mdui-list-item mdui-ripple" href="${post_jump_mode}"><div class="mdui-list-item-content"><div class="mdui-list-item-title mdui-list-item-one-line">${item.title}</div><div class="mdui-list-item-text mdui-list-item-two-line">${item.synopsis}</div><div class="mdui-list-item-text mdui-list-item-one-line"><div class="mdui-float-left">${psot_Time}</div></div></div></a><li class="mdui-divider mdui-m-y-0"></li>`);});if (data.list.length === 0) {mdui.snackbar({message: '话题内容以到底',position: 'top',});}start = data.start;isLoading = false;});};
<?php } else { ?>
const loadMoreArticles = () => {const dialog = mdui.dialog({content: '加载中<div class="mdui-progress"><div class="mdui-progress-indeterminate"></div></div>',});makeAjaxRequest('POST', 'hlx2.php?type=post/list&cat_id=<?php echo $cat_id;?>&tag_id=<?php echo $tag_id;?>&sort_by=<?php echo $sort_by;?>', {start: start}, function(data) {dialog.close();$.each(data.posts, function(index, item) {const psot_Time = <?php echo $sort_by;?> === 0 ? getRelativeTime(item.activeTime) : getRelativeTime(item.createTime);$('#postslist').append(`<a class="mdui-list-item mdui-ripple" href="<?php echo $post_z; ?>?post_id=${item.postID}"><div class="mdui-list-item-content"><div class="mdui-list-item-title mdui-list-item-one-line">${item.title}</div><div class="mdui-list-item-text mdui-list-item-two-line">${item.detail}</div><div class="mdui-list-item-text mdui-list-item-one-line"><div class="mdui-float-left">${item.user.nick} ${psot_Time}</div><div class="mdui-float-right"><i class="mdui-list-item-text mdui-icon material-icons">visibility</i>${item.hit} <i class="mdui-list-item-text mdui-icon material-icons">textsms</i>${item.commentCount}</div></div></div></a><li class="mdui-divider mdui-m-y-0"></li>`);});if (data.posts.length === 0) {mdui.snackbar({message: '话题内容以到底',position: 'top',});}start = data.start;isLoading = false;});};
<?php } ?>
// 发帖提交
$('#Publish_content').on('confirm.mdui.dialog', function (e) {
const formData = {cat_id: getQuery('cat_id'),title: $('#Publish_content input[name="q_title"]').val(),detail: $('#Publish_content textarea[name="q_detail"]').val(),tag_id: $('#Publish_content input[name="tagID"]:checked').val(),images: $('#Publish_content input[name="q_images"]').val(),user_ids: $('#Publish_content input[name="q_user_ids"]').val(),recommendTopics: $('#Publish_content input[name="q_recommendTopics"]').val()};
makeAjaxRequest('POST', 'hlx2.php?type=post/create', formData, function(data) {if (data.status === 1) {mdui.alert(data.msg, function(){flusheds();});} else {mdui.alert(data.msg);}});
});

form.addEventListener('submit', event => {
event.preventDefault();
const file = fileInput.files[0];
if (!file) {mdui.snackbar({message: '请选择图片文件',position: 'top',});return;}
if (imgdata_id >= 9) {mdui.snackbar({message: '最多只能选择9张图片',position: 'top',});return;}
const formData = new FormData();
formData.append('image', file);
const xhr = new XMLHttpRequest();
xhr.onreadystatechange = function() {
if (this.readyState === XMLHttpRequest.DONE && this.status === 200) {
try {
const responseJson = JSON.parse(xhr.responseText);
const fid = responseJson.fid;
if (fid) {
mdui.snackbar({message: fid,position: 'top',});
imgdata += fid+',';
imgdata_id++;
$('#Publish_content input[name="q_images"]').val(imgdata);
} else {
mdui.snackbar({message: responseJson.msg,position: 'top',});
}
} catch (error) {mdui.snackbar({message: error,position: 'top',});}
}
};
xhr.open('POST', 'hlx2.php?type=upload/v4/image');
xhr.send(formData);
});
</script>
</body>
</html>
