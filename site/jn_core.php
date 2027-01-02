<?php
/* ===================================================================
 * jn_core.php —— 小Jn葫芦侠 融合版 统一接口层
 *  - 统一签名（4.3.x 真盐 + ksort 拼接）
 *  - 统一版本表（每条接口用实测可用的版本，失效自动降级重试）
 *  - 统一登录态（cookie: ekey / uid / name / _key）
 *  - 统一 UI 注入（自动给所有页面加顶部身份条 + 移动端适配）
 * =================================================================== */

if (defined('JN_CORE')) return;
define('JN_CORE', '1.0');

@date_default_timezone_set('Asia/Shanghai');
error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_WARNING);

define('JN_HOST', 'https://floor.huluxia.com');
define('JN_APP_VER', '3.0.4');
define('JN_REPO', 'Jn6661314/xiaojnyun');
/* 接口代次：葫芦侠官方接口一改就 +1，客户端靠它判断要不要强更 */
define('JN_API_IF', 3);
define('JN_SALT', 'dc9ae0b1c8bae7ccf421cd1607bc3b14');
define('JN_DEVICE', '[d]jn-0000-4a7c-9c1e-8f2b6d5a1c33');
define('JN_UA', 'okhttp/3.12.0');

require_once __DIR__ . '/jn_compat.php';

/* ---------------- 设备隔离标识（每人一份账号池） ---------------- */
function jn_dev_id()
{
    static $id = null;
    if ($id !== null) return $id;
    $c = isset($_COOKIE['jn_dev']) ? (string) $_COOKIE['jn_dev'] : '';
    if (!preg_match('/^[a-f0-9]{32}$/', $c)) {
        $c = bin2hex(random_bytes(16));
        if (!headers_sent()) {
            @setcookie('jn_dev', $c, array(
                'expires' => time() + 86400 * 3650,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ));
        }
        $_COOKIE['jn_dev'] = $c;
    }
    $id = $c;
    return $id;
}

/* ---------------- 站点访问口令（可选：data/gate.php 里写 $JN_GATE='口令';） ---------------- */
function jn_gate_pass()
{
    $f = jn_data_dir() . '/gate.php';
    if (!is_readable($f)) return '';
    $raw = (string) @file_get_contents($f);
    if (preg_match('/\$JN_GATE\s*=\s*[\'"]([^\'"]+)[\'"]/', $raw, $m)) return $m[1];
    return '';
}

function jn_gate_ok()
{
    $pass = jn_gate_pass();
    if ($pass === '') return true;
    $c = isset($_COOKIE['jn_gate']) ? (string) $_COOKIE['jn_gate'] : '';
    return $c !== '' && hash_equals(hash_hmac('sha256', $pass, JN_SALT), $c);
}

function jn_gate_guard()
{
    if (jn_gate_ok()) return;
    if (PHP_SAPI === 'cli') return;
    $host = isset($_SERVER['HTTP_HOST']) ? strtolower((string) $_SERVER['HTTP_HOST']) : '';
    if (strpos($host, '127.0.0.1') === 0 || strpos($host, 'localhost') === 0 || strpos($host, '[::1]') === 0) return; // APK 本机不设卡
    $self = isset($_SERVER['SCRIPT_NAME']) ? basename((string) $_SERVER['SCRIPT_NAME']) : '';
    if ($self === 'gate.php') return;
    $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';
    if ($method !== 'GET' || in_array($self, array('upl.php', 'verifycode.php'), true)) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(403);
        echo json_encode(array('ok' => 0, 'status' => '-1', 'msg' => '本站已设置访问口令，请先在网页端通过口令验证'), JSON_UNESCAPED_UNICODE);
        exit;
    }
    $r = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '/';
    header('Location: gate.php?r=' . urlencode($r));
    exit;
}

jn_dev_id();   // 尽早下发，避免输出后再 setcookie 失败
jn_gate_guard();

/* ---------------- 登录态归一（老页面只认 GET/POST 参数，这里用 cookie 兜底） ---------------- */
function jn_auth_bridge_keepalive()
{
    if (function_exists('jn_keepalive')) jn_keepalive();
}

function jn_auth_bridge()
{
    /* 令牌失效自动重登（10 分钟内最多校验一次，见 jn_keepalive） */
    jn_auth_bridge_keepalive();
    static $done = false;
    if ($done) return;
    $done = true;

    $k = '';
    if (!empty($_COOKIE['ekey'])) $k = (string) $_COOKIE['ekey'];
    elseif (!empty($_COOKIE['_key'])) $k = (string) $_COOKIE['_key'];
    elseif (!empty($_COOKIE['key'])) $k = (string) $_COOKIE['key'];
    if ($k === '') return;

    /* 老页面读登录态的名字五花八门：_key / ekey / key，GET、POST、COOKIE 都有人用。
       这里统一补齐，避免“明明登录了却判未登录”。 */
    foreach (array('_key', 'ekey', 'key') as $p) {
        if (empty($_GET[$p])) $_GET[$p] = $k;
        if (empty($_POST[$p])) $_POST[$p] = $k;
        if (empty($_COOKIE[$p])) $_COOKIE[$p] = $k;
        $_REQUEST[$p] = $k;
        if (empty($GLOBALS[$p])) $GLOBALS[$p] = $k;
    }
    /* ekey 在老页面被直接当接口令牌用：统一写回当前真实令牌，避免把加密串传给接口被判未登录 */
    $_COOKIE['ekey'] = $k;
    $_COOKIE['_key'] = $k;
    if (!headers_sent() && empty($_COOKIE['key'])) {
        $exp = time() + 86400 * 30;
        if (PHP_VERSION_ID >= 70300) setcookie('key', $k, array('expires' => $exp, 'path' => '/', 'samesite' => 'Lax'));
        else setcookie('key', $k, $exp, '/');
    }

    /* 页面明确用 ?uid= / ?user_id= 指定了要看谁（点别人头像、看别人帖子）时，
       以链接为准；不这么做会被下面的“自动补自己 uid”顶回自己的主页 */
    $uidWant = '';
    if (!empty($_GET['uid'])) $uidWant = (string) $_GET['uid'];
    elseif (!empty($_POST['uid'])) $uidWant = (string) $_POST['uid'];
    elseif (!empty($_GET['userID'])) $uidWant = (string) $_GET['userID'];
    $uid = $uidWant !== '' ? $uidWant : (!empty($_COOKIE['uid']) ? (string) $_COOKIE['uid'] : '');
    if ($uid !== '') {
        foreach (array('uid', 'user_id', 'userId', 'userID') as $p) {
            if (empty($_GET[$p])) $_GET[$p] = $uid;
            if (empty($_POST[$p])) $_POST[$p] = $uid;
            $_REQUEST[$p] = $uid;
            if (empty($GLOBALS[$p])) $GLOBALS[$p] = $uid;
        }
    }

    /* 手机号与昵称：老页面大量从 GET/POST/COOKIE 读 phone、name */
    $phone = !empty($_COOKIE['phone']) ? (string) $_COOKIE['phone'] : '';
    $name  = !empty($_COOKIE['name']) ? (string) $_COOKIE['name'] : '';
    foreach (array('phone' => $phone, 'name' => $name) as $pn => $pv) {
        if ($pv === '') continue;
        if (empty($_GET[$pn])) $_GET[$pn] = $pv;
        if (empty($_POST[$pn])) $_POST[$pn] = $pv;
        if (empty($_COOKIE[$pn])) $_COOKIE[$pn] = $pv;
        $_REQUEST[$pn] = $pv;
        if (empty($GLOBALS[$pn])) $GLOBALS[$pn] = $pv;
    }

    /* 少数老页面走 session 判断 */
    if (session_status() === PHP_SESSION_ACTIVE) {
        $pairs = array('ekey' => $k, '_key' => $k, 'key' => $k, 'uid' => $uid, 'phone' => $phone, 'name' => $name);
        foreach ($pairs as $sk => $sv) {
            if ($sv !== '' && empty($_SESSION[$sk])) $_SESSION[$sk] = $sv;
        }
    }
}
jn_auth_bridge();

/* ---------------- 签名与公共参数 ---------------- */

function jn_pub()
{
    return array(
        'platform' => '2',
        'gkey' => '000000',
        'app_version' => '4.4.1.8',
        'versioncode' => '513',
        'market_id' => 'hlx_market',
        'device_code' => JN_DEVICE,
        'phone_brand_type' => 'UN',
    );
}

/* ---------------- 关注 / 取关 ----------------
   实测：这两个接口要签名，格式跟签到那套一样，但盐和待签串不同
   sign = md5("time<毫秒>user_id<目标ID>" + 老客户端盐)，时间给秒会被判"关注时间间隔过短" */
define('JN_SALT_FS', 'fa1c28a5b62e79c3e63d9030b6142e4b');

function jn_fgsign($uid, $time)
{
    return md5('time' . $time . 'user_id' . $uid . JN_SALT_FS);
}

function jn_follow($uid, $unfollow = false)
{
    $uid = trim((string) $uid);
    if ($uid === '') return array('status' => 0, 'msg' => '没指定要关注谁');
    $time = (string) (int) (microtime(true) * 1000);
    $p = array_merge(jn_pub(), array(
        '_key'    => jn_key(),
        'user_id' => $uid,
        'time'    => $time,
        'sign'    => jn_fgsign($uid, $time),
    ));
    $r = jn_curl(JN_HOST . '/friendship/' . ($unfollow ? 'unfollow' : 'follow') . '/ANDROID/4.1.8', http_build_query($p));
    if (!is_array($r)) return array('status' => '-1', 'msg' => '网络错误');
    if ($unfollow) $r['msg'] = isset($r['msg']) && $r['msg'] !== '' ? $r['msg'] : '已取消关注';
    return $r;
}

/* ---------------- 评论 / 回复 / 点赞 ----------------
   /comment/create 的签名也是纯 md5：
   md5("_key{key}comment_id{cid}device_code{dev}images{imgs}post_id{pid}text{text}" + fa1c…盐)
   字段按 key 字典序、值原样拼，不带分隔符；回复就是把 comment_id 换成目标评论的 commentID。
   点赞 /post/praise 走 md5("post_id{pid}" + cPqz…盐)，有的号不签也给过，签上最稳。 */
function jn_comment_sign($postId, $cid, $text, $images, $key, $dev)
{
    return md5('_key' . $key . 'comment_id' . $cid . 'device_code' . $dev
        . 'images' . $images . 'post_id' . $postId . 'text' . $text . JN_SALT_FS);
}

/* 发评论或回复；commentId 为 0 是评论，>0 是指定评论回复；返回官方原始 JSON */
function jn_comment_create($postId, $text, $commentId = '0', $images = '', $remindUsers = '')
{
    $postId = trim((string)$postId);
    $text = (string)$text;
    if ($postId === '' || trim($text) === '') {
        return array('status' => 0, 'msg' => '帖子和内容都得有');
    }
    $key = jn_key();
    if ($key === '') {
        return array('status' => '-2', 'msg' => '没登录，先去面板登录');
    }
    $dev = jn_device();
    $cid = (string)(int)$commentId;
    $p = jn_pub();
    $p['app_version'] = '4.3.0.2';
    $p['versioncode'] = '20141492';
    $p['market_id'] = 'floor_web';
    $p['device_code'] = $dev;
    $p['_key'] = $key;
    $p['post_id'] = $postId;
    $p['comment_id'] = $cid;
    $p['text'] = $text;
    $p['patcha'] = '';
    $p['images'] = (string)$images;
    $p['remindUsers'] = (string)$remindUsers;
    $p['sign'] = jn_comment_sign($postId, $cid, $text, (string)$images, $key, $dev);
    $r = jn_curl(JN_HOST . '/comment/create/ANDROID/4.1.8', http_build_query($p));
    if (!is_array($r)) return array('status' => '-2', 'msg' => '服务器没回话');
    $msg = isset($r['msg']) ? trim((string)$r['msg']) : '';
    if (isset($r['status']) && $r['status'] == 1 && $msg === '') $msg = '发布成功';
    $r['msg'] = $msg !== '' ? $msg : '评论没发出去';
    return $r;
}

/* 点赞：重复点官方只回「喝口茶，休息一会~」，按操作频繁如实告知 */
function jn_praise($postId)
{
    $postId = trim((string)$postId);
    if ($postId === '') return array('status' => 0, 'msg' => '帖子 ID 空了');
    $key = jn_key();
    if ($key === '') return array('status' => '-2', 'msg' => '没登录，先去面板登录');
    $p = jn_pub();
    $p['_key'] = $key;
    $p['device_code'] = jn_device();
    $p['post_id'] = $postId;
    $p['sign'] = md5('post_id' . $postId . 'cPqzc91RXPJlNiWSPrDpzJjo2YuiImtx');
    $r = jn_curl(JN_HOST . '/post/praise/ANDROID/2.1', http_build_query($p));
    if (!is_array($r)) $r = array('status' => '-2', 'msg' => '服务器没回话');
    if (!isset($r['msg'])) $r['msg'] = '';
    return $r;
}

/* 删自己的评论：只有 ANDROID/2.0 认，而且不用签名（4.1.8 一律返回异常，实测） */
function jn_comment_destroy($commentId, $postId = '')
{
    $commentId = preg_replace('/\D/', '', (string)$commentId);
    if ($commentId === '') return array('status' => 0, 'msg' => '评论 ID 空了');
    $key = jn_key();
    if ($key === '') return array('status' => '-2', 'msg' => '没登录');
    $p = jn_pub();
    $p['_key'] = $key;
    $p['device_code'] = jn_device();
    $p['comment_id'] = $commentId;
    if ((string)$postId !== '') $p['post_id'] = preg_replace('/\D/', '', (string)$postId);
    $r = jn_curl(JN_HOST . '/comment/destroy/ANDROID/2.0', http_build_query($p));
    if (!is_array($r)) return array('status' => '-2', 'msg' => '服务器没回话');
    $msg = isset($r['msg']) ? trim((string)$r['msg']) : '';
    if (isset($r['status']) && $r['status'] == 1 && $msg === '') $msg = '删掉了';
    $r['msg'] = $msg !== '' ? $msg : '没删掉';
    return $r;
}

/* 刚发的评论 ID 拿不到（comment/create 回 commentID=0），去详情里按「自己 + 文本」捞最新那条 */
function jn_find_my_comment($postId, $text, $afterCommentIds = array())
{
    $postId = preg_replace('/\D/', '', (string)$postId);
    if ($postId === '') return '';
    $me = (string)jn_uid();
    $r = jn_curl(JN_HOST . '/post/detail/ANDROID/4.2.2?' . http_build_query(array_merge(
        jn_pub(), array('_key' => jn_key(), 'device_code' => jn_device(), 'post_id' => $postId, 'page_size' => '50')
    )));
    $cs = isset($r['comments']) && is_array($r['comments']) ? $r['comments'] : array();
    for ($i = count($cs) - 1; $i >= 0; $i--) {
        $c = $cs[$i];
        $cid = isset($c['commentID']) ? (string)$c['commentID'] : '';
        if ($cid === '' || in_array($cid, $afterCommentIds, true)) continue;
        if (isset($c['user']['userID']) && (string)$c['user']['userID'] !== $me) continue;
        if ($text !== '' && trim((string)(isset($c['text']) ? $c['text'] : '')) !== trim($text)) continue;
        return $cid;
    }
    return '';
}

/* 送葫芦：credits/transfer。主帖 type_id=1 时 post_id 是帖子 ID，楼层 type_id=2 时是评论 ID */
function jn_credit_transfer($targetId, $type, $score, $reason)
{
    $targetId = preg_replace('/\D/', '', (string)$targetId);
    $type = (int)$type === 2 ? 2 : 1;
    $score = max(1, min(500, (int)$score));
    $reason = trim((string)$reason);
    if ($targetId === '') return array('status' => 0, 'msg' => '目标 ID 空了');
    if ($reason === '') $reason = '一点心意';
    if (function_exists('mb_substr')) $reason = mb_substr($reason, 0, 20, 'UTF-8');
    $key = jn_key();
    if ($key === '') return array('status' => '-2', 'msg' => '没登录，先去面板登录');
    $p = jn_pub();
    $p['_key'] = $key;
    $p['device_code'] = jn_device();
    $p['post_id'] = $targetId;
    $p['type_id'] = (string)$type;
    $p['isadmin'] = '0';
    $p['score'] = (string)$score;
    $p['score_txt'] = $reason;
    $r = jn_curl(JN_HOST . '/credits/transfer/ANDROID/4.2.4', http_build_query($p));
    if (!is_array($r)) return array('status' => '-2', 'msg' => '服务器没回话');
    $msg = isset($r['msg']) ? trim((string)$r['msg']) : '';
    if (isset($r['status']) && $r['status'] == 1 && $msg === '') $msg = '送出去了';
    $r['msg'] = $msg !== '' ? $msg : '没送出去';
    return $r;
}

/* 删自己发的帖子：只有 ANDROID/2.0 认，签名走原生桥（网页版做不了） */
function jn_post_destroy($postId)
{
    $postId = preg_replace('/\D/', '', (string)$postId);
    if ($postId === '') return array('status' => 0, 'msg' => '帖子 ID 空了');
    $key = jn_key();
    if ($key === '') return array('status' => '-2', 'msg' => '没登录');
    $dev = jn_device();
    $sign = jn_native_sign(jn_join_sorted(array('_key' => $key, 'device_code' => $dev, 'post_id' => $postId)));
    if ($sign === '') return array('status' => '-9', 'msg' => '签名桥没启动：删帖只能在 APK 里做');
    $p = jn_pub();
    $p['_key'] = $key;
    $p['device_code'] = $dev;
    $p['post_id'] = $postId;
    $p['sign'] = $sign;
    $r = jn_curl(JN_HOST . '/post/destroy/ANDROID/2.0', http_build_query($p));
    if (!is_array($r)) return array('status' => '-2', 'msg' => '服务器没回话');
    $msg = isset($r['msg']) ? trim((string)$r['msg']) : '';
    if (isset($r['status']) && $r['status'] == 1 && $msg === '') $msg = '删掉了';
    $r['msg'] = $msg !== '' ? $msg : '没删掉';
    return $r;
}

