<?php
/**
 * 图片上传接口（小Jn 工具箱）
 *  - mode=site  存到本站 data/uploads/，返回可直接外链的绝对地址（云端版推荐）
 *  - mode=hlx   走官方通道：upload/token 取七牛 upToken，传到 upload-z1.qiniup.com，返回七牛 key
 * 只接受登录态下的图片，单张 ≤ 8MB。
 */
require_once __DIR__ . '/jn_core.php';
header('Content-Type: application/json; charset=utf-8');

function jn_up_out($arr)
{
    echo json_encode($arr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$key = jn_key();
if ($key === '') jn_up_out(array('ok' => 0, 'msg' => '请先登录'));
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jn_up_out(array('ok' => 0, 'msg' => '只接受 POST'));
if (!isset($_FILES['file']) || !is_array($_FILES['file'])) jn_up_out(array('ok' => 0, 'msg' => '没有收到文件'));
$f = $_FILES['file'];
if ($f['error'] !== 0) jn_up_out(array('ok' => 0, 'msg' => '上传失败，错误码 ' . $f['error']));
if ($f['size'] <= 0 || $f['size'] > 8 * 1024 * 1024) jn_up_out(array('ok' => 0, 'msg' => '图片需在 8MB 以内'));

$info = @getimagesize($f['tmp_name']);
$map = array(IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp');
if (!$info || !isset($map[$info[2]])) jn_up_out(array('ok' => 0, 'msg' => '只支持 JPG / PNG / GIF / WEBP'));
$ext = $map[$info[2]];
$mode = isset($_POST['mode']) ? $_POST['mode'] : 'site';

if ($mode === 'hlx') {
    $pub = jn_pub();
    $tk = jn_fetch('http://upload.huluxia.com/upload/token?' . http_build_query($pub + array('_key' => $key)));
    $tj = json_decode($tk, true);
    if (!is_array($tj) || empty($tj['upToken'])) {
        jn_up_out(array('ok' => 0, 'msg' => '官方通道取签名失败：' . mb_substr(strip_tags((string)$tk), 0, 80)));
    }
    $ch = curl_init('https://upload-z1.qiniup.com/');
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => 1,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_POST => 1,
        CURLOPT_POSTFIELDS => array(
            'token' => $tj['upToken'],
            'file' => new CURLFile($f['tmp_name'], $info['mime'], 'up.' . $ext),
        ),
    ));
    $r = curl_exec($ch);
    curl_close($ch);
    $rj = json_decode($r, true);
    if (!is_array($rj) || empty($rj['key'])) {
        jn_up_out(array('ok' => 0, 'msg' => '官方通道上传失败：' . mb_substr(strip_tags((string)$r), 0, 80)));
    }
    jn_up_out(array('ok' => 1, 'mode' => 'hlx', 'key' => $rj['key'],
        'url' => 'http://cdn.u1.huluxia.com/' . $rj['key'],
        'msg' => '已传官方七牛（bucket 为视频私有桶，帖子图可能需要官方 CDN 权限才显示）'));
}

$dir = __DIR__ . '/data/uploads';
if (!is_dir($dir)) @mkdir($dir, 0755, true);
if (!is_dir($dir) || !is_writable($dir)) jn_up_out(array('ok' => 0, 'msg' => '站点 data/uploads 不可写'));
$name = md5_file($f['tmp_name']) . '.' . $ext;
$dst = $dir . '/' . $name;
if (!file_exists($dst) && !@move_uploaded_file($f['tmp_name'], $dst)) {
    jn_up_out(array('ok' => 0, 'msg' => '写入图片失败'));
}
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
$base = ($https ? 'https' : 'http') . '://' . $host . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
$url = $base . '/data/uploads/' . $name;
jn_up_out(array('ok' => 1, 'mode' => 'site', 'key' => 'data/uploads/' . $name, 'url' => $url,
    'w' => $info[0], 'h' => $info[1], 'size' => $f['size']));
