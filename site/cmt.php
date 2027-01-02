<?php
/* 帖子点赞 / 评论 / 指定评论回复的小接口，返回 JSON 给 post.php 的 fetch 用 */
require_once __DIR__ . '/jn_core.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function jn_cmt_out($arr)
{
    echo json_encode($arr, JSON_UNESCAPED_UNICODE);
    exit;
}

$act = isset($_GET['act']) ? (string)$_GET['act'] : '';
$pid = '';
foreach (array('post_id', 'pid') as $k) {
    if (!empty($_POST[$k])) { $pid = preg_replace('/\D/', '', (string)$_POST[$k]); break; }
    if (!empty($_GET[$k])) { $pid = preg_replace('/\D/', '', (string)$_GET[$k]); break; }
}

if (!jn_logged()) {
    jn_cmt_out(array('ok' => 0, 'msg' => '没登录，先去面板登录再回来'));
}
if ($pid === '') {
    jn_cmt_out(array('ok' => 0, 'msg' => '帖子 ID 空了'));
}

if ($act === 'praise') {
    $r = jn_praise($pid);
    $ok = (isset($r['status']) && $r['status'] == 1) ? 1 : 0;
    $msg = isset($r['msg']) ? (string)$r['msg'] : '';
    if ($ok && $msg === '') $msg = '点赞成功';
    $num = isset($r['praise']) ? (int)$r['praise'] : null;
    if ($num === null) $num = jn_praise_check($pid);
    jn_cmt_out(array('ok' => $ok, 'msg' => $msg !== '' ? $msg : '没点上', 'praise' => (int)$num, 'isPraise' => 1));
}

if ($act === 'check') {
    $p = jn_praise_check($pid);
    jn_cmt_out(array('ok' => 1, 'isPraise' => $p));
}

if ($act === 'comment') {
    $text = isset($_POST['text']) ? trim((string)$_POST['text']) : '';
    $cid = isset($_POST['comment_id']) ? preg_replace('/\D/', '', (string)$_POST['comment_id']) : '0';
    if ($cid === '') $cid = '0';
    $len = function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
    if ($len < 2) {
        jn_cmt_out(array('ok' => 0, 'msg' => '内容太短，官方要求至少 2 个字'));
    }
    if ($len > 600) {
        jn_cmt_out(array('ok' => 0, 'msg' => '内容太长了，先精简到 600 字以内'));
    }
    $r = jn_comment_create($pid, $text, $cid);
    $ok = (isset($r['status']) && $r['status'] == 1) ? 1 : 0;
    $msg = isset($r['msg']) ? (string)$r['msg'] : '';
    jn_cmt_out(array(
        'ok' => $ok,
        'msg' => $msg !== '' ? $msg : ($ok ? '发布成功' : '评论没发出去'),
        'code' => isset($r['code']) ? (int)$r['code'] : 0,
        'reply' => $cid !== '0' ? $cid : '',
    ));
}

jn_cmt_out(array('ok' => 0, 'msg' => '不认识的请求'));