/* 查自己是否已赞过这条 */
function jn_praise_check($postId)
{
    $postId = trim((string)$postId);
    $key = jn_key();
    if ($postId === '' || $key === '') return -1;
    $p = jn_pub();
    $p['_key'] = $key;
    $p['device_code'] = jn_device();
    $p['post_id'] = $postId;
    $r = jn_curl(JN_HOST . '/post/praise/check/ANDROID/2.1', http_build_query($p));
    if (isset($r['status']) && $r['status'] == 1 && isset($r['isPraise'])) return (int)$r['isPraise'];
    return -1;
}

/* 自动乞讨素材：话术库（默认几句，可在页面上改） + 已乞讨过的帖子记录 */
function jn_beg_conf_file()
{
    return jn_data_dir() . '/beg.json';
}

function jn_beg_conf()
{
    $def = array(
        'lines' => array(
            '讨口葫芦喝喝[滑稽]',
            '大佬给点葫芦吧，快揭不开锅了[滑稽]',
            '路过讨饭，一个葫芦也是一份爱[玫瑰]',
            '已经三天没喝葫芦汤了[滑稽]',
            '顶帖换葫芦，等价交换[滑稽][玫瑰]',
        ),
        'cats' => array(),
        'done' => array(),
    );
    $f = jn_beg_conf_file();
    if (!is_file($f)) return $def;
    $j = json_decode((string)@file_get_contents($f), true);
    if (!is_array($j)) return $def;
    return array_merge($def, $j);
}

function jn_beg_save(array $conf)
{
    $conf['done'] = array_slice(array_values(array_unique(array_map('strval', (array)$conf['done']))), -400);
    @file_put_contents(jn_beg_conf_file(), json_encode($conf, JSON_UNESCAPED_UNICODE), LOCK_EX);
}

/* ---------------- 自己的审核帖（审核中 / 未通过） ----------------
   官方 APP「我的帖子 → 审核」用的是一套单独的接口（4.4.1.8 包内 com/huluxia/module/d 的 r4/c4）：
     列表 /postaudit/create/list/ANDROID/2.0?start=&count=    （只认 start/count，别带 user_id，带了直接 100）
     详情 /postaudti/detail/ANDROID/4.1?post_id=              （官方字段名就是 "postaudti"，拼错了也得照抄）
   列表项就是普通帖子结构，靠 status 判状态（TopicWifiItemAdapter 里的写法）：
     status=1 → 审核中；status=2 或 7 → 未通过；其它 → 正常。 */
function jn_audit_list($start = 0, $count = 20)
{
    /* 实测：_key 和 user_id 必须一起带，缺任何一个都回 code=100「出错了，请联系客服」 */
    $q = array_merge(jn_pub(), array(
        '_key'    => jn_key(),
        'user_id' => jn_uid(),
        'start'   => (string) $start,
        'count'   => (string) $count,
    ));
    $r = jn_curl(JN_HOST . '/postaudit/create/list/ANDROID/2.0?' . http_build_query($q));
    if (!isset($r['status']) || $r['status'] != 1) return $r;
    if (!isset($r['posts']) || !is_array($r['posts'])) $r['posts'] = array();
    return $r;
}

/* 审核帖详情：先走 postaudti/detail，拿不到再退回 post/detail（已通过的帖子两边都能看） */
function jn_audit_detail($postId)
{
    $q = array_merge(jn_pub(), array('_key' => jn_key(), 'user_id' => jn_uid(), 'post_id' => (string) $postId));
    $r = jn_curl(JN_HOST . '/postaudti/detail/ANDROID/4.1?' . http_build_query($q));
    if (isset($r['post']) && is_array($r['post']) && $r['post']) return $r;
    return jn_api('post/detail', array('post_id' => $postId, 'page_no' => 1, 'page_size' => 20, 'doc' => 1));
}

/* 状态 → 文案/颜色（跟 APP 里那张小标签一致） */
function jn_audit_status($post)
{
    $st = isset($post['status']) ? (int) $post['status'] : 0;
    if ($st === 1) return array('审核中', '#e8b356', 'wg');
    if ($st === 2 || $st === 7) return array('未通过', '#e07878', 'no');
    return array('已通过', '#5cd08a', 'ok');
}

/* ---------------- 原生签名桥（APK 内 libhuluxia-lib.so + TCP 8130） ----------------
   说明：post/create 等写接口的 sign 由官方原生库 ffb(str, long) 计算，
   网页/纯 PHP 无法复现；APK 内科 MainActivity 启动 SignBridge 监听 127.0.0.1:8130，
   这里把「按 key 字典序拼接的待签串」发过去换签名。 */
function jn_native_sign($str)
{
    $fp = @stream_socket_client('tcp://127.0.0.1:8130', $errno, $errstr, 1.2);
    if (!$fp) return '';
    stream_set_timeout($fp, 2);
    @fwrite($fp, rawurlencode($str) . "\n");
    $line = @fgets($fp, 8192);
    @fclose($fp);
    if ($line === false) return '';
    return trim($line);
}

/* 与 Java Arrays.sort(String[]) + "key+value" 拼接一致（key 均为 ASCII） */
function jn_join_sorted(array $map)
{
    $keys = array_keys($map);
    sort($keys, SORT_STRING);
    $sb = '';
    foreach ($keys as $k) {
        $sb .= $k . (isset($map[$k]) ? (string)$map[$k] : '');
    }
    return $sb;
}

function jn_native_ready()
{
    $fp = @stream_socket_client('tcp://127.0.0.1:8130', $errno, $errstr, 0.6);
    if (!$fp) return false;
    @fclose($fp);
    return true;
}

/* 发帖：sign 覆盖 title/detail/images/device_code/_key/voice 六个字段 */
function jn_post_create($title, $detail, $images, $catId, $tagId)
{
    /* 2026-12 实测可用组合（MuMu + 原生库真机验证）：
       接口 /post/create/ANDROID/4.1.8（4.2.2 亦可），sign = 原生 ffb(按字典序拼 6 字段：
       _key detail device_code images title voice)；必须带上 voice/patcha/user_ids/remindTopics/
       is_app_link 这些老字段，type=0、is_app_post=0，否则服务端回 104「没有权限使用图文混编」。 */
    $dev = '[d]' . jn_uuid();
    $signMap = array(
        'title'       => $title,
        'detail'      => $detail,
        'images'      => $images,
        'device_code' => $dev,
        '_key'        => jn_key(),
        'voice'       => '',
    );
    $sign = jn_native_sign(jn_join_sorted($signMap));
    if ($sign === '') {
        return array('status' => '-9', 'code' => -9, 'msg' => '签名桥未启动：只有在 APK 里才能发帖（网页版没有原生签名库）');
    }
    $p = jn_pub();
    $p['device_code'] = $dev;
    $p['_key'] = jn_key();
    $p['title'] = $title;
    $p['detail'] = $detail;
    $p['images'] = $images;
    $p['voice'] = '';
    $p['patcha'] = '';
    $p['user_ids'] = '';
    $p['remindTopics'] = '';
    $p['is_app_link'] = '3';
    $p['cat_id'] = (string)$catId;
    $p['tag_id'] = (string)$tagId;
    $p['type'] = '0';
    $p['is_app_post'] = '0';
    $p['draft_id'] = '0';
    $p['app_post_version'] = '4.4.1.8';
    $p['app_post_size'] = '0';
    $p['app_post_system'] = '0';
    $p['app_post_url'] = '';
    $p['app_post_language'] = 'zh';
    $p['app_orientation'] = '1';
    $p['app_post_screenshots'] = '';
    $p['recommendTopics'] = '';
    $p['lng'] = '0.0';
    $p['lat'] = '0.0';
    $p['sign'] = $sign;

    $qs = http_build_query($p);
    $last = null;
    foreach (array('4.1.8', '4.2.2') as $v) {
        $r = jn_curl(JN_HOST . '/post/create/ANDROID/' . $v, $qs);
        if (isset($r['status']) && $r['status'] == 1) {
            /* 发帖成功要走「打开刚发的帖子」，这里把帖子 ID 归一化出来 */
            $pid = '';
            foreach (array('postID', 'postId', 'post_id', 'pid', 'id') as $k) {
                if (!empty($r[$k])) { $pid = (string)$r[$k]; break; }
            }
            if ($pid === '' && !empty($r['post']) && is_array($r['post'])) {
                foreach (array('postID', 'postId', 'id') as $k) {
                    if (!empty($r['post'][$k])) { $pid = (string)$r['post'][$k]; break; }
                }
            }
            $r['_post_id'] = $pid;
            return $r;
        }
        $last = $r;
        if (is_array($r) && isset($r['code']) && (int)$r['code'] === 104) break;
    }
    return $last === null ? array('status' => '-3', 'msg' => '无响应') : $last;
}

function jn_sign($map)
{
    ksort($map);
    $s = '';
    foreach ($map as $k => $v) $s .= $k . trim((string)$v);
    return md5($s . JN_SALT);
}

/* 每条接口实测可用的版本；失败的版本会自动往下列降级 */
function jn_ver($path)
{
    static $t = array(
        'account/login'                 => array('4.2.6', '4.2.4'),
        'user/signin'                   => array('4.2.4'),
        'category/list'                 => array('4.2.3'),
        'category/detail'               => array('2.0'),
        'category/subscibe'             => array('2.0'),
        'post/list'                     => array('4.1.8'),
        'post/detail'                   => array('4.2.2'),
        'post/detail/floor'             => array('4.2.2'),
        'post/slide'                    => array('4.1'),
        'post/create'                   => array('4.1.8'),
        'post/create/list'              => array('4.1.8'),
        'post/destroy'                  => array('4.1.8'),
        'post/praise'                   => array('2.1'),
        'post/praise/check'             => array('2.1'),
        'post/favorite/create'          => array('4.1.8'),
        'post/favorite/destroy'         => array('4.1.8'),
        'post/favorite/list'            => array('4.1.8'),
        'post/favorite/check'           => array('2.0'),
        'post/favorite/group/list'      => array('4.1.8'),
        'comment/create'                => array('4.1.8'),
        'comment/create/list'           => array('4.1.8'),
        'comment/destroy'               => array('4.1.8'),
        'activity/list'                 => array('2.1'),
        'space/list'                    => array('2.1'),
        'user/info'                     => array('4.1.8'),
        'user/info/update'              => array('4.2.2'),
        'user/tag/set'                  => array('2.1'),
        'user/exit'                     => array('2.0'),
        'user/identify/check'           => array('4.2.2'),
        'account/security/info'         => array('4.2.2'),
        'message/new/list'              => array('4.1.8'),
        'friendship/check'              => array('2.1'),
        'friendship/follow'             => array('4.1.8'),
        'friendship/unfollow'           => array('4.1.8'),
        'friendship/following/list'     => array('4.1.8'),
        'friendship/follower/list'      => array('4.1.8'),
        'credits/transfer'              => array('4.2.4'),
        'credits/detail'                => array('4.2.4'),
    );
    return isset($t[$path]) ? $t[$path] : array('4.1.8');
}

/* ---------------- 底层请求 ---------------- */

function jn_curl($url, $post = null, $noVerify = false)
{
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($ch, CURLOPT_ENCODING, '');
    curl_setopt($ch, CURLOPT_USERAGENT, JN_UA);
    $ca = dirname(__FILE__) . '/cert.pem';
    if (!$noVerify && is_readable($ca)) curl_setopt($ch, CURLOPT_CAINFO, $ca);
    if ($noVerify) {
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    }
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
    }
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if (($raw === false || $raw === '') && !$noVerify) {
        /* 证书链不被信任（内嵌 PHP 缺 CA / 中间代理）时，免校验再试一次 */
        return jn_curl($url, $post, true);
    }
    if ($raw === false || $raw === '') {
        return array('status' => '-1', 'msg' => '网络错误（' . ($err !== '' ? $err : 'HTTP ' . $code) . '）');
    }
    $j = json_decode($raw, true);
    if (!is_array($j)) return array('status' => '-2', 'msg' => '返回异常', 'raw' => substr($raw, 0, 200));
    return $j;
}


/**
 * 调用接口。$params 只放业务参数（公共参数与 _key 自动补）。
 * $signKeys 传数组表示只签这些字段；传 true 表示签全部业务参数。
 */
function jn_api($path, $params = array(), $signKeys = false, $method = 'GET')
{
    $vers = jn_ver($path);
    $last = null;
    foreach ($vers as $v) {
        $all = array_merge(jn_pub(), array('_key' => jn_key()), $params);
        if ($signKeys === true) {
            $all['sign'] = jn_sign($params + array('device_code' => $all['device_code']));
        } elseif (is_array($signKeys)) {
            $m = array();
            foreach ($signKeys as $k) {
                if (isset($all[$k])) $m[$k] = $all[$k];
            }
            $m['device_code'] = $all['device_code'];
            $all['sign'] = jn_sign($m);
        }
        $qs = http_build_query($all);
        $url = JN_HOST . '/' . $path . '/ANDROID/' . $v;
        if ($method === 'POST') {
            $r = jn_curl($url, $qs);
        } else {
            $r = jn_curl($url . '?' . $qs);
        }
        if (isset($r['status']) && $r['status'] == 1) return $r;
        $last = $r;
        $msg = isset($r['msg']) ? $r['msg'] : '';
        if (strpos($msg, '版本') === false && strpos($msg, '接口') === false) break;
    }
    if ($last !== null && jn_unauth_raw(json_encode($last)) && jn_relogin()) {
        return jn_api($path, $params, $signKeys, $method);
    }
    return $last === null ? array('status' => '-3', 'msg' => '无响应') : $last;
}


function jn_uuid()
{
    $d = openssl_random_pseudo_bytes(16);
    $d[6] = chr(ord($d[6]) & 0x0f | 0x40);
    $d[8] = chr(ord($d[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($d), 4));
}


/* ---------------- 设备码 ----------------
   官方是每台手机一个固定 device_code（只生成一次，之后一直复用）。
   以前每次请求都随机生成，发短信是一台“设备”、登录又是另一台，
   服务端就把刚发的验证码判成“已失效”——所以这里落盘成固定值。 */
function jn_device_file()
{
    $d = jn_data_dir();
    if (!is_dir($d)) @mkdir($d, 0775, true);
    return $d . '/device.txt';
}

/**
 * 站点私有数据目录（登录态、账号池、签到缓存、固定设备码…）
 * 安卓壳每次升级都会把 www 整个删掉重解压，数据放在 www/data 里就会跟着没。
 * 只要发现自己跑在壳里（上级目录有 php/bin/php），就自动改存到 www 外面的 ../jn_data，
 * 这样覆盖安装只重解压 www，账号和登录态都还在。网页部署保持原来的 ./data。
 */
function jn_data_dir()
{
    static $d = null;
    if ($d !== null) return $d;
    $d = __DIR__ . '/data';
    $up = @dirname(__DIR__);
    if ($up && $up !== '' && $up !== '/' && is_dir($up . '/php/bin')) {
        $outer = $up . '/jn_data';
        if (!is_dir($outer)) @mkdir($outer, 0700, true);
        if (is_dir($outer) && is_writable($outer)) $d = $outer;
    }
    if (!is_dir($d)) @mkdir($d, 0700, true);
    return $d;
}

function jn_device()
{
    static $c = null;
    if ($c !== null && $c !== '') return $c;
    $f = jn_device_file();
    $v = is_readable($f) ? trim((string)@file_get_contents($f)) : '';
    if (!preg_match('/^\[d\][0-9a-f\-]{36}$/', $v)) {
        $v = '[d]' . jn_uuid();
        @file_put_contents($f, $v);
    }
    $c = $v;
    return $c;
}

/**
 * 带签名的请求：每次调用都用一个新的 device_code（官方按设备绑定，固定值会被判为异常）
 * $signMap 只放参与签名的字段
 */
function jn_signed_request($path, array $params, array $signMap, array $vers, $method = 'GET', $signDevice = true, $withKey = true)
{
    $dev = jn_device();
    $p = jn_pub();
    $p['device_code'] = $dev;
    /* 登录/发码这类“还没登录”的请求不能带当前账号令牌，否则官方按“换绑设备/切号”处理，刚发的验证码会直接失效 */
    $p['_key'] = $withKey ? jn_key() : '';
    foreach ($params as $k => $v) $p[$k] = $v;

    $sm = $signDevice ? array('device_code' => $dev) : array();
    foreach ($signMap as $k) {
        if (isset($p[$k])) $sm[$k] = $p[$k];
    }
    $p['sign'] = jn_sign($sm);

    $qs = http_build_query($p);
    $last = null;
    foreach ($vers as $v) {
        $url = JN_HOST . '/' . $path . '/ANDROID/' . $v;
        $r = ($method === 'POST') ? jn_curl($url, $qs) : jn_curl($url . '?' . $qs);
        if (isset($r['status']) && $r['status'] == 1) return $r;
        $last = $r;
    }
    return $last;
}

/* 通用取文本（替换云端版老页面里的 file_get_contents，带证书与免校验兜底） */
function jn_fetch($url, $post = null, $noVerify = false)
{
    /* 一批老页面把 cookie 里的 key 当“明文密码”重新登录（md5(key) 当 password 传）。
       这里的 key 其实是登录令牌，登录必然失败，页面就会判成“未登录”。
       识别到这种情况时直接用当前登录态应答，让这些页面能正常往下走。 */
    /* 老页面常把 cookie 里的 ekey（加密串）或过期的旧 key 直接拼进 URL，这里统一换回当前令牌 */
    if ($url !== '' && strpos($url, '/account/login') === false) {
        $curK = jn_key();
        if ($curK !== '' && preg_match('/([?&]_key=)([^&]*)/', $url, $m)) {
            if ($m[2] !== $curK) $url = preg_replace('/([?&]_key=)[^&]*/', '${1}' . $curK, $url, 1);
        }
    }
    if (strpos($url, '/account/login') !== false) {
        $curKey = jn_key();
        if ($curKey !== '') {
            $q = array();
            $qs = parse_url($url, PHP_URL_QUERY);
            if (is_string($qs)) parse_str($qs, $q);
            $pw = isset($q['password']) ? (string)$q['password'] : '';
            /* 老页面两种写法都有：md5(key) 当密码，或直接把 key 当密码 */
            if ($pw !== '' && (strtolower($pw) === md5($curKey) || $pw === $curKey)) {
                return json_encode(array(
                    'status' => 1, 'msg' => '', '_key' => $curKey,
                    'user' => array('userID' => jn_uid(), 'nick' => jn_name()),
                ));
            }
        }
    }
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($ch, CURLOPT_ENCODING, '');
    curl_setopt($ch, CURLOPT_USERAGENT, JN_UA);
    $ca = __DIR__ . '/cert.pem';
    if (!$noVerify && is_readable($ca)) curl_setopt($ch, CURLOPT_CAINFO, $ca);
    if ($noVerify) {
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    }
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($post) ? http_build_query($post) : $post);
    }
    $raw = curl_exec($ch);
    curl_close($ch);
    if (($raw === false || $raw === '') && !$noVerify) return jn_fetch($url, $post, true);
    if (is_string($raw) && jn_unauth_raw($raw) && !$noVerify) {
        if (jn_relogin()) return jn_fetch(jn_swap_key($url), $post, $noVerify);
    }
    return $raw === false ? '' : $raw;
}

