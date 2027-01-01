<?php
/**
 * 葫芦侠 API 转发层（修复版 2026-12）
 * 说明：
 *   1. 老版本通道（4.0 / 2.x 大部分业务）已关闭，这里统一改成实测仍可用的版本号
 *   2. 登录 / 签到需要 sign，盐已换成当前客户端的 salt（dc9ae0…）
 *   3. 其它读写接口在 4.1.8 / 2.x 上仍是明文且不校验 sign，直接透传
 *   4. 去掉了原文件里那行向 s.jixiejidiguan.top 上报的 POST
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Headers: Content-Type, Content-Length, Accept-Encoding, X-Requested-With, Origin');

###################### 基础参数 ######################
define('HLX_BASE', 'https://floor.huluxia.com');
define('HLX_SALT', 'dc9ae0b1c8bae7ccf421cd1607bc3b14');
define('HLX_APPVER', '4.4.1.8');
define('HLX_VERCODE', '513');
define('HLX_MARKET', 'hlx_market');
define('HLX_UA', 'okhttp/3.12.0');

$device_code = '[d]' . uuid();
$type        = getInput('type');
$openid      = getInput('openid');
$access_token= getInput('access_token');
$account     = getInput('account');
$passwordRaw = getInput('password');
$password    = ($passwordRaw !== null && preg_match('/^[0-9a-f]{32}$/i', $passwordRaw)) ? strtolower($passwordRaw) : md5((string)$passwordRaw);
$_key        = getInput('_key');
$key         = $_key;
$user_id     = getInput('user_id');
$sort_by     = getInput('sort_by', 0);
$cat_id      = getInput('cat_id');
$tag_id      = getInput('tag_id');
$start       = getInput('start', 0);
$detail      = getInput('detail');
$images      = getInput('images');
$user_ids    = getInput('user_ids');
$recommendTopics = getInput('recommendTopics');
$title       = getInput('title');
$post_id     = getInput('post_id');
$page_no     = getInput('page_no', 1);
$comment_id  = getInput('comment_id', 0);
$text        = getInput('text');
$score       = getInput('score');
$score_txt   = getInput('score_txt');
$remindUsers = getInput('remindUsers');
$type_id     = getInput('type_id', 8);
$groupId     = getInput('groupId', 0);
$time        = getInput('time', (int)(microtime(true) * 1000));
$nonce_str   = generateRandomString(32);

###################### 工具函数 ######################
function uuid()
{
    $data = openssl_random_pseudo_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function generateRandomString($length = 32)
{
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $s = '';
    for ($i = 0; $i < $length; $i++) $s .= $characters[rand(0, strlen($characters) - 1)];
    return $s;
}

function getInput($key, $default = null)
{
    return isset($_POST[$key]) ? $_POST[$key] : (isset($_GET[$key]) ? $_GET[$key] : (isset($_COOKIE[$key]) ? $_COOKIE[$key] : $default));
}

/** 签名：key 字典序拼接 key+value，再拼盐取 md5 */
function hlx_sign(array $pairs)
{
    ksort($pairs);
    $s = '';
    foreach ($pairs as $k => $v) $s .= $k . trim((string)$v);
    return md5($s . HLX_SALT);
}

/** 公共参数 */
function hlx_public_params($key = '')
{
    global $device_code;
    $p = array(
        'platform' => '2',
        'gkey' => '000000',
        'app_version' => HLX_APPVER,
        'versioncode' => HLX_VERCODE,
        'market_id' => HLX_MARKET,
        'device_code' => $device_code,
        'phone_brand_type' => 'UN',
    );
    if ($key !== '' && $key !== null) $p['_key'] = $key;
    return $p;
}

/** 统一 curl 初始化：证书、超时、UA（安卓内嵌 PHP 的 openssl 默认 CA 指不到，必须显式指定） */
function hlx_curl_init()
{
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, 25);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($ch, CURLOPT_ENCODING, '');
    curl_setopt($ch, CURLOPT_USERAGENT, HLX_UA);

    $ca = dirname(__FILE__) . '/themes/cert.pem';
    if (is_readable($ca)) {
        curl_setopt($ch, CURLOPT_CAINFO, $ca);
        curl_setopt($ch, CURLOPT_CAPATH, dirname($ca));
    } elseif (getenv('SSL_CERT_FILE')) {
        curl_setopt($ch, CURLOPT_CAINFO, getenv('SSL_CERT_FILE'));
    } else {
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    }
    return $ch;
}

/**
 * 请求转发
 * @param string $path   形如 /post/list/ANDROID/4.1.8
 * @param array  $extra  业务参数
 * @param string $key    登录 key
 * @param string $method GET / POST
 * @param array  $signMap 需要签名的字段（为空则不签名）
 */
