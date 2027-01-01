<?php
/* 一键发布接口：water.php / ai.php 的前端都打到这里。
   只在 APK 内可用（发帖要官方原生签名库），网页版会明确回「签名桥未启动」。 */
require_once __DIR__ . '/jn_core.php';

header('Content-Type: application/json; charset=utf-8');
@set_time_limit(60);

function jn_pub_out($arr)
{
    echo json_encode($arr, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jn_pub_out(array('ok' => false, 'msg' => '只接 POST'));
if (!jn_logged()) jn_pub_out(array('ok' => false, 'msg' => '未登录，先在面板登一下'));

$title = trim((string)(isset($_POST['title']) ? $_POST['title'] : ''));
$body  = trim((string)(isset($_POST['body']) ? $_POST['body'] : ''));
$cat   = (int)(isset($_POST['cat_id']) ? $_POST['cat_id'] : 0);

if ($title === '') jn_pub_out(array('ok' => false, 'msg' => '标题不能空'));
if (mb_strlen($title, 'UTF-8') < 2) jn_pub_out(array('ok' => false, 'msg' => '标题太短了，至少 2 个字'));
if ($body === '') jn_pub_out(array('ok' => false, 'msg' => '正文不能空'));
if (mb_strlen($body, 'UTF-8') < 2) jn_pub_out(array('ok' => false, 'msg' => '正文太短了，至少 2 个字'));
if (mb_strlen($title, 'UTF-8') > 60) $title = mb_substr($title, 0, 60, 'UTF-8');

/* 没指定板块就发泳池；同时把板块名带回去，前端好显示「已发到 X」 */
$cats = jn_cats_all();
$catName = '泳池';
if ($cat <= 0) {
    $cat = 2;
    foreach ($cats as $cid => $nm) { if (trim((string)$nm) === '泳池') { $cat = (int)$cid; break; } }
}
foreach ($cats as $cid => $nm) { if ((int)$cid === $cat) { $catName = (string)$nm; break; } }

$r = jn_post_create($title, $body, '', $cat, 0);
$ok = isset($r['status']) && $r['status'] == 1;

if (!$ok) {
    $msg = isset($r['msg']) ? trim((string)$r['msg']) : '';
    if ($msg === '' && isset($r['code'])) $msg = '接口回了 code=' . $r['code'];
    if ($msg === '') $msg = '发布失败';
    jn_pub_out(array('ok' => false, 'msg' => $msg, 'raw' => $r));
}

$pid = '';
foreach (array('_post_id', 'postID', 'postId', 'post_id', 'pid', 'id') as $k) {
    if (!empty($r[$k])) { $pid = (string)$r[$k]; break; }
}
if ($pid === '' && !empty($r['post']) && is_array($r['post'])) {
    foreach (array('postID', 'postId', 'post_id', 'id') as $k) {
        if (!empty($r['post'][$k])) { $pid = (string)$r['post'][$k]; break; }
    }
}

jn_pub_out(array(
    'ok'  => true,
    'msg' => '已发到' . $catName,
    'cat' => $catName,
    'pid' => $pid,
    'url' => $pid !== '' ? ('./post.php?post_id=' . $pid) : '',
    'web' => $pid !== '' ? ('https://floor.huluxia.com/post/detail?post_id=' . $pid) : '',
));