function jn_user_fields($r)
{
    $o = array('uid' => '', 'nick' => '', 'level' => '', 'credits' => 0, 'integral' => 0,
               'experience' => 0, 'avatar' => '', 'isSign' => 0);
    if (!is_array($r)) return $o;
    $src = (isset($r['user']) && is_array($r['user'])) ? array_merge($r, $r['user']) : $r;
    $map = array('uid' => 'userID', 'nick' => 'nick', 'level' => 'level', 'credits' => 'credits',
                 'integral' => 'integral', 'experience' => 'experience', 'avatar' => 'avatar', 'isSign' => 'isSign');
    foreach ($map as $k => $sk) {
        if (isset($src[$sk]) && $src[$sk] !== '' && $src[$sk] !== null) $o[$k] = $src[$sk];
    }
    if ($o['uid'] === '' && isset($src['user_id'])) $o['uid'] = $src['user_id'];
    return $o;
}

/* ---------------- 签到状态（本地记录，接口没有可靠字段时兜底） ---------------- */

function jn_sign_file()
{
    return jn_content_dir() . '/sign.json';
}

function jn_sign_state($uid)
{
    $def = array('date' => '', 'cats' => array());
    $f = jn_sign_file();
    if (!is_file($f)) return $def;
    $j = json_decode((string)@file_get_contents($f), true);
    if (!is_array($j) || !isset($j[(string)$uid]) || !is_array($j[(string)$uid])) return $def;
    $one = $j[(string)$uid];
    return array(
        'date' => isset($one['date']) ? (string)$one['date'] : '',
        'cats' => (isset($one['cats']) && is_array($one['cats'])) ? $one['cats'] : array(),
    );
}

function jn_sign_mark($uid, $cid = 0)
{
    if ((string)$uid === '') return false;
    $f = jn_sign_file();
    $j = array();
    if (is_file($f)) {
        $t = json_decode((string)@file_get_contents($f), true);
        if (is_array($t)) $j = $t;
    }
    $k = (string)$uid;
    $cats = (isset($j[$k]['cats']) && is_array($j[$k]['cats'])) ? $j[$k]['cats'] : array();
    $cid = (int)$cid;
    if ($cid > 0 && !in_array($cid, $cats)) $cats[] = $cid;
    $j[$k] = array('date' => date('Y-m-d'), 'cats' => $cats);
    @file_put_contents($f, json_encode($j, JSON_UNESCAPED_UNICODE));
    @chmod($f, 0600);
    /* APK 内 assets 可能只读，再用 cookie 记一份，换页也能读到 */
    if (!headers_sent()) {
        $exp = time() + 86400 * 30;
        if (PHP_VERSION_ID >= 70300) setcookie('jn_sign', date('Y-m-d'), array('expires' => $exp, 'path' => '/', 'samesite' => 'Lax'));
        else setcookie('jn_sign', date('Y-m-d'), $exp, '/');
        $_COOKIE['jn_sign'] = date('Y-m-d');
    }
    return true;
}

/* 官方「今天到底签没签」：user/signin/detail 的 thisDay[今天-1] === 1 就是已签。
   葫芦侠的签到是「每天一次、不分板块」，所以这一个值就够页面和批量签到用。
   结果按 uid 落到 data/signstate.json，2 分钟内复用，避免每个页面都多一次请求。 */
function jn_sign_state_file()
{
    return jn_content_dir() . '/signstate.json';
}

function jn_sign_official($uid = null, $force = false)
{
    $uid = ($uid === null || (string)$uid === '') ? jn_uid() : (string)$uid;
    $day = (int)date('j');
    $def = array('signed' => false, 'days' => 0, 'today' => 0, 'ts' => 0);
    if ($uid === '' || jn_key() === '') return $def;

    $f = jn_sign_state_file();
    $all = array();
    if (is_file($f)) {
        $t = json_decode((string)@file_get_contents($f), true);
        if (is_array($t)) $all = $t;
    }
    $today = date('Y-m-d');
    if (!$force && isset($all[$uid]) && is_array($all[$uid])
        && isset($all[$uid]['d']) && $all[$uid]['d'] === $today
        && (time() - (int)$all[$uid]['ts']) < 120) {
        $c = $all[$uid];
        $c['signed'] = !empty($c['signed']);
        return $c;
    }

    $r = jn_signed_request('user/signin/detail', array(), array(), array('4.0'));
    $out = $def;
    $out['ts'] = time();
    $out['d'] = $today;
    if (isset($r['status']) && $r['status'] == 1 && !empty($r['thisDay']) && is_array($r['thisDay'])) {
        $today = isset($r['thisDay'][$day - 1]) ? (int)$r['thisDay'][$day - 1] : 0;
        /* 1 = 已签，0 = 未签，2 = 还没到的日子 */
        $out['today'] = $today;
        $out['signed'] = ($today === 1);
        $out['days'] = isset($r['continueDays']) ? (int)$r['continueDays'] : 0;
    } elseif (jn_unauth_raw(json_encode($r))) {
        /* 未登录 / 令牌失效时不要缓存成“未签”，免得把已签状态盖掉 */
        return $def;
    } else {
        /* 接口异常：只用本地记录兜底，且不写缓存（否则一次网络抖动会把“已签”盖成“未签”） */
        $s = jn_sign_state($uid);
        $out['signed'] = ($s['date'] === date('Y-m-d'));
        $out['ts'] = 0;
        return $out;
    }
    $all[$uid] = $out;
    @file_put_contents($f, json_encode($all, JSON_UNESCAPED_UNICODE));
    @chmod($f, 0600);
    if (!headers_sent()) {
        $exp = time() + 86400 * 30;
        if (PHP_VERSION_ID >= 70300) setcookie('jn_sign', $out['signed'] ? date('Y-m-d') : '', array('expires' => $exp, 'path' => '/', 'samesite' => 'Lax'));
        else setcookie('jn_sign', $out['signed'] ? date('Y-m-d') : '', $exp, '/');
        $_COOKIE['jn_sign'] = $out['signed'] ? date('Y-m-d') : '';
    }
    return $out;
}

/* 批量签到前的统一闸门：传某个账号的令牌，今天签过就返回 true，别再去打一遍接口 */
function jn_sign_already($key = null, $uid = null)
{
    $key = ($key === null) ? jn_key() : (string)$key;
    if ($key === '') return false;
    $oldE = isset($_COOKIE['ekey']) ? $_COOKIE['ekey'] : null;
    $oldU = isset($_COOKIE['uid']) ? $_COOKIE['uid'] : null;
    $_COOKIE['ekey'] = $key;
    $_COOKIE['_key'] = $key;
    $u = ($uid === null) ? '' : (string)$uid;
    if ($u !== '') $_COOKIE['uid'] = $u;
    $st = jn_sign_official($u !== '' ? $u : null);
    if ($oldE === null) unset($_COOKIE['ekey'], $_COOKIE['_key']); else { $_COOKIE['ekey'] = $oldE; $_COOKIE['_key'] = $oldE; }
    if ($oldU === null) unset($_COOKIE['uid']); else $_COOKIE['uid'] = $oldU;
    return !empty($st['signed']);
}

function jn_signed_today($uid)
{
    /* 先问官方，官方不可用时才看本地记录 / cookie */
    $o = jn_sign_official($uid);
    if (!empty($o['ts'])) return !empty($o['signed']);
    if (isset($_COOKIE['jn_sign']) && $_COOKIE['jn_sign'] === date('Y-m-d')) return true;
    $s = jn_sign_state($uid);
    return $s['date'] === date('Y-m-d');
}

/* ---------------- 登录态 ---------------- */

function jn_key()
{
    if (!empty($_COOKIE['ekey'])) return $_COOKIE['ekey'];
    if (!empty($_COOKIE['_key'])) return $_COOKIE['_key'];
    if (!empty($_SESSION['ekey'])) return $_SESSION['ekey'];
    return '';
}

function jn_uid()
{
    if (!empty($_COOKIE['uid'])) return $_COOKIE['uid'];
    if (!empty($_SESSION['uid'])) return $_SESSION['uid'];
    return '';
}

function jn_name()
{
    if (!empty($_COOKIE['name'])) return $_COOKIE['name'];
    if (!empty($_SESSION['name'])) return $_SESSION['name'];
    return '';
}

function jn_logged()
{
    return jn_key() !== '';
}

function jn_set_user($key, $uid, $name, $phone = '')
{
    $exp = time() + 86400 * 30;
    /* 老页面认的是 phone / key 这几个 cookie，不补上的话它们会直接 302 去 login.php */
    if ($phone === '' && preg_match('/^1\d{10}$/', (string)$name)) $phone = (string)$name;
    $jar = array('ekey' => $key, '_key' => $key, 'key' => $key, 'uid' => $uid, 'name' => $name);
    if ($phone !== '') $jar['phone'] = $phone;
    foreach ($jar as $k => $v) {
        if (PHP_VERSION_ID >= 70300) {
            setcookie($k, $v, array('expires' => $exp, 'path' => '/', 'httponly' => false, 'samesite' => 'Lax'));
        } else {
            setcookie($k, $v, $exp, '/');
        }
    }
    $_COOKIE['ekey'] = $key;
    $_COOKIE['_key'] = $key;
    $_COOKIE['key'] = $key;
    $_COOKIE['uid'] = $uid;
    $_COOKIE['name'] = $name;
    if ($phone !== '') $_COOKIE['phone'] = $phone;
}

function jn_logout()
{
    /* 老页面还会读 'key' / 'phone' / 'hulu' 这些 cookie，
       只清 ekey/_key 的话 jn_logged() 仍为真，退出后又被弹回 tool.php，看上去就是“点了没反应” */
    foreach (array('ekey', '_key', 'key', 'uid', 'name', 'phone', 'hulu') as $k) {
        setcookie($k, '', time() - 3600, '/');
        unset($_COOKIE[$k]);
    }
}

/* 手机号 + 密码登录（login_type=2，password 传 md5） */
function jn_login($account, $password)
{
    $r = jn_signed_request(
        'account/login',
        array('account' => $account, 'login_type' => '2', 'password' => md5($password), 'voice_code' => ''),
        array('account', 'password', 'voice_code'),
        array('4.2.4', '4.2.6')
    );
    if (isset($r['status']) && $r['status'] == 1 && !empty($r['_key'])) {
        $f = jn_user_fields($r);
        jn_set_user($r['_key'], (string)$f['uid'], $f['nick'] !== '' ? $f['nick'] : $account, $account);
        $exp = time() + 86400 * 30;
        foreach (array('key' => $r['_key'], 'phone' => $account) as $ck => $cv) {
            if (PHP_VERSION_ID >= 70300) setcookie($ck, $cv, array('expires' => $exp, 'path' => '/', 'samesite' => 'Lax'));
            else setcookie($ck, $cv, $exp, '/');
            $_COOKIE[$ck] = $cv;
        }
        return $r;
    }
    return $r === null ? array('status' => '-3', 'msg' => '无响应') : $r;
}

/* ---------------- 手机短信验证码登录 ----------------
   官方流程（反编译 4.4.x 客户端得到）：
   1) 滑动腾讯行为验证码（AppID 2054854677）→ 拿到 ticket + randstr；
   2) /vcode/send/ANDROID/4.0  phone + bussiness_type + send_type + ticket + rand  → 发短信；
   3) /account/login/ANDROID/4.x  login_type=1、account=手机号、voice_code=短信码、password 留空。
   票据由官方服务端校验，所以第 1 步必须真人划一次，脚本过不去。 */

/* 短信链路调试日志（不含令牌），排查“验证码失效”时看前后两次的 device/返回 */
function jn_sms_log(array $one)
{
    $d = jn_data_dir();
    if (!is_dir($d)) @mkdir($d, 0775, true);
    $f = $d . '/sms.log.json';
    $all = is_readable($f) ? json_decode((string)@file_get_contents($f), true) : array();
    if (!is_array($all)) $all = array();
    $one['t'] = date('Y-m-d H:i:s');
    $one['dev'] = jn_device();
    $all[] = $one;
    if (count($all) > 30) $all = array_slice($all, -30);
    @file_put_contents($f, json_encode($all, JSON_UNESCAPED_UNICODE));
}

function jn_send_vcode($phone, $ticket, $randstr, $btype = '1', $sendType = '1')
{
    $phone = trim((string)$phone);
    if (!preg_match('/^1\d{10}$/', $phone)) return array('status' => '-1', 'msg' => '手机号格式不对');
    if (trim((string)$ticket) === '') return array('status' => '-1', 'msg' => '没有拿到滑块票据，先划一次滑块');

    $r = jn_signed_request(
        'vcode/send',
        array(
            'phone' => $phone,
            'bussiness_type' => (string)$btype,
            'send_type' => (string)$sendType,
            'ticket' => (string)$ticket,
            'rand' => (string)$randstr,
        ),
        array('phone', 'bussiness_type', 'send_type', 'ticket', 'rand'),
        array('4.0')
    );
    jn_sms_log(array('stage' => 'send', 'account' => $phone, 'btype' => (string)$btype, 'res' => $r));
    if (isset($r['status']) && $r['status'] == 1) return $r;
    $msg = isset($r['msg']) ? (string)$r['msg'] : '';
    if ($msg === '') $msg = '发送失败，稍后再试';
    if (strpos($msg, '行为验证码') !== false) $msg = '滑块票据过期了，再划一次';
    if (strpos($msg, '频繁') !== false || strpos($msg, '过快') !== false) $msg = '发得太频繁了，等 1 分钟再点';
    return array('status' => '-1', 'msg' => $msg, 'raw' => $r);
}

function jn_login_vcode($account, $code)
{
    $account = trim((string)$account);
    $code = trim((string)$code);
    if (!preg_match('/^1\d{10}$/', $account)) return array('status' => '-1', 'msg' => '手机号格式不对');
    if (!preg_match('/^\d{4,8}$/', $code)) return array('status' => '-1', 'msg' => '短信验证码一般是 6 位数字');

    $detail = array();
    $tryLogin = function ($vers, $extra = array()) use ($account, $code, &$detail) {
        $params = array_merge(array(
            'account' => $account,
            'login_type' => '1',
            'password' => '',
            'voice_code' => $code,
        ), $extra);
        $r = jn_signed_request('account/login', $params, array('account', 'password', 'voice_code'), array($vers), 'GET', true, false);
        jn_sms_log(array('stage' => 'login', 'vers' => $vers, 'extra' => $extra, 'res' => $r));
        if (isset($r['status']) && $r['status'] == 1 && !empty($r['_key'])) return $r;
        $detail[] = $vers . (empty($extra) ? '' : ('+' . implode(',', array_keys($extra)))) . '：' . (isset($r['msg']) ? $r['msg'] : '无返回');
        return null;
    };

    /* 官方 4.4.x 走 account/login/ANDROID/4.2.6；4.2.4 作为兜底 */
    $r = $tryLogin('4.2.6');
    if (!$r) $r = $tryLogin('4.2.4');
    /* 再兜一次：带上 bussiness_type，部分账号的验证码是按业务类型存的 */
    if (!$r) $r = $tryLogin('4.2.6', array('bussiness_type' => '1'));
    /* 最后兜一次：先用 vcode/verify 核实一遍短信码，再登录（找回密码那条链路就是这样） */
    if (!$r) {
        $vr = jn_signed_request(
            'vcode/verify',
            array('phone' => $account, 'bussiness_type' => '1', 'vcode' => $code),
            array('phone', 'bussiness_type', 'vcode'),
            array('4.0'),
            'GET',
            true,
            false
        );
        jn_sms_log(array('stage' => 'verify', 'res' => $vr));
        if (isset($vr['status']) && $vr['status'] == 1) {
            $r = $tryLogin('4.2.6');
        } else {
            $detail[] = 'verify：' . (isset($vr['msg']) ? $vr['msg'] : '无返回');
        }
    }

    if ($r) {
        $f = jn_user_fields($r);
        jn_set_user($r['_key'], (string)$f['uid'], $f['nick'] !== '' ? $f['nick'] : $account, $account);
        $exp = time() + 86400 * 30;
        foreach (array('key' => $r['_key'], 'phone' => $account) as $ck => $cv) {
            if (PHP_VERSION_ID >= 70300) setcookie($ck, $cv, array('expires' => $exp, 'path' => '/', 'samesite' => 'Lax'));
            else setcookie($ck, $cv, $exp, '/');
            $_COOKIE[$ck] = $cv;
        }
        return $r;
    }

    $last = end($detail);
    $msg = '验证码不对或已过期，重新获取一条';
    if (is_string($last)) {
        if (strpos($last, '失效') !== false || strpos($last, '过期') !== false) {
            $msg = '这条短信码已经失效了，点「重新获取」再来一条';
        } elseif (strpos($last, '频繁') !== false || strpos($last, '过多') !== false) {
            $msg = '验证码试错次数太多，等 5 分钟再登';
        }
    }
    return array('status' => '-1', 'msg' => $msg, 'detail' => implode(' / ', $detail));
}