function hlx_api($path, array $extra = array(), $key = '', $method = 'GET', $signMap = null)
{
    $params = array_merge(hlx_public_params($key), $extra);
    if ($signMap !== null) $params['sign'] = hlx_sign($signMap);

    $url = HLX_BASE . $path;
    $body = http_build_query($params);
    $ch = hlx_curl_init();
    if (strtoupper($method) === 'POST') {
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    } else {
        curl_setopt($ch, CURLOPT_URL, $url . '?' . $body);
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Accept: application/json', 'Connection: Keep-Alive'));
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($raw === false || $raw === '') {
        /* 证书不被信任时免校验重试一次 */
        $ch2 = hlx_curl_init();
        curl_setopt($ch2, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($ch2, CURLOPT_SSL_VERIFYHOST, 0);
        if (strtoupper($method) === 'POST') {
            curl_setopt($ch2, CURLOPT_URL, $url);
            curl_setopt($ch2, CURLOPT_POST, 1);
            curl_setopt($ch2, CURLOPT_POSTFIELDS, $body);
        } else {
            curl_setopt($ch2, CURLOPT_URL, $url . '?' . $body);
        }
        curl_setopt($ch2, CURLOPT_HTTPHEADER, array('Accept: application/json', 'Connection: Keep-Alive'));
        $raw = curl_exec($ch2);
        $err = curl_error($ch2);
        curl_close($ch2);
        if ($raw === false || $raw === '') {
            return json_encode(array('code' => 500, 'msg' => '网络错误：' . $err, 'status' => 0));
        }
    }
    return $raw;
}

/** 关注/取关：要签名，公式与签到不同（盐是 4.1.x 客户端那枚） */
define('HLX_SALT_FS', 'fa1c28a5b62e79c3e63d9030b6142e4b');

function hlx_follow($targetId, $unfollow = false, $key = '')
{
    $t = (string) (int) (microtime(true) * 1000);
    $sign = md5('time' . $t . 'user_id' . $targetId . HLX_SALT_FS);
    $params = array_merge(hlx_public_params($key), array(
        'user_id' => $targetId,
        'time'    => $t,
        'sign'    => $sign,
    ));
    $url = HLX_BASE . '/friendship/' . ($unfollow ? 'unfollow' : 'follow') . '/ANDROID/4.1.8';
    $ch = hlx_curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Accept: application/json', 'Connection: Keep-Alive'));
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($raw === false || $raw === '') {
        /* 证书链不被信任时免校验再试一次（跟 hlx_api 一样） */
        $ch2 = hlx_curl_init();
        curl_setopt($ch2, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($ch2, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch2, CURLOPT_URL, $url);
        curl_setopt($ch2, CURLOPT_POST, 1);
        curl_setopt($ch2, CURLOPT_POSTFIELDS, http_build_query($params));
        curl_setopt($ch2, CURLOPT_HTTPHEADER, array('Accept: application/json', 'Connection: Keep-Alive'));
        $raw = curl_exec($ch2);
        $err = curl_error($ch2);
        curl_close($ch2);
        if ($raw === false || $raw === '') {
            return json_encode(array('code' => 500, 'msg' => '网络错误：' . $err, 'status' => 0));
        }
    }
    return $raw;
}

/** 写操作包装：先带签名，服务端报"参数异常"时自动退回不签名再试一次 */
function hlx_write($path, array $extra, $key, array $signMap)
{
    $raw = hlx_api($path, $extra, $key, 'POST', $signMap);
    $j = json_decode($raw, true);
    if (is_array($j) && isset($j['msg']) && mb_strpos($j['msg'], '参数异常') !== false) {
        return json_encode(array(
            'code' => 104,
            'status' => 0,
            'msg' => '该操作需要官方客户端签名，当前暂不支持（接口原话：' . $j['msg'] . '）',
        ));
    }
    return $raw;
}

###################### 登录 ######################
function LOGIN($account, $password, $device_code)
{
    // 密码登录：login_type=2，password 为 md5 明文
    $sign = hlx_sign(array('account' => $account, 'device_code' => $device_code, 'password' => $password, 'voice_code' => ''));
    $p = array_merge(hlx_public_params(''), array(
        'account' => $account,
        'login_type' => '2',
        'password' => $password,
        'voice_code' => '',
        'sign' => $sign,
    ));
    // 4.2.6 失败自动回退 4.2.4
    $raw = post_form('/account/login/ANDROID/4.2.6', $p);
    $j = json_decode($raw, true);
    if (!is_array($j) || (isset($j['status']) && (string)$j['status'] !== '1')) {
        $raw = post_form('/account/login/ANDROID/4.2.4', $p);
    }
    return $raw;
}

/** 表单 POST（全部参数放 body） */
function post_form($path, array $params)
{
    $ch = hlx_curl_init();
    curl_setopt($ch, CURLOPT_URL, HLX_BASE . $path);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Accept: application/json', 'Connection: Keep-Alive'));
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw === false || $raw === '') {
        $ch2 = hlx_curl_init();
        curl_setopt($ch2, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($ch2, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch2, CURLOPT_URL, HLX_BASE . $path);
        curl_setopt($ch2, CURLOPT_POST, 1);
        curl_setopt($ch2, CURLOPT_POSTFIELDS, http_build_query($params));
        curl_setopt($ch2, CURLOPT_HTTPHEADER, array('Accept: application/json', 'Connection: Keep-Alive'));
        $raw = curl_exec($ch2);
        $err = curl_error($ch2);
        curl_close($ch2);
    }
    if ($raw === false || $raw === '') {
        return json_encode(array('code' => 500, 'status' => 0,
            'msg' => '网络错误（' . ($err !== '' ? $err : 'HTTP ' . $code) . '）'));
    }
    return $raw;
}

/** QQ 登录（老通道已关，保留兼容） */
function QQ_LOGIN($openid, $access_token, $device_code)
{
    return json_encode(array('code' => 104, 'status' => 0, 'msg' => 'QQ 登录通道已关闭，请使用手机号登录'));
}

###################### 一键签到 ######################
function one_click_sign_in($_key, $device_code, $text)
{
    $catRaw = hlx_api('/category/list/ANDROID/4.2.3', array(), $_key);
    $data = json_decode($catRaw);
    $list = array();
    if (!isset($data->categories)) {
        die(json_encode(array('code' => 104, 'status' => 0, 'msg' => '板块列表获取失败')));
    }
    foreach ($data->categories as $post) {
        if (empty($post->categoryID)) continue;
        $times = (int)(microtime(true) * 1000);
        $raw = hlx_api('/user/signin/ANDROID/4.2.4', array(
            'cat_id' => $post->categoryID,
            'time' => $times,
        ), $_key, 'POST', array('cat_id' => $post->categoryID, 'time' => $times));
        $res = json_decode($raw, true);
        $list[] = array(
            'title' => $post->title,
            'categoryID' => $post->categoryID,
            'time' => $times,
            'data' => $res ? $res : array('status' => 0, 'msg' => '签到返回解析失败'),
        );
        usleep(700000);
    }
    die(json_encode($list));
}

function one_click_sign_ins($device_code)
{
    $data = json_decode(hlx_api('/category/list/ANDROID/4.2.3', array(), ''));
    $list = array();
    if (!isset($data->categories)) die(json_encode(array()));
    foreach ($data->categories as $post) {
        if (empty($post->categoryID)) continue;
        $times = (int)(microtime(true) * 1000);
        $list[] = array(
            'title' => $post->title,
            'categoryID' => $post->categoryID,
            'time' => $times,
            'device_code' => $device_code,
            'sign' => hlx_sign(array('cat_id' => $post->categoryID, 'time' => $times)),
        );
    }
    die(json_encode($list));
}

###################### 链接查 postID ######################
function get_the_post_id($url = '')
{
    if (empty($url)) die(json_encode(array('success' => false, 'message' => 'URL 参数为空')));
    if (strpos($url, 'bbs.huluxia.com') === false) die(json_encode(array('success' => false, 'message' => '链接域名错误')));
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    $response = curl_exec($ch);
    $curlError = curl_error($ch);
    curl_close($ch);
    if ($curlError !== '') die(json_encode(array('success' => false, 'message' => 'Curl 错误: ' . $curlError)));
    $dom = new DOMDocument();
    libxml_use_internal_errors(true);
    $dom->loadHTML($response);
    libxml_clear_errors();
    $xpath = new DOMXPath($dom);
    $inputElement = $xpath->query('//input[@id="postid"]')->item(0);
    if ($inputElement) {
        $entries = $xpath->query("//header[@class='share_header_title']")->item(0);
        $tlties = $entries ? $entries->nodeValue : '失败';
        die(json_encode(array('success' => true, 'message' => '查询成功', 'postID' => $inputElement->getAttribute('value'), 'title' => $tlties)));
    }
    die(json_encode(array('success' => false, 'message' => '帖子已删除或不存在')));
}

function img_upload($url, $boundary, $requestBody)
{
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $requestBody,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_HTTPHEADER => array(
            'Content-Type: multipart/form-data; boundary=' . $boundary,
            'User-Agent: okhttp/3.12.0',
            'Connection: close',
            'Accept-Encoding: gzip',
        ),
    ));
    $response = curl_exec($curl);
    curl_close($curl);
    return $response === false ? json_encode(array('code' => 500, 'msg' => '上传失败', 'status' => 0)) : $response;
}

###################### 接口分发 ######################
switch ($type) {
    case 'account/login':
        echo LOGIN($account, $password, $device_code);
        break;

    case 'qq/login':
        echo QQ_LOGIN($openid, $access_token, $device_code);
        break;

    case 'user/exit':
        echo hlx_api('/user/exit/ANDROID/2.0', array(), $_key);
        break;

    case 'account/security/info':
        echo hlx_api('/account/security/info/ANDROID/4.2.2', array(), $_key);
        break;

    case 'post/slide':
        echo hlx_api('/post/slide/ANDROID/4.1', array(), $_key);
        break;

    case 'category/list':
        echo hlx_api('/category/list/ANDROID/4.2.3', array(), $_key);
        break;

    case 'post/list':
        echo hlx_api('/post/list/ANDROID/4.1.8', array(
            'count' => 20, 'cat_id' => $cat_id, 'tag_id' => $tag_id, 'start' => $start, 'sort_by' => $sort_by,
        ), $_key);
        break;

    case 'activity/list':
        echo hlx_api('/activity/list/ANDROID/2.1', array('count' => 20, 'start' => $start), $_key);
        break;

    case 'user/signin':
        echo hlx_api('/user/signin/ANDROID/4.2.4', array(
            'cat_id' => $cat_id, 'time' => $time,
        ), $_key, 'POST', array('cat_id' => $cat_id, 'time' => $time));
        break;

    case 'category/detail':
        echo hlx_api('/category/detail/ANDROID/2.0', array('cat_id' => $cat_id), $_key);
        break;

    case 'post/create':
        echo hlx_write('/post/create/ANDROID/4.2.2', array(
            'draft_id' => 0, 'cat_id' => $cat_id, 'tag_id' => $tag_id, 'type' => 0,
            'title' => $title, 'detail' => $detail, 'patcha' => '', 'voice' => '',
            'lng' => '0.0', 'lat' => '0.0', 'images' => (string)$images, 'user_ids' => (string)$user_ids,
            'recommendTopics' => (string)$recommendTopics, 'remindTopics' => '', 'is_app_link' => 3,
        ), $_key, array(
            '_key' => $_key, 'device_code' => $device_code, 'detail' => $detail,
            'images' => (string)$images, 'title' => $title, 'voice' => '',
        ));
        break;

    case 'post/detail':
        echo hlx_api('/post/detail/ANDROID/4.2.2', array(
            'post_id' => $post_id, 'page_no' => $page_no, 'page_size' => 20, 'doc' => 1,
        ), $_key);
        break;

    case 'credits/transfer':
        echo hlx_write('/credits/transfer/ANDROID/4.2.4', array(
            'post_id' => $post_id, 'type_id' => 1, 'isadmin' => 0, 'score' => $score, 'score_txt' => $score_txt,
        ), $_key, array(
            '_key' => $_key, 'device_code' => $device_code, 'post_id' => $post_id,
            'score' => $score, 'score_txt' => $score_txt,
        ));
        break;

    case 'post/detail/floor':
        echo hlx_api('/post/detail/floor/ANDROID/4.2.2', array(
            'post_id' => $post_id, 'page_no' => $page_no, 'page_size' => 20, 'doc' => 1,
        ), $_key);
        break;

    case 'post/favorite/check':
        echo hlx_api('/post/favorite/check/ANDROID/2.0', array('post_id' => $post_id), $_key);
        break;

    case 'post/praise/check':
        echo hlx_api('/post/praise/check/ANDROID/2.1', array('post_id' => $post_id), $_key);
        break;

    case 'post/favorite/create':
        echo hlx_api('/post/favorite/create/ANDROID/4.1.8', array('post_id' => $post_id), $_key);
        break;

    case 'post/favorite/destroy':
        echo hlx_api('/post/favorite/destroy/ANDROID/4.1.8', array('post_id' => $post_id), $_key);
        break;

    case 'post/praise':
        echo hlx_api('/post/praise/ANDROID/2.1', array('post_id' => $post_id), $_key);
        break;

    case 'comment/create':
        echo hlx_write('/comment/create/ANDROID/4.1.8', array(
            'post_id' => $post_id, 'comment_id' => $comment_id, 'text' => $text,
            'patcha' => '', 'images' => (string)$images, 'remindUsers' => (string)$remindUsers,
        ), $_key, array(
            '_key' => $_key, 'comment_id' => $comment_id, 'device_code' => $device_code,
            'images' => (string)$images, 'post_id' => $post_id, 'text' => $text,
        ));
        break;

    case 'message/new/list':
        echo hlx_api('/message/new/list/ANDROID/4.1.8', array(
            'count' => 20, 'start' => $start, 'type_id' => $type_id,
        ), $_key);
        break;

    case 'space/list':
        echo hlx_api('/space/list/ANDROID/2.1', array('count' => 20, 'start' => $start, 'type_id' => $type_id), $_key);
        break;

    case 'user/info':
        echo hlx_api('/user/info/ANDROID/4.1.8', array('user_id' => $user_id), $_key);
        break;

    case 'friendship/check':
        echo hlx_api('/friendship/check/ANDROID/2.1', array('user_id' => $user_id), $_key);
        break;

    case 'friendship/follow':
        echo hlx_follow($user_id, false, $_key);
        break;

    case 'friendship/unfollow':
        echo hlx_follow($user_id, true, $_key);
        break;

    case 'friendship/following/list':
        echo hlx_api('/friendship/following/list/ANDROID/4.1.8', array(
            'count' => 20, 'start' => $start, 'user_id' => $user_id,
        ), $_key);
        break;

    case 'friendship/follower/list':
        echo hlx_api('/friendship/follower/list/ANDROID/4.1.8', array(
            'count' => 20, 'start' => $start, 'user_id' => $user_id,
        ), $_key);
        break;

    case 'post/create/list':
        echo hlx_api('/post/create/list/ANDROID/4.1.8', array(
            'count' => 20, 'start' => $start, 'user_id' => $user_id,
        ), $_key);
        break;

    case 'comment/create/list':
        echo hlx_api('/comment/create/list/ANDROID/4.1.8', array(
            'count' => 20, 'start' => $start, 'user_id' => $user_id,
        ), $_key);
        break;

    case 'favorite/group/list':
        echo hlx_api('/favorite/group/list/ANDROID/4.1.8', array(
            'count' => 20, 'start' => $start, 'user_id' => $user_id,
        ), $_key);
        break;

    case 'post/favorite/lists':
        echo hlx_api('/post/favorite/list/ANDROID/2.0', array(
            'count' => 20, 'start' => $start, 'user_id' => $user_id,
        ), $_key);
        break;

    case 'post/favorite/list':
        echo hlx_api('/post/favorite/list/ANDROID/4.1.8', array(
            'count' => 20, 'start' => $start, 'user_id' => $user_id, 'groupId' => $groupId,
        ), $_key);
        break;

    case 'one/click/sign/in':
        one_click_sign_in($_key, $device_code, $text);
        break;

    case 'one/click/sign/ins':
        one_click_sign_ins($device_code);
        break;

    case 'get/the/post/id':
        get_the_post_id($text);
        break;

    case 'upload/v4/image':
        $upSign = md5('_key' . $_key . 'app_version4.3.0.5.2device_code' . $device_code . 'gkey000000market_idfloor_huluxianonce_str' . $nonce_str . 'platform2timestamp' . $time . 'use_type1versioncode20141499' . HLX_SALT);
        $urlst = 'https://upload.huluxia.com/upload/v4/image?platform=2&gkey=000000&app_version=4.3.0.5.2&versioncode=20141499&market_id=floor_huluxia&_key=' . $_key . '&device_code=' . $device_code . '&use_type=1&sign=' . $upSign . '&timestamp=' . $time . '&nonce_str=' . $nonce_str;
        if (isset($_FILES['image'])) {
            $file = $_FILES['image'];
            $imageData = $file['size'] > 0 ? file_get_contents($file['tmp_name']) : '0000';
            $boundary = '----WebKitFormBoundary' . md5(time());
            $requestBody = "--$boundary\r\n";
            $requestBody .= "Content-Disposition: form-data; name=\"file\"; filename=\"" . basename($file['name']) . "\"\r\n";
            $requestBody .= 'Content-Type: ' . $file['type'] . "\r\n";
            $requestBody .= 'Content-Length: ' . strlen($imageData) . "\r\n\r\n";
            $requestBody .= $imageData . "\r\n--$boundary--\r\n";
            echo img_upload($urlst, $boundary, $requestBody);
        } else {
            echo json_encode(array('code' => 101, 'msg' => '缺少 image 文件', 'status' => 0));
        }
        break;

    default:
        echo json_encode(array('code' => 201, 'message' => 'type 参数不能为空'));
        break;
}