/* ---------------- 登录态自动续期（检测到未登录 → 用账号池里的当前账号自动重登） ---------------- */
function jn_relogin_file()
{
    $d = jn_data_dir();
    if (!is_dir($d)) @mkdir($d, 0775, true);
    return $d . '/relogin.json';
}

function jn_relogin_state()
{
    $f = jn_relogin_file();
    $j = is_readable($f) ? json_decode((string)@file_get_contents($f), true) : array();
    return is_array($j) ? $j : array();
}

function jn_relogin_state_set(array $st)
{
    return @file_put_contents(jn_relogin_file(), json_encode($st, JSON_UNESCAPED_UNICODE)) !== false;
}

/**
 * 未登录判定：官方所有接口在令牌失效时统一返回 code 103 / “未登录”
 */
function jn_unauth_raw($raw)
{
    if (!is_string($raw) || $raw === '') return false;
    if (preg_match('/"code"\s*:\s*"?103"?/', $raw)) return true;
    if (preg_match('/"code"\s*:\s*"?1001"?/', $raw)) return true;
    if (strpos($raw, '未登录') !== false) return true;
    if (strpos($raw, '重新登录') !== false) return true;
    return false;
}

/**
 * 用账号池里与当前 uid 对应的账号密码重新登录一次
 * - 同一账号 60 秒内最多尝试一次（官方登录限频，失败会锁一段时间）
 * - 内部有重入保护，jn_login 走 jn_signed_request 不会再次触发本函数
 */
function jn_relogin($force = false)
{
    static $doing = false;
    if ($doing) return false;
    $uid = jn_uid();
    if ($uid === '') return false;

    $st = jn_relogin_state();
    $last = isset($st['try_' . $uid]) ? (int)$st['try_' . $uid] : 0;
    if (!$force && time() - $last < 60) return false;

    $acc = null;
    foreach (jn_acc_all() as $it) {
        if ((string)(isset($it['uid']) ? $it['uid'] : '') === (string)$uid) { $acc = $it; break; }
    }
    if ($acc === null) return false;
    $pwd = jn_acc_crypt($acc['pwd'], true);
    if ($pwd === '') return false;

    $st['try_' . $uid] = time();
    jn_relogin_state_set($st);

    $doing = true;
    $r = jn_login($acc['account'], $pwd);
    $doing = false;

    if (isset($r['status']) && $r['status'] == 1) {
        $fl = jn_user_fields($r);
        jn_acc_save($acc['account'], $pwd, array(
            'uid'   => $fl['uid'],
            'nick'  => $fl['nick'] !== '' ? $fl['nick'] : $acc['account'],
            'level' => $fl['level'],
        ));
        $st = jn_relogin_state();
        $st['ok_' . $uid] = time();
        jn_relogin_state_set($st);
        $GLOBALS['jn_relogin_done'] = 1;
        return true;
    }
    return false;
}

/** 把 URL 里的旧 _key 换成当前 _key（重登成功后重发同一条请求用） */
function jn_swap_key($url)
{
    $k = jn_key();
    if ($k === '') return $url;
    if (preg_match('/([?&]_key=)[^&]*/', $url)) {
        return preg_replace('/([?&]_key=)[^&]*/', '${1}' . $k, $url, 1);
    }
    return $url . (strpos($url, '?') === false ? '?' : '&') . '_key=' . $k;
}

/**
 * 页面打开时的登录态自检：令牌失效就自动重登，避免“导航显示已登录、正文却提示未登录”
 * 同一账号 10 分钟内只校验一次，不拖慢页面
 */
function jn_keepalive()
{
    static $done = false;
    if ($done) return;
    $done = true;
    if (!jn_logged()) return;
    $uid = jn_uid();
    $st = jn_relogin_state();
    $chk = isset($st['chk_' . $uid]) ? (int)$st['chk_' . $uid] : 0;
    if (time() - $chk < 600) return;
    $st['chk_' . $uid] = time();
    jn_relogin_state_set($st);

    $r = jn_api('user/info', array('user_id' => $uid));
    if (isset($r['status']) && $r['status'] == 1) return;
    if (jn_unauth_raw(json_encode($r))) jn_relogin(true);
}

/* 签到（单板块）：time 必须是毫秒，签名只覆盖 cat_id + time */
/* 原生签名是否真的可用（结果必须是十六进制串；桥挂了会回 "ERR ..."） */
function jn_native_sign_ok($str)
{
    $s = jn_native_sign($str);
    if ($s === '' || stripos($s, 'ERR') === 0) return '';
    return preg_match('/^[0-9a-fA-F]{8,128}$/', $s) ? $s : '';
}

/* 官方是否可用原生签名库（只有 APK 里才有；纯网页版没有） */
function jn_can_sign()
{
    static $c = null;
    /* md5(串+盐) 这套纯 PHP 就能算，网页版也能签，不再依赖 APK 里的原生库 */
    if ($c === null) $c = true;
    return $c;
}

/* ---------------- 签到签名：多候选自动试，试中了记住 ----------------
   sign = md5("cat_id<id>time<time>" + 固定盐)，大小写以服务端为准。
   公开实现里出现过两个盐，且 time 有秒/毫秒两种写法，所以这里都做成候选，
   第一个被官方受理的就写进 data/signmode.json，以后所有板块都用它。 */
/* 实测（2027-01-01，账号 13800000000）：官方受理的是下面这个盐，
   sign = md5("cat_id<id>time<time>" + 盐) 全大写，POST 表单体送 sign，秒/毫秒都行。 */
function jn_sign_salts()
{
    return array('cPqzc91RXPJlNiWSPrDpzJjo2YuiImtx', JN_SALT, 'fa1c28a5b62e79c3e63d9030b6142e4b');
}

function jn_sign_modes()
{
    $m = array();
    foreach (jn_sign_salts() as $i => $salt) {
        $m[] = array('id' => 'md5' . ($i + 1) . '_ms', 'unit' => 'ms', 'salt' => $salt, 'name' => 'md5 盐' . ($i + 1) . ' / 毫秒');
        $m[] = array('id' => 'md5' . ($i + 1) . '_s', 'unit' => 's', 'salt' => $salt, 'name' => 'md5 盐' . ($i + 1) . ' / 秒');
    }
    $m[] = array('id' => 'native_ms', 'unit' => 'ms', 'salt' => null, 'name' => '官方 so 原生签名 / 毫秒');
    return $m;
}

function jn_sign_mode_by_id($id)
{
    foreach (jn_sign_modes() as $m) if ($m['id'] === $id) return $m;
    return null;
}

function jn_signmode_file()
{
    return jn_data_dir() . '/signmode.json';
}

function jn_signmode_get()
{
    $f = jn_signmode_file();
    if (!is_file($f)) return '';
    $j = json_decode((string)@file_get_contents($f), true);
    return (is_array($j) && !empty($j['mode'])) ? (string)$j['mode'] : '';
}

function jn_signmode_set($id)
{
    @file_put_contents(jn_signmode_file(), json_encode(array('mode' => (string)$id, 'ts' => time())), LOCK_EX);
}

/* 按模式算签名：$str 是按 key 字典序拼出来的待签串 */
function jn_sign_calc($mode, $str)
{
    if ($mode['salt'] === null) return jn_native_sign_ok($str);
    return strtoupper(md5($str . $mode['salt']));
}

/* 发一次签到请求：官方的形状是 POST，cat_id/time 在 query，sign 在表单体 */
function jn_signin_send($catId, $t, $sign, $key = null)
{
    $q = jn_pub();
    $q['device_code'] = jn_device();
    $q['_key'] = $key === null ? jn_key() : (string)$key;
    $q['cat_id'] = (string)$catId;
    $q['time'] = $t;
    return jn_curl(JN_HOST . '/user/signin/ANDROID/4.2.6?' . http_build_query($q), 'sign=' . rawurlencode($sign));
}

function jn_signin_ok_resp($r)
{
    if (!is_array($r)) return false;
    if (isset($r['status']) && $r['status'] == 1) return true;
    $msg = isset($r['msg']) ? (string)$r['msg'] : '';
    return ($msg !== '' && (strpos($msg, '已签') !== false || strpos($msg, '签过') !== false || strpos($msg, '重复') !== false));
}

/* 单板块签到：没锁定模式时把候选挨个试一遍（最多 5 发），试中即锁定 */
function jn_signin($catId = 0, $key = null)
{
    $catId = (int)$catId;
    if ($catId <= 0) {
        $cats = jn_cats_all();
        $k = array_keys($cats);
        $catId = !empty($k) ? (int)$k[0] : 2;
    }
    $locked = jn_signmode_get();
    $modes = $locked !== '' && jn_sign_mode_by_id($locked) ? array(jn_sign_mode_by_id($locked)) : jn_sign_modes();

    $tried = array();
    $last = null;
    foreach ($modes as $m) {
        $t = $m['unit'] === 's' ? (string)time() : (string)round(microtime(true) * 1000);
        $str = jn_join_sorted(array('cat_id' => (string)$catId, 'time' => $t));
        $sign = jn_sign_calc($m, $str);
        if ($sign === '') {
            $tried[] = array('mode' => $m['id'], 'msg' => '签名算不出来（原生库不在）');
            continue;
        }
        $r = jn_signin_send($catId, $t, $sign, $key);
        $tried[] = array('mode' => $m['id'], 'msg' => (isset($r['msg']) ? (string)$r['msg'] : '') . ' #' . (isset($r['code']) ? $r['code'] : '?'));
        if (jn_signin_ok_resp($r)) {
            if ($locked === '') jn_signmode_set($m['id']);   /* 试中即锁定，后面板块不再试 */
            $r['mode'] = $m['id'];
            return $r;
        }
        $last = $r;
    }

    if ($last === null) {
        return array(
            'status' => '-9', 'code' => -9,
            'msg' => '所有签名方式都算不出来：网页版没有官方签名库，md5 候选也没被受理；请用 APK 打开点签到',
            'tried' => $tried,
        );
    }
    $last['tried'] = $tried;
    $last['msg'] = isset($last['msg']) ? $last['msg'] : '签到失败';
    return $last;
}

/* 签到（全部板块：接口列表 ∪ 内置表） */
function jn_signin_all($cats = null)
{
    if ($cats === null) $cats = jn_cats_all();
    $ok = 0; $fail = 0; $log = array();
    foreach ($cats as $cid => $cname) {
        $r = jn_signin($cid);
        $msg = isset($r['msg']) ? $r['msg'] : '';
        if (isset($r['status']) && $r['status'] == 1) {
            $ok++; $log[] = array($cid, $cname, 1, '成功');
        } elseif (strpos($msg, '已签到') !== false || strpos($msg, '已经签到') !== false) {
            $ok++; $log[] = array($cid, $cname, 1, '已签过');
        } else {
            $fail++; $log[] = array($cid, $cname, 0, $msg);
        }
    }
    return array('ok' => $ok, 'fail' => $fail, 'log' => $log);
}

/* 全部板块：接口 + 内置兜底表（接口挂掉也不影响签到） */
function jn_cats_all()
{
    static $cache = null;
    if ($cache !== null) return $cache;
    $cats = array();
    $r = jn_api('category/list');
    if (isset($r['status']) && $r['status'] == 1 && !empty($r['categories'])) {
        foreach ($r['categories'] as $c) {
            if (!empty($c['categoryID'])) $cats[$c['categoryID']] = $c['title'];
        }
    }
    foreach (jn_fallback_cats() as $cid => $name) {
        if (!isset($cats[$cid])) $cats[$cid] = $name;
    }
    /* 活动类板块不是可签到板块，统一在这里剔除，各页面计数口径一致 */
    foreach ($cats as $cid => $name) {
        $t = trim((string)$name);
        if (preg_match('/^(3楼|三楼)?活动$/u', $t) || intval($cid) === 94 || intval($cid) === 33) unset($cats[$cid]);
    }
    $cache = $cats;
    return $cats;
}

function jn_fallback_cats()
{
    return array(
        1 => '3楼公告版', 2 => '泳池', 3 => '自拍', 4 => '游戏', 6 => '意见反馈',
        16 => '玩机广场', 22 => '英雄联盟', 29 => '次元阁', 33 => '3楼活动',
        43 => '实用软件', 44 => '玩机教程', 45 => '原创技术', 57 => '头像签名',
        58 => '恶搞', 63 => '我的世界', 70 => '福利活动', 71 => '王者荣耀',
        76 => '娱乐天地', 81 => '手机美化', 82 => '3楼学院', 92 => '模型玩具',
        96 => '技术分享', 98 => '制图工坊', 108 => '新游推荐',
        111 => 'Steam', 115 => '金铲铲之战', 119 => '爱国爱党', 125 => '妙易堂',
        126 => '三角洲行动', 127 => '夏日炎炎', 128 => 'AI星球', 129 => '洛克王国：世界',
        130 => '影之刃零',
    );
}

/* ---------------- 统一 UI 注入 ---------------- */

function jn_bar_html()
{
    $cur = basename(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
    $wrap = 'position:fixed;left:0;right:0;top:0;z-index:99999;height:54px;'
          . 'background:linear-gradient(180deg,rgba(13,18,24,.90),rgba(10,14,19,.72));'
          . 'backdrop-filter:blur(20px) saturate(1.2);-webkit-backdrop-filter:blur(20px) saturate(1.2);'
          . 'border-bottom:1px solid rgba(120,165,225,.18);'
          . 'box-shadow:0 6px 22px rgba(0,0,0,.34),inset 0 1px 0 rgba(255,255,255,.06);'
          . 'display:flex;align-items:center;gap:9px;padding:0 10px;overflow:hidden;';
    $brand = '<a href="./tool.php" style="flex:0 0 auto;display:flex;align-items:center;gap:6px;'
           . 'color:#e7edf5;text-decoration:none;font-size:14.5px;font-weight:700;letter-spacing:.3px">'
           . '<span style="width:10px;height:10px;border-radius:50%;background:linear-gradient(140deg,#5aa8ff,#20c7a8);'
           . 'box-shadow:0 0 12px rgba(63,140,255,.9),0 0 0 3px rgba(63,140,255,.14);display:inline-block"></span>小Jn</a>';
    $nav = 'flex:1 1 auto;display:flex;align-items:center;gap:6px;overflow-x:auto;overflow-y:hidden;'
         . '-webkit-overflow-scrolling:touch;white-space:nowrap;height:100%;scrollbar-width:none';
    $btn = 'flex:0 0 auto;white-space:nowrap;padding:6px 11px;border-radius:20px;'
         . 'color:#a7b4c4;text-decoration:none;font-size:12.5px;font-weight:500;line-height:1.2;';
    $on  = 'flex:0 0 auto;white-space:nowrap;padding:6px 12px;border-radius:20px;'
         . 'color:#fff;text-decoration:none;font-size:12.5px;font-weight:600;line-height:1.2;'
         . 'background:linear-gradient(180deg,#4b93ff,#2b63bd);border:1px solid rgba(140,190,255,.35);'
         . 'box-shadow:0 3px 12px rgba(43,99,189,.45),inset 0 1px 0 rgba(255,255,255,.25);';
    /* 顶栏只放“面板”，其余功能都在面板卡片里，避免重复入口 */
    $items = array(
        array('tool.php', '面板'),
    );
    $bar = '<div id="jn-bar" style="' . $wrap . '">' . $brand . '<div style="' . $nav . '">';
    foreach ($items as $it) {
        $bar .= '<a href="./' . $it[0] . '" style="' . ($cur === $it[0] ? $on : $btn) . '">' . $it[1] . '</a>';
    }
    $bar .= '</div>';
    if (jn_logged()) {
        $n = htmlspecialchars(jn_name() !== '' ? jn_name() : '我的', ENT_QUOTES, 'UTF-8');
        $u = urlencode(jn_uid());
        $short = mb_strlen($n, 'UTF-8') > 6 ? mb_substr($n, 0, 6, 'UTF-8') : $n;
        $bar .= '<a href="./user.php?uid=' . $u . '" style="flex:0 0 auto;display:flex;align-items:center;gap:5px;'
              . 'padding:4px 10px 4px 5px;border-radius:20px;background:#1c2a3b;border:1px solid #2a3f57;'
              . 'color:#cfe2ff;text-decoration:none;font-size:12.5px;max-width:106px">'
              . '<span style="width:21px;height:21px;border-radius:50%;flex:0 0 auto;display:flex;align-items:center;'
              . 'justify-content:center;background:linear-gradient(150deg,#2f6fd0,#1b3f70);font-size:10.5px;font-weight:700">'
              . mb_substr($short, 0, 1, 'UTF-8') . '</span>'
              . '<span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">' . $short . '</span></a>';
        $bar .= '<a href="./login.php?logout=1" onclick="return confirm(\'确定退出当前账号？退出后需要重新登录。\')" '
              . 'style="flex:0 0 auto;padding:6px 10px;border-radius:20px;background:#3a1f21;border:1px solid #57302f;'
              . 'color:#ffb3b3;text-decoration:none;font-size:12.5px">退出</a>';
    } else {
        $bar .= '<a href="./login.php" style="flex:0 0 auto;padding:6px 13px;border-radius:20px;'
              . 'background:linear-gradient(180deg,#4b93ff,#2a6fd6);color:#fff;text-decoration:none;font-size:12.5px;font-weight:650">登录</a>';
    }
    $bar .= '</div><div style="height:54px"></div>';
    $bar .= jn_nav_tip_html();
    return $bar;
}

/* ---------------- 账号池（批量登录 / 多账号管理） ---------------- */

function jn_acc_file()
{
    $dir = jn_data_dir();
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $tag = substr(hash_hmac('sha256', jn_dev_id(), JN_SALT), 0, 16);
    $f = $dir . '/acc_' . $tag . '.php';
    if (!file_exists($f)) jn_acc_migrate($dir, $f);
    return $f;
}

/* 老版本的公共池（data/acc.php）在第一次被访问时迁到当前浏览器名下，之后改名为 acc.legacy.php 备份 */
function jn_acc_migrate($dir, $target)
{
    $legacy = $dir . '/acc.php';
    if (!file_exists($legacy)) return;
    $raw = (string) @file_get_contents($legacy);
    $p = strpos($raw, "\n");
    $body = $p === false ? '' : substr($raw, $p + 1);
    $j = json_decode($body, true);
    if (is_array($j) && $j) @file_put_contents($target, "<?php exit; ?>\n" . json_encode($j, JSON_UNESCAPED_UNICODE));
    @rename($legacy, $dir . '/acc.legacy.php');
}

function jn_acc_crypt($s, $dec = false)
{
    $key = substr(JN_SALT, 0, 16);
    if (function_exists('openssl_encrypt')) {
        if ($dec) {
            $r = @openssl_decrypt(base64_decode($s), 'AES-128-ECB', $key, OPENSSL_RAW_DATA);
            return $r === false ? '' : $r;
        }
        return base64_encode(openssl_encrypt($s, 'AES-128-ECB', $key, OPENSSL_RAW_DATA));
    }
    return $dec ? base64_decode($s) : base64_encode($s);
}

function jn_acc_all()
{
    $f = jn_acc_file();
    if (!is_readable($f)) return array();
    $raw = file_get_contents($f);
    $p = strpos($raw, "\n");
    $j = json_decode($p === false ? '' : substr($raw, $p + 1), true);
    return is_array($j) ? $j : array();
}

function jn_acc_write(array $list)
{
    return @file_put_contents(jn_acc_file(), "<?php exit; ?>\n" . json_encode($list, JSON_UNESCAPED_UNICODE)) !== false;
}

function jn_acc_save($account, $password, $info = array())
{
    $list = jn_acc_all();
    $hit = -1;
    foreach ($list as $i => $it) if ($it['account'] === $account) { $hit = $i; break; }
    $row = array(
        'account' => $account,
        'pwd'     => jn_acc_crypt($password),
        'uid'     => isset($info['uid']) ? (string)$info['uid'] : '',
        'nick'    => isset($info['nick']) ? $info['nick'] : '',
        'level'   => isset($info['level']) ? $info['level'] : '',
        'key'     => isset($info['key']) ? (string)$info['key'] : '',
        'ts'      => time(),
    );
    if ($hit >= 0) $list[$hit] = $row; else $list[] = $row;
    jn_acc_write($list);
    return $row;
}

function jn_acc_del($account)
{
    $out = array();
    foreach (jn_acc_all() as $it) if ($it['account'] !== $account) $out[] = $it;
    return jn_acc_write($out);
}

function jn_acc_switch($account)
{
    foreach (jn_acc_all() as $it) {
        if ($it['account'] !== $account) continue;
        $pwd = jn_acc_crypt($it['pwd'], true);
        /* 短信验证码登录的账号没有密码，池里存了当时的令牌，直接用它换登录态 */
        if ($pwd === '' && !empty($it['key'])) {
            $_COOKIE['ekey'] = $it['key'];
            $_COOKIE['_key'] = $it['key'];
            $ui = jn_api('user/info', array('user_id' => isset($it['uid']) ? $it['uid'] : ''));
            if (isset($ui['status']) && $ui['status'] == 1) {
                $f = jn_user_fields($ui);
                jn_set_user($it['key'], (string)$f['uid'], $f['nick'] !== '' ? $f['nick'] : $account);
                return array('status' => 1, 'msg' => '', '_key' => $it['key'], 'user' => array('userID' => $f['uid'], 'nick' => $f['nick']));
            }
            unset($_COOKIE['ekey'], $_COOKIE['_key']);
            return array('status' => '-1', 'msg' => '这个账号是用短信验证码登录的，令牌已过期，请重新获取验证码登录一次');
        }
        if ($pwd === '') return array('status' => '-1', 'msg' => '本地密码解密失败');
        $r = jn_login($account, $pwd);
        if (isset($r['status']) && $r['status'] == 1) {
            $f = jn_user_fields($r);
            jn_acc_save($account, $pwd, array('uid' => $f['uid'], 'nick' => $f['nick'] !== '' ? $f['nick'] : $account, 'level' => $f['level'], 'key' => $r['_key']));
            return $r;
        }
        return $r;
    }
    return array('status' => '-1', 'msg' => '账号不存在');
}

/* 给页面自动补 顶部条 + 移动端 viewport */
/* ---------------- 顶栏横向滑动：首次引导 ---------------- */
function jn_nav_tip_html()
{
    return <<<'HTML'
<style>
#jn-tip{position:fixed;inset:0;z-index:100000;background:rgba(5,8,12,.80);display:flex;align-items:center;justify-content:center;padding:0 18px}
#jn-tip .bx{width:min(336px,88vw);background:#101822;border:1px solid #26333f;border-radius:18px;padding:16px 16px 13px;box-shadow:0 20px 44px rgba(0,0,0,.55)}
#jn-tip .hd{display:flex;align-items:center;gap:8px;font-size:16px;font-weight:700;color:#eaf1f9}
#jn-tip .tx{font-size:13px;line-height:1.65;color:#9fb0c4;margin-top:7px}
#jn-tip .tx b{color:#cfe2ff;font-weight:600}
#jn-tip .bt{margin-top:13px;width:100%;height:40px;border:0;border-radius:11px;background:linear-gradient(180deg,#3d84ea,#2b63bd);color:#fff;font-size:14px;font-weight:650;font-family:inherit}
#jn-tip .ft{font-size:11.5px;color:#75818f;margin-top:8px;text-align:center}
#jn-tip-dot{position:fixed;left:50%;top:60px;width:30px;height:30px;margin-left:-15px;border-radius:50%;background:rgba(63,140,255,.22);border:1px solid rgba(63,140,255,.85);box-shadow:0 0 18px rgba(63,140,255,.55);z-index:100002;animation:jnSwipe 2.2s ease-in-out infinite;pointer-events:none}
#jn-tip-dot:after{content:"";position:absolute;left:50%;top:50%;width:7px;height:7px;margin:-3.5px 0 0 -3.5px;border-radius:50%;background:#8fbeff}
@keyframes jnSwipe{0%{transform:translateX(-46px);opacity:.35}25%{opacity:1}50%{transform:translateX(46px);opacity:1}75%{opacity:1}100%{transform:translateX(-46px);opacity:.35}}
</style>
<div id="jn-tip">
  <div id="jn-tip-dot"></div>
  <div class="bx">
    <div class="hd"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#8fbeff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h16"/><path d="M7.5 8.5L4 12l3.5 3.5"/><path d="M16.5 8.5L20 12l-3.5 3.5"/></svg>顶栏可以左右滑</div>
    <div class="tx">面板 · 社区 · 签到 · 账号 · 消息 · 收藏 都挤在这一排里，<b>手指左右滑</b>就能看到后面的。</div>
    <div class="tx" style="margin-top:6px">滑到最右边是 <b>头像</b> 和 <b>退出</b>。</div>
    <button class="bt" onclick="jnTipClose()">知道了</button>
    <div class="ft">只提示这一次</div>
  </div>
</div>
<script>
(function(){
  var K='jn_nav_tip_v1', tip=document.getElementById('jn-tip');
  function close(){ try{ localStorage.setItem(K,'1'); }catch(e){} if(tip) tip.style.display='none'; }
  window.jnTipClose=close;
  try{ if(localStorage.getItem(K)==='1'){ if(tip) tip.style.display='none'; return; } }catch(e){}
  var bar=document.getElementById('jn-bar');
  var nav=bar?bar.children[1]:null;
  if(!nav || (nav.scrollWidth-nav.clientWidth)<12){ close(); return; }
  tip.addEventListener('click',function(e){ if(e.target===tip) close(); });
  function loop(n){
    if(!tip || tip.style.display==='none') return;
    nav.scrollTo({left:nav.scrollWidth,behavior:'smooth'});
    setTimeout(function(){
      if(!tip || tip.style.display==='none') return;
      nav.scrollTo({left:0,behavior:'smooth'});
      if(n>1) setTimeout(function(){ loop(n-1); }, 1000);
    }, 1000);
  }
  setTimeout(function(){ loop(2); }, 500);
})();
</script>
HTML;
}

function jn_autocheck_js()
{
    /* 启动就查一次更新：
       · 有新版 → 底部浮条提示（可关，本次启动不再打扰）
       · 服务端接口代次 apiIf 变高 → 不可关闭的遮罩，提示不更新可能被风控/封号
       全站通用，靠 sessionStorage 30 分钟一次，别每次翻页都打 GitHub */
    if (defined('JN_NO_AUTOCHECK')) return '';
    $apiIf = JN_API_IF;
    return <<<HTML
<script>
(function(){
  if (window.__JNAUTO) return; window.__JNAUTO = 1;
  var CUR_API_IF = {$apiIf};
  function seen(key, ms){
    try { var v = parseInt(sessionStorage.getItem(key) || '0', 10); var now = Date.now();
      if (v && now - v < ms) return true; sessionStorage.setItem(key, String(now)); return false; } catch(e) { return false; }
  }
  function el(tag, css, html){ var d = document.createElement(tag); d.style.cssText = css; if (html != null) d.innerHTML = html; return d; }
  function cover(j){
    if (document.getElementById('jn-force')) return;
    var mask = el('div', 'position:fixed;inset:0;background:rgba(4,7,10,.86);z-index:2147483000;display:flex;align-items:center;justify-content:center;padding:18px;backdrop-filter:blur(6px)');
    mask.id = 'jn-force';
    var box = el('div', 'max-width:340px;width:100%;background:#101820;border:1px solid #2b3a49;border-radius:16px;padding:18px 16px;color:#dbe7f3;font-size:13.5px;line-height:1.7');
    box.innerHTML = '<div style="font-size:17px;font-weight:700;margin-bottom:8px;color:#ffd166">需要更新才能继续用</div>'
      + '<div>新版接口已经变了（接口代次 ' + CUR_API_IF + ' → ' + (j.apiIf || '?') + '）。继续用旧接口请求，容易被葫芦侠服务端判成异常，严重的会直接封号。</div>'
      + '<div style="margin-top:10px;color:#9fb4c9;font-size:12.5px">更新内容：' + (j.name || j.tag || '') + '</div>'
      + '<a href="./update.php?check=1" style="display:block;text-align:center;margin-top:14px;padding:12px;border-radius:12px;background:linear-gradient(90deg,#3f7bff,#39c07a);color:#fff;text-decoration:none;font-weight:700">去更新（可一键热更新网页部分）</a>';
    mask.appendChild(box);
    document.body.appendChild(mask);
  }
  function banner(j){
    if (document.getElementById('jn-newbar')) return;
    var b = el('div', 'position:fixed;left:12px;right:12px;bottom:calc(14px + env(safe-area-inset-bottom));z-index:2147482900;background:rgba(16,24,32,.96);border:1px solid #2b3a49;border-radius:14px;padding:11px 12px;display:flex;align-items:center;gap:10px;color:#dbe7f3;font-size:13px;box-shadow:0 10px 28px rgba(0,0,0,.35)');
    b.id = 'jn-newbar';
    b.innerHTML = '<div style="flex:1;min-width:0"><b style="color:#5cd08a">发现新版 ' + (j.tag || '') + '</b>'
      + '<div style="font-size:11.5px;color:#8fa6bd;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">' + (j.name || '点右边看看更新了什么') + '</div></div>'
      + '<a href="./update.php?check=1" style="flex:0 0 auto;padding:8px 12px;border-radius:10px;background:#39c07a;color:#04120a;text-decoration:none;font-weight:700">去看看</a>'
      + '<span style="flex:0 0 auto;color:#6f8296;font-size:18px;padding:0 2px" id="jn-newclose">×</span>';
    document.body.appendChild(b);
    var c = document.getElementById('jn-newclose');
    if (c) c.onclick = function(){ b.remove(); };
  }
  function run(){
    if (!document.body) return;
    if (seen('jn_auto_checked', 30 * 60 * 1000)) return;
    fetch('./update.php?json=1&auto=1', { credentials: 'same-origin', cache: 'no-store' })
      .then(function(r){ return r.json(); })
      .then(function(j){
        if (!j) return;
        if (j.force) { cover(j); return; }
        if (j.has_new) banner(j);
      })
      .catch(function(){});
  }
  if (document.readyState === 'complete' || document.readyState === 'interactive') setTimeout(run, 1200);
  else document.addEventListener('DOMContentLoaded', function(){ setTimeout(run, 1200); });
})();
</script>
HTML;
}
function jn_shim()
{
    return <<<'HTML'
<script>
/* 老页面通用垫片（只针对模板里那几个已知的空引用 id）：模板里
   getElementById('switch-theme'/'example-4').addEventListener 常在元素还没插入 DOM 时执行，
   直接抛 TypeError 会打断后续脚本。这里返回占位元素并记录监听，DOM 就绪后转绑到真实元素。 */
(function(){
  if (window.__JNSHIM) return; window.__JNSHIM = 1;
  var ids = {'switch-theme':1, 'example-4':1, 'indeterminate-demo2':1}, phs = {};
  var _g = document.getElementById.bind(document);
  function ph(){
    var d = document.createElement('div'); d.__ev = [];
    d.addEventListener = function(t, cb, o){ d.__ev.push([t, cb, o]); };
    return d;
  }
  document.getElementById = function(id){
    var el = _g(id);
    if (el) return el;
    if (!ids[id]) return null;
    return (phs[id] = phs[id] || ph());
  };
  function flush(){
    Object.keys(phs).forEach(function(id){
      var real = _g(id), box = phs[id];
      if (!real || !box.__ev || !box.__ev.length) return;
      box.__ev.forEach(function(a){ try { real.addEventListener(a[0], a[1], a[2]); } catch(e){} });
      box.__ev.length = 0;
    });
  }
  document.addEventListener('DOMContentLoaded', flush);
  window.addEventListener('load', flush);
})();
</script>
HTML;
}

function jn_img_fallback()
{
    return <<<'HTML'
<style>.jn-imgfail{opacity:0!important;pointer-events:none}</style>
<script>
(function(){
 function mark(t){if(t&&t.tagName==='IMG'&&t.complete&&t.naturalWidth===0){t.classList.add('jn-imgfail');t.setAttribute('data-jnbad','1');}}
 document.addEventListener('error',function(e){if(e.target&&e.target.tagName==='IMG'){e.target.classList.add('jn-imgfail');e.target.setAttribute('data-jnbad','1');}},true);
 document.addEventListener('DOMContentLoaded',function(){document.querySelectorAll('img').forEach(mark);});
 window.addEventListener('load',function(){document.querySelectorAll('img').forEach(mark);});
})();
</script>
HTML;
}

function jn_bg_css()
{
    /* 全站统一背景（含老页面）：给它一层暗色玻璃底图，避免纯色单调；
       老 mdui 浅色页面由 JS 打上 jn-lt 类，换成白色蒙版，保证文字仍清晰 */
    return <<<'HTML'
<style id="jn-bg">
html{background:#06090d}
body{
  background-image:
    radial-gradient(760px 380px at 8% -10%,rgba(63,140,255,.20),transparent 68%),
    radial-gradient(620px 320px at 96% 2%,rgba(32,199,168,.15),transparent 66%),
    linear-gradient(180deg,rgba(6,9,13,.72),rgba(6,9,13,.88) 44%,rgba(5,8,11,.94)),
    url(./img/bg-main.jpg);
  background-size:auto,auto,auto,cover;
  background-position:center top,center top,center top,center top;
  background-repeat:no-repeat;
  background-color:#06090d;
}
html:not(.jn-lt) body::before{content:"";position:fixed;inset:0;z-index:0;pointer-events:none;opacity:.45;
  background-image:radial-gradient(rgba(140,180,230,.10) 1px,transparent 1px);background-size:22px 22px}
html.jn-lt body{
  background-image:
    linear-gradient(180deg,rgba(236,244,255,.80),rgba(244,248,255,.93) 45%,rgba(250,252,255,.96)),
    url(./img/bg-main.jpg);
  background-size:auto,cover;
  background-position:center top,center top;
}
html.jn-lt .mdui-card,html.jn-lt .mdui-shadow-2,html.jn-lt .mdui-shadow-3{
  border-radius:14px!important;border:1px solid rgba(140,175,225,.22);
  box-shadow:0 6px 18px rgba(24,48,84,.08)!important;
}
/* 老页面自带 appbar 会被顶栏盖住，透出来会形成灰字幽灵，这里给顶栏换成实底 */
html.jn-lt #jn-bar{background:#0d131b!important;backdrop-filter:none!important;-webkit-backdrop-filter:none!important;
  border-bottom:1px solid rgba(120,165,225,.22)!important;box-shadow:0 4px 16px rgba(0,0,0,.22)!important}
html.jn-lt .mdui-appbar,html.jn-lt .mdui-appbar-fixed{
  background:rgba(255,255,255,.82)!important;backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);
  border-bottom:1px solid rgba(140,175,225,.24);
}
</style>
<script>
(function(){
  function lt(){
    var b=document.body; if(!b||document.documentElement.classList.contains('jn-lt'))return;
    var isMdui=/mdui/i.test(b.className||'')||!!document.querySelector('link[href*="mdui"],script[src*="mdui"]');
    if(isMdui) document.documentElement.classList.add('jn-lt');
  }
  if(document.readyState!=='loading') lt(); else document.addEventListener('DOMContentLoaded',lt);
})();
</script>
HTML;
}

/* 自绘确认框：Android WebView 没有 WebChromeClient 时原生 confirm() 恒返回 false，
   随便一个「退出」「删除」点下去都像没反应。这里把所有 confirm 换成自己的弹窗，
   并把 alert 也接过来，避免老页面点不动。 */
function jn_confirm_js()
{
    return <<<'HTML'
<script id="jn-confirm">/* __JNCONFIRM */
(function(){
 if (window.__jnConfirm) return; window.__jnConfirm = 1;
 var lastEl = null, box = null;
 document.addEventListener('click', function(e){ if (box && box.contains && box.contains(e.target)) return; lastEl = e.target; }, true);
 function close(){ if (box && box.parentNode) box.parentNode.removeChild(box); box = null; }
 function build(msg, onOk, okText){
   close();
   var mask = document.createElement('div');
   mask.style.cssText = 'position:fixed;left:0;top:0;right:0;bottom:0;z-index:99998;background:rgba(4,7,11,.62);display:flex;align-items:center;justify-content:center;padding:24px';
   var card = document.createElement('div');
   card.style.cssText = 'width:100%;max-width:330px;border-radius:18px;padding:20px 18px 14px;background:linear-gradient(160deg,rgba(30,41,56,.99),rgba(15,21,29,.99));border:1px solid #2b3a4d;box-shadow:0 18px 50px rgba(0,0,0,.55);color:#e8eef7';
   var p = document.createElement('div');
   p.style.cssText = 'font-size:14px;line-height:1.6;margin-bottom:16px;word-break:break-word';
   p.textContent = String(msg || '');
   var row = document.createElement('div');
   row.style.cssText = 'display:flex;gap:9px';
   var no = document.createElement('button');
   no.type = 'button'; no.textContent = onOk ? '取消' : '知道了';
   no.style.cssText = 'flex:1;padding:11px 0;border-radius:12px;border:1px solid #2b3a4d;background:transparent;color:#9fb3c8;font-size:14px';
   no.onclick = function(){ close(); };
   row.appendChild(no);
   if (onOk) {
     var yes = document.createElement('button');
     yes.type = 'button'; yes.textContent = okText || '确定';
     yes.style.cssText = 'flex:1;padding:11px 0;border-radius:12px;border:0;background:linear-gradient(150deg,#3f8cff,#2b6bdd);color:#fff;font-size:14px;font-weight:600';
     yes.onclick = function(){ close(); try { onOk(); } catch (e) {} };
     row.appendChild(yes);
   }
   card.appendChild(p); card.appendChild(row);
   mask.appendChild(card);
   mask.addEventListener('click', function(e){ if (e.target === mask) close(); });
   document.body.appendChild(mask); box = mask;
 }
 function go(el){
   if (!el) return;
   var a = el.closest ? el.closest('a[href]') : null;
   if (a) {
     var h = a.getAttribute('href');
     if (h && h.indexOf('javascript:') !== 0 && h !== '#') { location.href = h; return; }
   }
 }
 window.jnConfirm = function(ev, el, msg){
   if (ev && ev.preventDefault) ev.preventDefault();
   build(msg, function(){ go(el || lastEl); });
   return false;
 };
 window.jnConfirmSubmit = function(ev, el, msg){
   if (ev && ev.preventDefault) ev.preventDefault();
   build(msg, function(){ if (el && el.form) el.form.submit(); });
   return false;
 };
 window.confirm = function(msg){ build(msg, function(){ go(lastEl); }); return false; };
 /* 对“点了以后要干活”的地方用这个：确认后才执行回调，别依赖 confirm() 的返回值（手机壳里它恒为 false） */
 window.jnAsk = function(msg, onOk, okText){ build(msg, function(){ if (onOk) onOk(); }, okText); return false; };
 window.alert = function(msg){ build(msg, null); };
})();
</script>
HTML;
}

function jn_inject_ui($html)
{
    /* JSON / 下载类响应不注入任何前端垫片，避免污染接口返回 */
    $hs = function_exists('headers_list') ? implode(',', headers_list()) : '';
    if ($hs !== '' && (stripos($hs, 'application/json') !== false || stripos($hs, 'attachment') !== false)) return $html;
    /* 只有 HTML 页面才注入：验证码的 SVG、图片、下载等非 HTML 响应一律原样返回，
       否则 <img src="verifycode.php"> 拿到的会是一段 <script>，验证码显示不出来 */
    if ($hs !== '' && stripos($hs, 'content-type') !== false && stripos($hs, 'text/html') === false) return $html;
    if (stripos($html, 'id="jn-bg"') === false && stripos($html, '<html') !== false) {
        if (preg_match('/<head[^>]*>/i', $html)) $html = preg_replace('/<head[^>]*>/i', '$0' . jn_bg_css(), $html, 1);
        else $html = jn_bg_css() . $html;
    }
    if (stripos($html, '__JNCONFIRM') === false && stripos($html, '<html') !== false) {
        if (stripos($html, '</body>') !== false) $html = preg_replace('/<\/body>/i', jn_confirm_js() . '</body>', $html, 1);
        else $html .= jn_confirm_js();
    }
    if (strpos($html, '__JNAUTO') === false) {
        $auto = jn_autocheck_js();
        if ($auto !== '') {
            if (preg_match('/<head[^>]*>/i', $html)) $html = preg_replace('/<head[^>]*>/i', '$0' . $auto, $html, 1);
            else $html = $auto . $html;
        }
    }
    if (stripos($html, '__JNSHIM') === false) {
        if (preg_match('/<head[^>]*>/i', $html)) $html = preg_replace('/<head[^>]*>/i', '$0' . jn_shim(), $html, 1);
        else $html = jn_shim() . $html;
    }
    if (stripos($html, 'id="jn-bar"') !== false) {
        if (stripos($html, 'jn-imgfail') === false) {
            if (preg_match('/<head[^>]*>/i', $html)) return preg_replace('/<head[^>]*>/i', '$0' . jn_img_fallback(), $html, 1);
            if (stripos($html, '</body>') !== false) return preg_replace('/<\/body>/i', jn_img_fallback() . '</body>', $html, 1);
        }
        return $html;
    }
    if (stripos($html, '<html') === false) return $html; /* 纯片段不处理 */
    if (stripos($html, 'name="viewport"') === false && stripos($html, '<head') !== false) {
        $html = preg_replace('/<head([^>]*)>/i', '<head$1><meta name="viewport" content="width=device-width,initial-scale=1">', $html, 1);
    }
    if (stripos($html, '</body>') !== false) {
        if (preg_match('/<head[^>]*>/i', $html)) return preg_replace('/<head[^>]*>/i', '$0' . jn_img_fallback(), preg_replace('/<\/body>/i', jn_bar_html() . '</body>', $html, 1), 1);
        return preg_replace('/<\/body>/i', jn_img_fallback() . jn_bar_html() . '</body>', $html, 1);
    }
    return $html . jn_bar_html();
}


/* ================= 文案生成：本地语料 / 公共接口 / 自定义 AI ================= */

function jn_content_dir()
{
    $d = jn_data_dir();
    if (!is_dir($d)) @mkdir($d, 0755, true);
    return $d;
}

function jn_ai_conf()
{
    $def = array('base' => '', 'key' => '', 'model' => '', 'style' => '日常', 'provider' => 'auto', 'pkey' => '');
    $f = jn_content_dir() . '/ai.json';
    if (!is_file($f)) return $def;
    $j = json_decode((string)@file_get_contents($f), true);
    return is_array($j) ? array_merge($def, $j) : $def;
}

function jn_ai_save($base, $key, $model, $style, $provider = '', $pkey = null)
{
    $f = jn_content_dir() . '/ai.json';
    $old = jn_ai_conf();
    $prov = trim((string)$provider);
    if (!in_array($prov, array('auto', 'free', 'custom'), true)) $prov = isset($old['provider']) ? (string)$old['provider'] : 'auto';
    $data = array(
        'base'     => trim((string)$base),
        'key'      => trim((string)$key),
        'model'    => trim((string)$model),
        'style'    => trim((string)$style),
        'provider' => $prov,
        'pkey'     => ($pkey === null ? (isset($old['pkey']) ? (string)$old['pkey'] : '') : trim((string)$pkey)),
    );
    if ($data['style'] === '') $data['style'] = '日常';
    $ok = @file_put_contents($f, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    if ($ok !== false) @chmod($f, 0600);
    return $ok !== false;
}

/* 现在能用了：免费线路（不用 Key）也算「可用」，只有选了自定义却还没填 Key 才算没配 */
function jn_ai_ready()
{
    $c = jn_ai_conf();
    $prov = isset($c['provider']) ? (string)$c['provider'] : 'auto';
    if ($prov === 'custom') return ($c['base'] !== '' && $c['key'] !== '');
    return true;
}

/* 一个小 HTTP 帮手：返回 code / body / 响应头，免费线路要用 */
function jn_ai_http($url, $post = null, array $headers = array(), $timeout = 30)
{
    $hdr = array();
    $ch = curl_init();
    $opt = array(
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => 1,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT        => (int)$timeout,
        CURLOPT_FOLLOWLOCATION => 1,
        CURLOPT_MAXREDIRS      => 3,
        CURLOPT_SSL_VERIFYPEER => 0,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (Linux; Android 12) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120 Mobile Safari/537.36',
        CURLOPT_ENCODING       => '',
        CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$hdr) {
            $p = strpos($line, ':');
            if ($p !== false) $hdr[strtolower(trim(substr($line, 0, $p)))] = trim(substr($line, $p + 1));
            return strlen($line);
        },
    );
    if ($post !== null) {
        $opt[CURLOPT_POST] = 1;
        $opt[CURLOPT_POSTFIELDS] = $post;
    }
    if ($headers) $opt[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $opt);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    return array('code' => $code, 'body' => ($body === false ? '' : (string)$body), 'err' => $err, 'hdr' => $hdr);
}

/* 免费线路：不需要 Key，网页版 / APK 里都能直接用 */
function jn_ai_free_chat($sys, $user, $maxTokens = 500, $temp = 0.9)
{
    $prompt = $sys . "\n\n" . $user;
    $errs = array();

    /* 线路 1：Pollinations 的 OpenAI 兼容口，免 Key、返回标准 JSON，最省事 */
    $c0 = jn_ai_conf();
    $pkey = isset($c0['pkey']) ? trim((string)$c0['pkey']) : '';
    $h0 = array('Content-Type: application/json');
    $h1 = array('Accept: text/plain');
    if ($pkey !== '') { $h0[] = 'Authorization: Bearer ' . $pkey; $h1[] = 'Authorization: Bearer ' . $pkey; }
    $payload0 = json_encode(array(
        'model'    => 'openai',
        'messages' => array(array('role' => 'user', 'content' => $prompt)),
        'referrer' => 'xiaojn',
    ), JSON_UNESCAPED_UNICODE);
    $r0 = jn_ai_http('https://text.pollinations.ai/openai', $payload0, $h0, 26);
    if ($r0['code'] === 200) {
        $j0 = json_decode($r0['body'], true);
        if (isset($j0['choices'][0]['message']['content']) && trim((string)$j0['choices'][0]['message']['content']) !== '') {
            return array('ok' => true, 'text' => trim((string)$j0['choices'][0]['message']['content']), 'err' => '', 'via' => 'pollinations');
        }
    }
    $errs[] = 'pollinations/openai HTTP ' . $r0['code'];

    /* 线路 2：Pollinations 纯文本口（GET），同一个出口 IP 请求太密会被限 */
    $u = 'https://text.pollinations.ai/' . rawurlencode($prompt) . '?model=openai&referrer=xiaojn';
    $r = jn_ai_http($u, null, $h1, 20);
    $body = trim($r['body']);
    if ($r['code'] === 200 && $body !== '' && substr($body, 0, 1) !== '{') {
        return array('ok' => true, 'text' => $body, 'err' => '', 'via' => 'pollinations-text');
    }
    if ($r['code'] === 402 || $r['code'] === 429) {
        $errs[] = '免费线路被限流了（Pollinations 免费额度约每 45 秒一条），隔一会儿再试，或在下面填自己的 Key';
    } else {
        $errs[] = 'pollinations/text HTTP ' . $r['code'];
    }

    /* 线路 3：DuckDuckGo AI Chat，先取 x-vqd-4 再 POST，返回是 SSE */
    $st = jn_ai_http('https://duckduckgo.com/duckchat/v1/status', null, array('x-vqd-accept: 1'), 12);
    $vqd = isset($st['hdr']['x-vqd-4']) ? trim((string)$st['hdr']['x-vqd-4']) : '';
    if ($vqd !== '') {
        $payload = json_encode(array(
            'model'    => 'gpt-4o-mini',
            'messages' => array(array('role' => 'user', 'content' => $prompt)),
        ), JSON_UNESCAPED_UNICODE);
        $r2 = jn_ai_http('https://duckduckgo.com/duckchat/v1/chat', $payload, array(
            'Content-Type: application/json',
            'x-vqd-4: ' . $vqd,
        ), 26);
        $txt = '';
        foreach (preg_split('/\r?\n/', $r2['body']) as $line) {
            $line = trim($line);
            if (strpos($line, 'data:') !== 0) continue;
            $js = trim(substr($line, 5));
            if ($js === '' || $js === '[DONE]') continue;
            $o = json_decode($js, true);
            if (isset($o['message'])) $txt .= (string)$o['message'];
        }
        if (trim($txt) !== '') return array('ok' => true, 'text' => trim($txt), 'err' => '', 'via' => 'duckduckgo');
        $errs[] = 'duckduckgo HTTP ' . $r2['code'];
    } else {
        $errs[] = 'duckduckgo 没拿到 vqd';
    }

    return array('ok' => false, 'text' => '', 'err' => '免费线路都不通：' . implode(' / ', $errs), 'via' => 'free');
}

/* 路由：auto = 有自定义就先用自己的，失败再走免费；free / custom 单选 */
function jn_ai_chat($sys, $user, $maxTokens = 800, $temp = 0.95)
{
    $c = jn_ai_conf();
    $prov = isset($c['provider']) ? (string)$c['provider'] : 'auto';
    $hasCustom = ($c['base'] !== '' && $c['key'] !== '');
    if ($prov === 'custom') {
        if (!$hasCustom) return array('ok' => false, 'err' => '选了自定义线路，但还没填接口地址或 Key');
        return jn_ai_chat_custom($sys, $user, $maxTokens, $temp);
    }
    if ($prov === 'free') return jn_ai_free_chat($sys, $user, $maxTokens, $temp);
    if ($hasCustom) {
        $r = jn_ai_chat_custom($sys, $user, $maxTokens, $temp);
        if (!empty($r['ok'])) return $r;
        $f = jn_ai_free_chat($sys, $user, $maxTokens, $temp);
        if (!empty($f['ok'])) return $f;
        return array('ok' => false, 'err' => (isset($r['err']) ? $r['err'] : '') . '；' . $f['err']);
    }
    return jn_ai_free_chat($sys, $user, $maxTokens, $temp);
}

/* 走 OpenAI 兼容接口（/v1/chat/completions），DeepSeek、通义、Kimi、硅基流动、one-api 都行 */
function jn_ai_chat_custom($sys, $user, $maxTokens = 800, $temp = 0.95)
{
    $c = jn_ai_conf();
    if ($c['base'] === '' || $c['key'] === '') return array('ok' => false, 'err' => '还没填接口地址或 Key');
    $base = rtrim($c['base'], '/');
    if (!preg_match('#/chat/completions$#', $base)) $base .= '/chat/completions';
    $model = $c['model'] !== '' ? $c['model'] : 'gpt-4o-mini';
    $body = json_encode(array(
        'model'       => $model,
        'messages'    => array(
            array('role' => 'system', 'content' => (string)$sys),
            array('role' => 'user', 'content' => (string)$user),
        ),
        'temperature' => (float)$temp,
        'max_tokens'  => (int)$maxTokens,
    ), JSON_UNESCAPED_UNICODE);
    $ch = curl_init($base);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => 1,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 50,
        CURLOPT_POST           => 1,
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_HTTPHEADER     => array('Content-Type: application/json', 'Authorization: Bearer ' . $c['key']),
        CURLOPT_SSL_VERIFYPEER => 0,
        CURLOPT_SSL_VERIFYHOST => 0,
    ));
    $res = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($res === false || $res === '') {
        return array('ok' => false, 'err' => '请求失败：' . ($err !== '' ? $err : ('HTTP ' . $code)));
    }
    $j = json_decode($res, true);
    if (isset($j['choices'][0]['message']['content']) && trim((string)$j['choices'][0]['message']['content']) !== '') {
        return array('ok' => true, 'text' => trim((string)$j['choices'][0]['message']['content']));
    }
    $msg = '';
    if (isset($j['error']['message'])) $msg = (string)$j['error']['message'];
    elseif (isset($j['message']) && is_string($j['message'])) $msg = $j['message'];
    return array('ok' => false, 'err' => 'HTTP ' . $code . ($msg !== '' ? ' · ' . mb_substr($msg, 0, 130, 'UTF-8') : ' · 返回里没有 content'));
}

/* 本地语料：口语、短句、有具体生活细节，离线也能用 */
function jn_lines_local()
{
    return array(
        '今天下班路上看见一只橘猫趴在电动车上睡觉，我站那儿看了两分钟，有点羡慕它',
        '楼下那家面馆悄悄涨了两块，老板说是房租涨了，我默默把加蛋取消了',
        '凌晨两点还在刷手机，明早八点有课，我真是个天才',
        '打了一晚上排位，掉了三颗星，现在很想把游戏删了，但我估计明天还会下回来',
        '整理相册翻到三年前的照片，那时候还瘦十斤，现在是回不去了',
        '早上闹钟响了五次，最后一次我关掉它的时候已经八点四十了',
        '地铁上有人在背书，声音很小但很认真，我突然觉得自己也该努力一下',
        '新买的水杯第一次摔，杯盖裂了一条缝，用胶带缠上还能用',
        '室友半夜煮泡面，香味飘过来，我忍着没下床，最后还是爬起来了',
        '今天下雨没带伞，走到楼下便利店买伞，发现伞比午饭还贵',
        '把手机掉进沙发缝里摸了半天，最后发现它在枕头下面',
        '这个月流量又超了，运营商发了三条提醒，我都当没看见',
        '好久没运动了，做了十个俯卧撑，第二天胳膊酸得抬不起来',
        '食堂的糖醋里脊看着像红烧的，吃着像甜的，我不好评价',
        '昨天买的水果今天就不新鲜了，扔的时候心疼了三秒',
        '我妈打电话问我吃饭没有，我说吃了，其实刚啃了两口面包',
        '公交车等了二十分钟，刚上车就来了一辆空车追在后面',
        '电脑风扇声音越来越大，清灰之后安静了，人也精神了',
        '在宿舍楼下看到一只小狗在追自己的尾巴，看了半分钟才想起要迟到',
        '今天穿了新鞋，走了八千步，脚后跟磨破了',
        '把用旧的笔记本翻出来想再战两年，开机花了五分钟，我放弃了',
        '晚上散步看到广场上一群人在跳操，我站后面跟了两下就撤了',
        '外卖点了个麻辣烫，结果送来的时候汤洒了半盒，我凑合吃了',
        '周末睡到十一点，醒来第一件事是算还剩多久要上班',
        '朋友说要去健身房，我陪他在门口拍了张照就回来了',
        '今天喝水喝少了，下午头疼，才发现自己一天只喝了一杯',
        '楼下广场突然放起了老歌，站在窗边听完一整首才回去',
        '充了一晚上电的手机，出门十分钟就剩八十，电池不太行了',
        '电脑桌太乱，收拾了半小时，最后只是把东西堆到了另一边',
        '看到别人晒的旅行照片，我打开地图算了算下个月的假期',
        '早上出门忘了带钥匙，蹲在门口等室友回来，顺便背了会儿单词',
        '今天状态一般，什么事都做了但什么都没做好，就这样吧',
        '超市的打折鸡蛋被抢光了，我买了盒原价的，心里有点不服',
        '楼道灯坏了三天，晚上回家摸黑上楼，差点踩空',
        '给耳机换了新耳塞，音质好像变好了，也可能是我心理作用',
        '下雨天洗的衣服三天没干，最后拿吹风机吹了二十分钟',
        '注册了个新账号，昵称想了十分钟，最后还是用了老名字',
        '今早在电梯里跟邻居点了下头，我俩都没说话，但感觉挺礼貌',
        '看剧看到一半睡着了，醒来发现已经播到了下一集',
        '冰箱里剩了半盒牛奶，看日期还有两天，今晚得喝完',
        '把电脑桌面换成了新壁纸，心情好了大概半小时',
        '昨天忘了给绿萝浇水，今天叶子有点蔫，赶紧补上了',
        '到公司发现工位被占了，原来是我走错了楼层',
        '午休趴在桌上睡了二十分钟，醒来手麻了，但精神好了点',
        '在便利店纠结了三分钟买哪个面包，最后两个都拿了',
        '今天天气不错，风有点凉，正好适合把被子晒一晒',
        '刷到一条旧新闻，评论区比新闻本身好看',
        '把存了很久的文件夹整理了一遍，删掉了三个 G 的重复照片',
        '晚上想吃点热的，煮了碗挂面，加了两个蛋，很满足',
        '手机屏幕摔出一道细纹，不影响用，但每次看到都别扭',
        '楼下修路的机器从早响到晚，我已经习惯在噪音里工作了',
        '想换个发型，坐在理发店门口犹豫了五分钟，最后走回家了',
        '妈发来一张家里的照片，阳台上的花开了一整排',
        '今天试着早睡，躺下刷了四十分钟手机才睡着',
        '把旧耳机线缠成一团，解开花了十分钟，很有成就感',
        '骑车路过学校门口，看到穿校服的学生，想起自己那会儿也这样',
        '买的书到了，塑封还没拆，先放在桌上当装饰',
        '同事请喝奶茶，我选了少糖，喝起来有点淡，但还是喝完了',
        '窗外有人在练琴，弹错了好几次同一段，我居然听完了',
        '今天想认真吃顿早饭，煎了个蛋，糊了一半',
    );
}

/* 公共免费接口兜底（一言 / 日常一句） */
function jn_remote_line()
{
    $urls = array(
        'https://v1.hitokoto.cn/?c=k&encode=json',
        'https://v1.hitokoto.cn/?c=d&encode=json',
        'https://uapis.cn/api/v1/saying',
    );
    foreach ($urls as $u) {
        $r = jn_fetch($u, null, true);
        if (!is_string($r) || $r === '') continue;
        $j = json_decode($r, true);
        if (isset($j['hitokoto']) && trim((string)$j['hitokoto']) !== '') return trim((string)$j['hitokoto']);
        if (isset($j['text']) && trim((string)$j['text']) !== '') return trim((string)$j['text']);
    }
    return '';
}

/* 生成 $n 条：先自定义 AI，再本地语料，最后公共接口 */
function jn_gen_lines($n, $style)
{
    $n = max(1, min(20, (int)$n));
    $style = trim((string)$style);
    if ($style === '') $style = '日常';
    $out = array();
    $ai_err = '';
    if (jn_ai_ready()) {
        $sys = '你在帮一个游戏社区（葫芦侠）的用户写水帖内容。要求：像普通年轻人随手发的帖子，口语、短句、有具体生活细节；不用“家人们”“宝子”这类营销腔，不堆 emoji，不写标题党；每条 30-80 字；只输出正文，每条一行，不要编号、不要引号。';
        $user = '风格：' . $style . '。写 ' . $n . ' 条，主题偏日常、游戏、校园、吃饭、通勤、熬夜、宿舍。';
        $r = jn_ai_chat($sys, $user, 200 + $n * 70);
        if ($r['ok']) {
            foreach (preg_split('/\r?\n/', $r['text']) as $line) {
                $line = trim($line);
                $line = preg_replace('/^[\s\d\.、\-\*）\)【\[]+/u', '', $line);
                $line = trim(str_replace(array('"', '“', '”'), '', $line));
                if ($line !== '' && mb_strlen($line, 'UTF-8') >= 8 && mb_strlen($line, 'UTF-8') <= 140) $out[] = $line;
            }
            $out = array_values(array_slice(array_unique($out), 0, $n));
        } else {
            $ai_err = $r['err'];
        }
    }
    $pool = jn_lines_local();
    shuffle($pool);
    foreach ($pool as $line) {
        if (count($out) >= $n) break;
        if (!in_array($line, $out, true)) $out[] = $line;
    }
    $guard = 0;
    while (count($out) < $n && $guard < 3) {
        $guard++;
        $r = jn_remote_line();
        if ($r === '') break;
        if (!in_array($r, $out, true)) $out[] = $r;
    }
    return array('lines' => $out, 'ai_err' => $ai_err);
}

/* 只要标题：AI 不接时用正文里的关键词拼一个像人起的标题 */
function jn_title_from($body)
{
    $raw = trim(str_replace(array('“', '”', '"', "'", '‘', '’'), '', (string)$body));
    /* 取正文第一句当标题：比硬截 18 个字像人起的多 */
    $parts = preg_split('/[，。！？；：\n]/u', $raw);
    $first = isset($parts[0]) ? trim($parts[0]) : '';
    if (mb_strlen($first, 'UTF-8') > 20) $first = mb_substr($first, 0, 18, 'UTF-8') . '…';
    if ($first === '' || mb_strlen($first, 'UTF-8') < 4) {
        $tail = array('今天随手记一下', '有点想聊两句', '记录一下今天', '就这样吧');
        return $tail[array_rand($tail)];
    }
    return $first;
}

/* 一次生成「标题 + 正文」成对内容（水帖页的一键生成用） */
function jn_gen_posts($n, $style)
{
    $n = max(1, min(20, (int)$n));
    $style = trim((string)$style);
    if ($style === '') $style = '日常';
    $posts = array();
    $ai_err = '';
    if (jn_ai_ready()) {
        $sys = '你在帮一个游戏社区（葫芦侠）的用户写水帖。要求：像普通年轻人随手发的，口语、短句、有具体生活细节；'
            . '不用“家人们”“宝子”这类营销腔，不堆 emoji，不写标题党。每条给出一个标题和一段正文：'
            . '标题 6~18 字、像真实用户随手起的；正文 30~80 字。'
            . '严格按这个格式输出，每条三行：第一行标题，第二行正文，第三行空行。不要编号、不要引号、不要解释。';
        $user = '风格：' . $style . '。写 ' . $n . ' 条，主题偏日常、游戏、校园、吃饭、通勤、熬夜、宿舍。';
        $r = jn_ai_chat($sys, $user, 240 + $n * 110);
        if ($r['ok']) {
            $buf = array();
            foreach (preg_split('/\r?\n/', $r['text']) as $line) {
                $line = trim(preg_replace('/^[\s\d\.、\-\*）\)【\[#]+/u', '', $line));
                $line = trim(str_replace(array('"', '“', '”', '**'), '', $line));
                if ($line === '') {
                    if (count($buf) >= 2) { $posts[] = array('title' => $buf[0], 'body' => $buf[1]); }
                    $buf = array();
                    continue;
                }
                $buf[] = $line;
            }
            if (count($buf) >= 2 && count($posts) < $n) $posts[] = array('title' => $buf[0], 'body' => $buf[1]);
        } else {
            $ai_err = $r['err'];
        }
    }
    $clean = array();
    foreach ($posts as $p) {
        $t = trim($p['title']);
        $b = trim($p['body']);
        if ($b === '' || mb_strlen($b, 'UTF-8') < 8) continue;
        if (mb_strlen($t, 'UTF-8') < 4 || mb_strlen($t, 'UTF-8') > 24) $t = jn_title_from($b);
        if (mb_strlen($b, 'UTF-8') > 300) $b = mb_substr($b, 0, 300, 'UTF-8');
        $clean[] = array('title' => $t, 'body' => $b);
        if (count($clean) >= $n) break;
    }
    if (count($clean) < $n) {
        $need = $n - count($clean);
        $lines = jn_gen_lines($need, $style);
        if ($ai_err === '' && isset($lines['ai_err'])) $ai_err = $lines['ai_err'];
        foreach ($lines['lines'] as $body) {
            $clean[] = array('title' => jn_title_from($body), 'body' => $body);
            if (count($clean) >= $n) break;
        }
    }
    return array('posts' => array_slice($clean, 0, $n), 'ai_err' => $ai_err);
}

/* 洗一条短评论：取第一行、去引号、最长 30 字 */
function jn_clean_comment($s)
{
    $s = str_replace("\r", '', (string)$s);
    $parts = preg_split('/\n/u', $s);
    $s = isset($parts[0]) ? trim($parts[0]) : '';
    $s = str_replace(array('"', '“', '”', '‘', '’', '`', '*', '#'), '', $s);
    $s = preg_replace('/^(评论|回复|回答|输出|内容)[:：]\s*/u', '', $s);
    $s = preg_replace('/\s+/u', ' ', $s);
    $s = trim($s);
    if (mb_strlen($s, 'UTF-8') > 30) $s = mb_substr($s, 0, 30, 'UTF-8');
    if (mb_strlen($s, 'UTF-8') < 2) return '';
    return $s;
}

/* 让 AI 现写一条短评论：顶帖 / 自动回复都用它，失败就回空让调用方用本地话术 */
function jn_gen_comment($ctx, $style = '', $mode = 'bump')
{
    $style = trim((string)$style);
    if ($style === '') $style = ($mode === 'reply') ? '自然接话' : '短句顶帖';
    $ctx = trim((string)$ctx);
    $sys = '你在一个中文游戏社区里当普通用户，随手写一条短评论。要求：口语、自然、像真人打的字；'
        . '不要营销腔、不要“家人们”“宝子”、不堆表情、不提 AI、不带引号；不超过 24 个字；只输出这一句。';
    $user = '风格：' . $style . '。';
    if ($ctx !== '') $user .= '帖子或对方的内容：' . mb_substr($ctx, 0, 140, 'UTF-8') . '。';
    $user .= '写一句跟内容对得上、符合风格的评论。';
    $r = jn_ai_chat($sys, $user, 90, 0.9);
    if (empty($r['ok'])) return array('ok' => false, 'text' => '', 'err' => isset($r['err']) ? $r['err'] : '调用失败');
    $t = jn_clean_comment($r['text']);
    if ($t === '') return array('ok' => false, 'text' => '', 'err' => 'AI 没给出能用的句子');
    return array('ok' => true, 'text' => $t, 'err' => '', 'via' => isset($r['via']) ? $r['via'] : '');
}

/* 页面只要 require 本文件，就会自动获得统一 UI */
if (!defined('JN_NO_UI') && PHP_SAPI !== 'cli') {
    ob_start('jn_inject_ui');
}

/* ---------------- 多账号签到 / 更新检查 / 热更新 ---------------- */

/* 原始拉取（不解 JSON，用于下载 APK、zip） */
function jn_http_raw($url, $noVerify = false)
{
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, 120);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($ch, CURLOPT_USERAGENT, 'jn-toolbox/' . JN_APP_VER);
    $ca = dirname(__FILE__) . '/cert.pem';
    if (!$noVerify && is_readable($ca)) curl_setopt($ch, CURLOPT_CAINFO, $ca);
    if ($noVerify) {
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    }
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if (($raw === false || $raw === '') && !$noVerify) return jn_http_raw($url, true);
    if ($raw === false || $raw === '') return array('err' => $err !== '' ? $err : 'HTTP ' . $code);
    return $raw;
}

/* 直接落盘的下载（包大，别整个读进内存） */
function jn_http_download($url, $file, $noVerify = false, $cb = null)
{
    $fp = @fopen($file, 'wb');
    if (!$fp) return array('err' => '写不了文件');
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_FILE, $fp);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($ch, CURLOPT_MAXREDIRS, 8);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
    curl_setopt($ch, CURLOPT_TIMEOUT, 600);
    curl_setopt($ch, CURLOPT_USERAGENT, 'jn-toolbox/' . JN_APP_VER);
    $ca = dirname(__FILE__) . '/cert.pem';
    if (!$noVerify && is_readable($ca)) curl_setopt($ch, CURLOPT_CAINFO, $ca);
    if ($noVerify) {
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    }
    if (is_callable($cb)) {
        curl_setopt($ch, CURLOPT_NOPROGRESS, 0);
        curl_setopt($ch, CURLOPT_PROGRESSFUNCTION, function ($ch, $total, $now, $tx, $tn) use ($cb) {
            call_user_func($cb, (float)$total, (float)$now);
            return 0;
        });
    }
    curl_exec($ch);
    $err = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $down = (float)curl_getinfo($ch, CURLINFO_SIZE_DOWNLOAD);
    curl_close($ch);
    fclose($fp);
    clearstatcache(true, $file);   /* 不 clear 的话 filesize 拿到的是刚 fopen 那会儿的 0，白白当成下载失败 */
    $size = @filesize($file);
    if ($size === false || $size < $down) $size = (int)$down;
    if ($size < 1024 || $code >= 400) {
        if (!$noVerify) return jn_http_download($url, $file, true, $cb);
        @unlink($file);
        return array('err' => $err !== '' ? $err : 'HTTP ' . $code);
    }
    return array('ok' => 1, 'size' => $size);
}

/* 单个账号：登录拿新令牌 → 全板块签一遍 */
/* $gapMs 固定间隔（毫秒），$randMs 额外随机 0~N 毫秒 */
function jn_multi_sign_acc(array $acc, $cats = null, $gapMs = 150, $randMs = 0)
{
    $cats = $cats === null ? jn_cats_all() : $cats;
    $pwd = jn_acc_crypt(isset($acc['pwd']) ? $acc['pwd'] : '', true);
    $key = '';
    $nick = isset($acc['nick']) && $acc['nick'] !== '' ? $acc['nick'] : $acc['account'];
    $r = null;
    if ($pwd !== '') {
        $r = jn_login($acc['account'], $pwd);
        if (isset($r['status']) && $r['status'] == 1) {
            $key = (string)$r['_key'];
            $f = jn_user_fields($r);
            if ($f['nick'] !== '') $nick = $f['nick'];
            jn_acc_save($acc['account'], $pwd, array(
                'uid' => $f['uid'], 'nick' => $f['nick'] !== '' ? $f['nick'] : $acc['account'],
                'level' => $f['level'], 'key' => $key,
            ));
        }
    }
    if ($key === '' && !empty($acc['key'])) $key = (string)$acc['key'];
    if ($key === '') {
        return array('account' => $acc['account'], 'nick' => $nick, 'ok' => 0,
            'fail' => 0, 'exp' => 0, 'err' => '本地密码解不开，也没有可用令牌');
    }

    $ok = 0; $fail = 0; $exp = 0; $bad = array();
    foreach ($cats as $cid => $cname) {
        $sr = jn_signin((int)$cid, $key);
        if (jn_signin_ok_resp($sr)) {
            $ok++;
            $exp += isset($sr['experienceVal']) ? (int)$sr['experienceVal'] : 0;
        } else {
            $fail++;
            $bad[] = $cname . '：' . (isset($sr['msg']) ? $sr['msg'] : '失败');
        }
        $wait = max(0, (int)$gapMs);
        if ($randMs > 0) $wait += mt_rand(0, (int)$randMs);
        if ($wait > 0) usleep($wait * 1000);
    }
    return array(
        'account' => $acc['account'],
        'nick' => $nick,
        'ok' => $ok, 'fail' => $fail, 'exp' => $exp, 'bad' => array_slice($bad, 0, 3),
    );
}

/* ---------------- 检查更新 ---------------- */
function jn_update_file()
{
    return jn_data_dir() . '/update.json';
}

function jn_update_cache()
{
    $f = jn_update_file();
    if (!is_file($f)) return null;
    $j = json_decode((string)@file_get_contents($f), true);
    return is_array($j) ? $j : null;
}

/* 拉 GitHub Release 最新版；$force 时忽略 6 小时缓存 */
/* ---------------- 国内镜像 / 解析接口 ----------------
   GitHub 在国内经常抽，更新与热更新都走「多个源挨个试，谁先通用谁」。
   默认顺序：原地址 → gh-proxy → ghproxy → jsDelivr；可在 data/mirror.json 里覆盖。 */
function jn_mirror_file()
{
    return jn_data_dir() . '/mirror.json';
}

function jn_mirror_conf()
{
    $f = jn_mirror_file();
    $j = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null;
    if (!is_array($j)) $j = array();
    $conf = array(
        /* 前置代理模板，%s 就是原始 URL */
        'raw' => array(
            '%s',
            'https://gh-proxy.com/%s',
            'https://ghproxy.net/%s',
            'https://ghfast.top/%s',
        ),
        /* version.json 专用（raw 直链 + jsDelivr） */
        'ver' => array(
            'https://raw.githubusercontent.com/' . JN_REPO . '/main/version.json',
            'https://gh-proxy.com/https://raw.githubusercontent.com/' . JN_REPO . '/main/version.json',
            'https://ghproxy.net/https://raw.githubusercontent.com/' . JN_REPO . '/main/version.json',
            'https://cdn.jsdelivr.net/gh/' . JN_REPO . '@main/version.json',
        ),
        'off' => array(),
    );
    foreach (array('raw', 'ver', 'off') as $k) {
        if (isset($j[$k]) && is_array($j[$k]) && $j[$k]) $conf[$k] = array_values($j[$k]);
    }
    return $conf;
}

/* 某个 URL 的所有候选（去掉关闭的镜像） */
function jn_mirror_urls($url)
{
    $conf = jn_mirror_conf();
    $off = $conf['off'];
    $out = array();

    /* raw 上的文件（version.json 就是其中一个）：原链接 + 前置代理；能解析出 <repo>/<ref> 的再加一条 jsDelivr
       注意别拿固定的 @main 模板顶替带 tag 的链接，否则会读到旧 tag 的内容 */
    if (strpos($url, 'raw.githubusercontent.com') !== false) {
        $list = array();
        $list[] = $url;
        foreach ($conf['raw'] as $tpl) {
            if (strpos($tpl, '%s') === false) continue;      /* 纯原链接的模板跳过，上面已经加过 */
            $list[] = str_replace('%s', $url, $tpl);
        }
        if (preg_match('#raw\.githubusercontent\.com/+([^/]+)/([^/]+)/([^/]+)/(.+?)(\?.*)?$#i', $url, $m)) {
            $list[] = 'https://cdn.jsdelivr.net/gh/' . $m[1] . '/' . $m[2] . '@' . $m[3] . '/' . $m[4];
        }
        foreach ($list as $u) {
            $skip = false;
            foreach ($off as $o) {
                if ($o !== '' && strpos($u, $o) === 0) { $skip = true; break; }
            }
            if (!$skip && !in_array($u, $out, true)) $out[] = $u;
        }
        return $out;
    }

    $list = $conf['raw'];
    foreach ($list as $tpl) {
        $u = str_replace('%s', (string)$url, $tpl);
        $skip = false;
        foreach ($off as $o) {
            if ($o !== '' && strpos($u, $o) === 0) { $skip = true; break; }
        }
        if (!$skip && !in_array($u, $out, true)) $out[] = $u;
    }
    return $out;
}


/* 给一个 release 附件地址排出候选下载链：CDN 直链优先，再镜像，最后原地址 */
function jn_download_urls($url, $cdn = '')
{
    $out = array();
    if ($cdn !== '') $out[] = $cdn;
    foreach (jn_mirror_urls($url) as $u) $out[] = $u;
    return array_values(array_unique(array_filter($out)));
}

/* 探活一个地址：只取 1KB，返回耗时与状态 */
function jn_mirror_probe($url, $timeout = 12, $noVerify = false)
{
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_RANGE, '0-1023');
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 6);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($ch, CURLOPT_MAXREDIRS, 6);
    curl_setopt($ch, CURLOPT_USERAGENT, 'jn-toolbox/' . JN_APP_VER);
    $ca = dirname(__FILE__) . '/cert.pem';
    if (!$noVerify && is_readable($ca)) curl_setopt($ch, CURLOPT_CAINFO, $ca);
    if ($noVerify) {
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    }
    $t0 = microtime(true);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    $ms = (int)round((microtime(true) - $t0) * 1000);
    $ok = ($code >= 200 && $code < 400 && is_string($body) && strlen($body) > 0);
    /* 证书链不对时不验证再来一次，跟下载逻辑保持一致 */
    if (!$ok && !$noVerify) return jn_mirror_probe($url, $timeout, true);
    if (!$ok && $err !== '') $ms = -1;
    return array('url' => $url, 'ok' => $ok ? 1 : 0, 'code' => $code, 'ms' => $ms, 'err' => $ok ? '' : ($err !== '' ? $err : 'HTTP ' . $code));
}

/* 最新 tag：直接啃 github.com/.../releases/latest 的 302 跳转，不用 API（API 匿名天天被限流）
   拿到 tag 之后再去取 <tag>/version.json —— 这条路径不可变，不会被 raw 的旧缓存骗 */
function jn_latest_tag()
{
    /* GitHub 的 releases/latest 是 302，多节点缓存会来回跳（实测同一秒内 v2.7.3 / v2.7.2 交替），
       所以先读 releases.atom（按发布时间倒序、带全部 tag），取版本号最大的那个，稳。 */
    $tags = array();
    for ($pass = 0; $pass < 2; $pass++) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://github.com/' . JN_REPO . '/releases.atom');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_USERAGENT, 'jn-toolbox/' . JN_APP_VER);
        if ($pass === 1) {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        }
        $body = curl_exec($ch);
        curl_close($ch);
        if (is_string($body) && $body !== '') {
            if (preg_match_all('~releases/tag/([A-Za-z0-9._\-]+)~', $body, $m)) {
                foreach ($m[1] as $t) {
                    $t = preg_replace('~^v~', '', $t);
                    if (preg_match('~^\d+(\.\d+)*$~', $t)) $tags[] = $t;
                }
            }
            if ($tags) break;
        }
    }
    if ($tags) {
        usort($tags, 'version_compare');
        return 'v' . end($tags);
    }

    /* 退路：啃 releases/latest 的 302，多试两次取大的 */
    $best = '';
    for ($i = 0; $i < 3; $i++) {
        $loc = '';
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://github.com/' . JN_REPO . '/releases/latest');
        curl_setopt($ch, CURLOPT_NOBODY, 1);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 0);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
        curl_setopt($ch, CURLOPT_TIMEOUT, 12);
        curl_setopt($ch, CURLOPT_USERAGENT, 'jn-toolbox/' . JN_APP_VER);
        if ($i > 0) {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        }
        curl_setopt($ch, CURLOPT_HEADERFUNCTION, function ($ch, $line) use (&$loc) {
            if (stripos($line, 'location:') === 0) $loc = trim(substr($line, 9));
            return strlen($line);
        });
        curl_exec($ch);
        curl_close($ch);
        if ($loc !== '' && preg_match('~/releases/tag/([^/?#]+)~', $loc, $m)) {
            if ($best === '' || version_compare(ltrim($m[1], 'v'), ltrim($best, 'v')) > 0) $best = $m[1];
            if ($i > 0) break;
        }
    }
    return $best;
}


function jn_update_check($force = false)
{
    $c = jn_update_cache();
    if (!$force && is_array($c) && isset($c['ts']) && time() - (int)$c['ts'] < 21600 && !empty($c['tag'])) return $c;

    /* 两步走，绕开 raw 的 CDN 旧缓存：
       1) 先问 releases/latest 拿到最新 tag（API 不缓存）；
       2) 再按 tag 去取 version.json —— tag 路径写死不会变，不会被上一条缓存的旧内容骗。
       API 拿不到才退回 main 分支的 version.json。 */
    $err = '解析失败';
    $j = null;
    $via = '';
    $tag = '';

    $tag = jn_latest_tag();
    if ($tag === '') {
        $api = jn_http_raw('https://api.github.com/repos/' . JN_REPO . '/releases/latest');
        if (!is_array($api)) {
            $t = json_decode($api, true);
            if (is_array($t) && !empty($t['tag_name'])) $tag = (string)$t['tag_name'];
        } else {
            $err = $api['err'];
        }
    }

    if ($tag !== '') {
        $u = 'https://raw.githubusercontent.com/' . JN_REPO . '/' . rawurlencode($tag) . '/version.json';
        foreach (jn_mirror_urls($u) as $src) {
            $raw = jn_http_raw($src);
            if (!is_array($raw)) {
                $t = json_decode($raw, true);
                if (is_array($t) && (!empty($t['ver']) || !empty($t['tag']))) { $j = $t; $via = $src; break; }
                $err = '返回不是 version.json';
            } else {
                $err = $raw['err'];
            }
        }
    }

    if (!is_array($j)) {
        foreach (jn_mirror_urls('https://raw.githubusercontent.com/' . JN_REPO . '/main/version.json') as $src) {
            $raw = jn_http_raw($src . (strpos($src, '?') === false ? '?t=' : '&t=') . time());
            if (!is_array($raw)) {
                $t = json_decode($raw, true);
                if (is_array($t) && (!empty($t['ver']) || !empty($t['tag']))) { $j = $t; $via = $src; break; }
                $err = '返回不是 version.json';
            } else {
                $err = $raw['err'];
            }
        }
    }

    if (!is_array($j) && $tag !== '') {
        /* 连 version.json 都取不到，至少 API 里的 tag / 说明 / 资产能用来判有没有新版 */
        $api = jn_http_raw('https://api.github.com/repos/' . JN_REPO . '/releases/latest');
        if (!is_array($api)) {
            $t2 = json_decode($api, true);
            if (is_array($t2) && !empty($t2['tag_name'])) {
                $j = array(
                    'tag' => $t2['tag_name'],
                    'name' => isset($t2['name']) ? $t2['name'] : '',
                    'body' => isset($t2['body']) ? $t2['body'] : '',
                    'url' => isset($t2['html_url']) ? $t2['html_url'] : '',
                    'assets' => isset($t2['assets']) ? $t2['assets'] : array(),
                    '_api' => 1,
                );
                $via = 'api.github.com';
            }
        }
    }

    if (!is_array($j)) {
        if (is_array($c) && !empty($c['tag'])) return $c;   /* 拉不到就用旧缓存 */
        return array('tag' => '', 'err' => $err);
    }

    $assets = array();
    if (!empty($j['assets'])) {
        foreach ($j['assets'] as $a) {
            $url = isset($a['browser_download_url']) ? $a['browser_download_url'] : (isset($a['url']) ? $a['url'] : '');
            if ($url === '') continue;
            $assets[] = array(
                'name' => isset($a['name']) ? (string)$a['name'] : '',
                'url' => (string)$url,
                'size' => isset($a['size']) ? (int)$a['size'] : 0,
            );
        }
    }
    $tag2 = !empty($j['tag']) ? (string)$j['tag'] : (isset($j['tag_name']) ? (string)$j['tag_name'] : '');
    if ($tag2 !== '' && strpos($tag2, 'v') !== 0) $tag2 = 'v' . ltrim($tag2, 'Vv');
    $out = array(
        'tag' => $tag2,
        'ver' => isset($j['ver']) ? (string)$j['ver'] : preg_replace('/^v/', '', $tag2),
        'name' => isset($j['name']) ? (string)$j['name'] : '',
        'body' => isset($j['body']) ? (string)$j['body'] : '',
        'url' => isset($j['url']) ? (string)$j['url'] : (isset($j['html_url']) ? (string)$j['html_url'] : ''),
        'assets' => $assets,
        'cdndl' => isset($j['cdndl']) && is_array($j['cdndl']) ? $j['cdndl'] : array(),
        'apiIf' => isset($j['apiIf']) ? (int)$j['apiIf'] : 0,
        'via' => $via,
        'ts' => time(),
    );
    @file_put_contents(jn_update_file(), json_encode($out, JSON_UNESCAPED_UNICODE), LOCK_EX);
    return $out;
}


/* 版本号比较：2.7.0 vs 2.6.9 */
function jn_ver_cmp($a, $b)
{
    $a = preg_replace('/[^0-9.]/', '', (string)$a);
    $b = preg_replace('/[^0-9.]/', '', (string)$b);
    return version_compare($a === '' ? '0' : $a, $b === '' ? '0' : $b);
}

function jn_update_has_new($u = null)
{
    if (!is_array($u) || empty($u['tag'])) return false;
    return jn_ver_cmp($u['tag'], JN_APP_VER) > 0;
}

/* 壳内 www 的真实位置（网页部署返回 ''，那里不需要热更新） */
function jn_www_root()
{
    $up = @dirname(__DIR__);
    if ($up && $up !== '' && $up !== '/' && is_dir($up . '/php/bin')) return __DIR__;
    return '';
}

/* 解压 zip（ZipArchive → PharData → 内置兜底） */
function jn_unzip($zipFile, $dest)
{
    if (!is_dir($dest)) @mkdir($dest, 0755, true);
    if (class_exists('ZipArchive')) {
        $z = new ZipArchive();
        if ($z->open($zipFile) === true) {
            $ok = $z->extractTo($dest);
            $z->close();
            if ($ok) return true;
        }
    }
    if (class_exists('PharData')) {
        try {
            $p = new PharData($zipFile);
            $p->extractTo($dest, null, true);
            return true;
        } catch (Throwable $e) {
        }
    }
    return jn_unzip_basic($zipFile, $dest);
}

/* 兜底解压：扫本地文件头，支持 store / deflate */
function jn_unzip_basic($zipFile, $dest)
{
    $fp = @fopen($zipFile, 'rb');
    if (!$fp) return false;
    $n = 0;
    while (!feof($fp)) {
        $h = fread($fp, 30);
        if (strlen($h) < 30 || substr($h, 0, 4) !== "PK\x03\x04") break;
        $u = unpack('vver/vflag/vmethod/vtime/vdate/Vcrc/Vcsize/Vsize/vnlen/vxlen', substr($h, 4));
        $name = fread($fp, $u['nlen']);
        $extra = fread($fp, $u['xlen']);
        $data = '';
        if ($u['csize'] > 0) $data = fread($fp, $u['csize']);
        $path = $dest . '/' . ltrim(str_replace('\\', '/', $name), '/');
        if (substr($name, -1) === '/') {
            @mkdir($path, 0755, true);
        } else {
            @mkdir(dirname($path), 0755, true);
            if ($u['method'] == 0) $out = $data;
            else $out = @gzinflate($data);
            if ($out !== false) @file_put_contents($path, $out);
        }
        $n++;
    }
    fclose($fp);
    return $n > 0;
}

function jn_rmtree($dir)
{
    if (!is_dir($dir)) return;
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($it as $f) {
        if ($f->isDir()) @rmdir($f->getPathname()); else @unlink($f->getPathname());
    }
    @rmdir($dir);
}

/* 热更新：下载网页部署包 → 解压到 www_new → 原 www 备份 → www_new 顶上去 */
function jn_hot_update($assetUrl, $cb = null)
{
    $say = function ($stage, $pct, $text, $extra = array()) use ($cb) {
        if (is_callable($cb)) call_user_func($cb, $stage, $pct, $text, $extra);
    };
    $www = jn_www_root();
    if ($www === '') return array('ok' => 0, 'msg' => '当前是网页部署环境，直接覆盖源码即可，不用热更新');
    $tmp = jn_data_dir() . '/upd';
    if (!is_dir($tmp)) @mkdir($tmp, 0755, true);
    $zip = realpath($tmp) . '/www.zip';

    $urls = is_array($assetUrl) ? $assetUrl : array($assetUrl);
    $got = false; $lastErr = '没有可用地址';
    $n = count($urls); $i = 0;
    foreach ($urls as $u) {
        $i++;
        if (!$u) continue;
        @unlink($zip);
        $say('download', 0, '正在连第 ' . $i . '/' . $n . ' 个源…', array('src' => $u));
        $d = jn_http_download($u, $zip, false, function ($total, $now) use ($say, $i, $n, $u) {
            $pct = $total > 0 ? min(100, $now / $total * 100) : null;
            $say('download', $pct, '下载中 · 源 ' . $i . '/' . $n, array('got' => $now, 'total' => $total, 'src' => $u));
        });
        if (!empty($d['ok'])) { $got = true; break; }
        $lastErr = $d['err'];
    }
    if (!$got) return array('ok' => 0, 'msg' => '下载失败：' . $lastErr);

    $say('unzip', null, '下载完了，正在解压…', array('bytes' => @filesize($zip)));
    $new = dirname($www) . '/www_new';
    jn_rmtree($new);
    if (!jn_unzip($zip, $new)) { jn_rmtree($new); @unlink($zip); return array('ok' => 0, 'msg' => '解压失败（包格式不对）'); }

    /* 包如果多套了一层目录，往下找一层真正的站点根 */
    if (!is_file($new . '/index.php') && !is_file($new . '/tool.php')) {
        $sub = glob($new . '/*', GLOB_ONLYDIR);
        if ($sub && (is_file($sub[0] . '/index.php') || is_file($sub[0] . '/tool.php'))) $new = $sub[0];
    }
    if (!is_file($new . '/index.php') && !is_file($new . '/tool.php')) {
        jn_rmtree($new); @unlink($zip);
        return array('ok' => 0, 'msg' => '包里没有站点文件，已放弃');
    }

    $say('swap', null, '正在替换网页文件…');
    $bak = dirname($www) . '/www_old_' . date('His');
    if (!@rename($www, $bak)) { jn_rmtree($new); @unlink($zip); return array('ok' => 0, 'msg' => '旧目录改不了名，可能被占用'); }
    if (!@rename($new, $www)) {
        @rename($bak, $www);   /* 顶不上去就还原 */
        return array('ok' => 0, 'msg' => '新目录顶不上，已还原旧版本');
    }
    $say('cleanup', null, '清理旧文件…');
    jn_rmtree($bak);
    @unlink($zip);
    $say('done', 100, '已更新到最新网页部分');
    return array('ok' => 1, 'msg' => '已更新到最新网页部分，重新打开 App 生效');
}
