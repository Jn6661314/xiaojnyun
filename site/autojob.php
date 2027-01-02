<?php
/* 自动顶帖 / 自动回复的后台执行器：一次请求跑一轮，状态存在 data/auto.json 里，页面只管按间隔来叫 */
require_once __DIR__ . '/jn_core.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function jn_auto_file()
{
    return jn_data_dir() . '/auto.json';
}

function jn_auto_default()
{
    return array(
        'bump'  => array('pid' => '', 'gap' => 300, 'gap_min' => 0, 'gap_max' => 0, 'cap' => 200, 'used' => 0, 'lines' => array(), 'del' => 0, 'fail' => 0, 'ai' => 0, 'ai_style' => '短句顶帖'),
        'reply' => array('pid' => '', 'gap' => 60, 'gap_min' => 0, 'gap_max' => 0, 'cap' => 50, 'used' => 0, 'lines' => array(), 'seen' => array(), 'fail' => 0, 'ai' => 0, 'ai_style' => '自然接话'),
        'log'   => array(),
    );
}

function jn_auto_load()
{
    $f = jn_auto_file();
    $d = is_readable($f) ? json_decode((string)@file_get_contents($f), true) : null;
    $base = jn_auto_default();
    if (!is_array($d)) return $base;
    foreach (array('bump', 'reply') as $k) {
        if (isset($d[$k]) && is_array($d[$k])) $base[$k] = array_merge($base[$k], $d[$k]);
    }
    if (isset($d['log']) && is_array($d['log'])) $base['log'] = $d['log'];
    /* 老状态没有区间就按默认值现算一段，区间默认是「基础间隔 ± 一半抖动」 */
    foreach (array('bump', 'reply') as $k) {
        if (empty($base[$k]['gap_min']) || empty($base[$k]['gap_max']) || $base[$k]['gap_max'] <= $base[$k]['gap_min']) {
            $b = max(15, (int)$base[$k]['gap']);
            $base[$k]['gap_min'] = max(15, (int)round($b * 0.8));
            $base[$k]['gap_max'] = max($base[$k]['gap_min'] + 10, (int)round($b * 1.4));
        }
    }
    return $base;
}

function jn_auto_save(array $d)
{
    if (count($d['log']) > 60) $d['log'] = array_slice($d['log'], -60);
    if (count($d['reply']['seen']) > 400) $d['reply']['seen'] = array_slice($d['reply']['seen'], -400);
    @file_put_contents(jn_auto_file(), json_encode($d, JSON_UNESCAPED_UNICODE), LOCK_EX);
}

function jn_auto_lines(array $conf)
{
    $ls = array();
    if (isset($conf['lines']) && is_array($conf['lines'])) {
        foreach ($conf['lines'] as $l) {
            $l = trim((string)$l);
            if ($l !== '') $ls[] = $l;
        }
    }
    if (!$ls) $ls = array('路过顶一下[滑稽]', '占个楼，别沉了', '顶一顶，等个有缘人', '冒个泡，顺手顶一下');
    return $ls;
}

/* 下一轮等多久：在 [min,max] 里随机，每次都不一样，别让间隔固定成机器节奏 */
function jn_auto_gap(array $conf)
{
    $lo = isset($conf['gap_min']) ? (int)$conf['gap_min'] : 60;
    $hi = isset($conf['gap_max']) ? (int)$conf['gap_max'] : $lo + 60;
    if ($hi <= $lo) $hi = $lo + 10;
    return max(10, mt_rand($lo, $hi));
}

function jn_auto_pick(array $conf)
{
    $ls = jn_auto_lines($conf);
    return $ls[mt_rand(0, count($ls) - 1)];
}

/* 这一条用哪句：开了 AI 就先让 AI 现写，写不出来再退回本地话术，保证不会卡住不发 */
function jn_auto_text(array $conf, $mode = 'bump', $ctx = '')
{
    if (!empty($conf['ai'])) {
        $style = isset($conf['ai_style']) ? (string)$conf['ai_style'] : '';
        $r = jn_gen_comment($ctx, $style, $mode);
        if (!empty($r['ok']) && trim((string)$r['text']) !== '') return trim((string)$r['text']);
    }
    return jn_auto_pick($conf);
}

function jn_auto_log(&$d, $msg)
{
    array_unshift($d['log'], array('t' => date('H:i:s'), 'm' => $msg));
    if (count($d['log']) > 60) $d['log'] = array_slice($d['log'], 0, 60);
}

function jn_auto_out($arr)
{
    echo json_encode($arr, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!jn_logged()) jn_auto_out(array('ok' => 0, 'msg' => '没登录，先去面板登录'));

$do = isset($_GET['do']) ? (string)$_GET['do'] : '';
$d = jn_auto_load();

/* ---------------- 存设置 ---------------- */
if ($do === 'conf') {
    $mode = isset($_POST['mode']) ? (string)$_POST['mode'] : 'bump';
    if (!isset($d[$mode])) jn_auto_out(array('ok' => 0, 'msg' => '模式不对'));
    $c = &$d[$mode];
    $c['pid'] = preg_replace('/\D/', '', (string)(isset($_POST['pid']) ? $_POST['pid'] : ''));
    $gmin = (int)(isset($_POST['gap_min']) ? $_POST['gap_min'] : (isset($_POST['gap']) ? $_POST['gap'] : 300));
    $gmax = (int)(isset($_POST['gap_max']) ? $_POST['gap_max'] : $gmin + 60);
    $gmin = max(10, min(86400, $gmin));
    $gmax = max($gmin + 5, min(86400, $gmax));
    $c['gap_min'] = $gmin;
    $c['gap_max'] = $gmax;
    $c['gap'] = (int)round(($gmin + $gmax) / 2);
    $c['cap'] = max(1, min(2000, (int)(isset($_POST['cap']) ? $_POST['cap'] : 200)));
    $raw = isset($_POST['lines']) ? (string)$_POST['lines'] : '';
    $ls = array();
    foreach (preg_split('/\r?\n/', $raw) as $l) {
        $l = trim($l);
        if ($l !== '') $ls[] = $l;
    }
    $c['lines'] = array_slice($ls, 0, 30);
    $c['ai'] = (!empty($_POST['ai']) && (string)$_POST['ai'] === '1') ? 1 : 0;
    $c['ai_style'] = isset($_POST['ai_style']) ? trim((string)$_POST['ai_style']) : '';
    if ($c['ai_style'] === '') $c['ai_style'] = ($mode === 'reply') ? '自然接话' : '短句顶帖';
    if (isset($_POST['reset']) && (string)$_POST['reset'] === '1') {
        $c['used'] = 0;
        $c['fail'] = 0;
        if ($mode === 'reply') $c['seen'] = array();
        if ($mode === 'bump') $c['del'] = 0;
    }
    jn_auto_log($d, ($mode === 'bump' ? '顶帖' : '回复') . '设置已保存 · 间隔 ' . $c['gap'] . ' 秒 · 上限 ' . $c['cap'] . ' 次');
    jn_auto_save($d);
    jn_auto_out(array('ok' => 1, 'state' => $d));
}

if ($do === 'state') jn_auto_out(array('ok' => 1, 'state' => $d));

/* 试写一条：页面上的「让 AI 试写一条」用，不落库、不发出去 */
if ($do === 'try') {
    $mode = isset($_GET['mode']) ? (string)$_GET['mode'] : 'bump';
    $mode = $mode === 'reply' ? 'reply' : 'bump';
    $style = isset($_GET['style']) ? trim((string)$_GET['style']) : '';
    if ($style === '') $style = ($mode === 'reply') ? '自然接话' : '短句顶帖';
    $ctx = isset($_GET['ctx']) ? trim((string)$_GET['ctx']) : '';
    $r = jn_gen_comment($ctx, $style, $mode);
    if (!empty($r['ok'])) {
        jn_auto_out(array('ok' => 1, 'text' => $r['text'], 'via' => isset($r['via']) ? $r['via'] : '', 'fallback' => jn_auto_pick($d[$mode])));
    }
    jn_auto_out(array('ok' => 0, 'msg' => isset($r['err']) ? $r['err'] : '没写出来', 'fallback' => jn_auto_pick($d[$mode])));
}

if ($do === 'clear') {
    $d['log'] = array();
    jn_auto_save($d);
    jn_auto_out(array('ok' => 1, 'state' => $d));
}

/* ---------------- 跑一轮 ---------------- */
if ($do === 'cycle') {
    $mode = isset($_GET['mode']) ? (string)$_GET['mode'] : 'bump';
    if (!isset($d[$mode])) jn_auto_out(array('ok' => 0, 'msg' => '模式不对'));
    $c = $d[$mode];
    if ($c['pid'] === '') jn_auto_out(array('ok' => 0, 'msg' => '还没填帖子 ID', 'state' => $d));
    if ($c['used'] >= $c['cap']) jn_auto_out(array('ok' => 0, 'msg' => '到上限了，去设置里把次数清零再跑', 'stop' => 1, 'state' => $d));

    /* ---- 自动顶帖：发一条 → 等几秒 → 删掉 ---- */
    if ($mode === 'bump') {
        $text = jn_auto_text($c, 'bump', '');
        $r = jn_comment_create($c['pid'], $text, 0);
        if (!isset($r['status']) || $r['status'] != 1) {
            $msg = isset($r['msg']) ? (string)$r['msg'] : '没发出去';
            $d['bump']['fail']++;
            jn_auto_log($d, '顶帖失败：' . $msg);
            jn_auto_save($d);
            $cool = (strpos($msg, '太快') !== false || strpos($msg, '休息') !== false || strpos($msg, '喝') !== false) ? 60 : 0;
            jn_auto_out(array('ok' => 0, 'msg' => $msg, 'cool' => $cool, 'wait' => $cool > 0 ? $cool : jn_auto_gap($c), 'state' => $d));
        }
        sleep(mt_rand(3, 8));
        $cid = jn_find_my_comment($c['pid'], $text);
        $delMsg = '没找到刚发的那条，留着没删';
        if ($cid !== '') {
            $dr = jn_comment_destroy($cid, $c['pid']);
            if (isset($dr['status']) && $dr['status'] == 1) {
                $d['bump']['del']++;
                $delMsg = '评论 #' . $cid . ' 已删干净';
            } else {
                $delMsg = '评论 #' . $cid . ' 没删掉：' . (isset($dr['msg']) ? $dr['msg'] : '');
            }
        }
        $d['bump']['used']++;
        jn_auto_log($d, '顶了一次 · ' . mb_substr($text, 0, 12, 'UTF-8') . ' · ' . $delMsg);
        jn_auto_save($d);
        jn_auto_out(array('ok' => 1, 'msg' => $delMsg, 'wait' => jn_auto_gap($c), 'state' => $d));
    }

    /* ---- 自动回复：找帖子里别人最新一条没回过的评论，回一句 ---- */
    $jr = jn_curl(JN_HOST . '/post/detail/ANDROID/4.2.2?' . http_build_query(array_merge(
        jn_pub(), array('_key' => jn_key(), 'device_code' => jn_device(), 'post_id' => $c['pid'], 'page_size' => '50')
    )));
    $cs = isset($jr['comments']) && is_array($jr['comments']) ? $jr['comments'] : array();
    $me = (string)jn_uid();
    $seen = isset($c['seen']) && is_array($c['seen']) ? $c['seen'] : array();
    $target = array();
    for ($i = count($cs) - 1; $i >= 0; $i--) {
        $one = $cs[$i];
        $cid = isset($one['commentID']) ? (string)$one['commentID'] : '';
        if ($cid === '' || in_array($cid, $seen, true)) continue;
        if (isset($one['user']['userID']) && (string)$one['user']['userID'] === $me) { $seen[] = $cid; continue; }
        $target = $one;
        break;
    }
    if (!$target) {
        jn_auto_log($d, '没有新评论要回');
        jn_auto_save($d);
        jn_auto_out(array('ok' => 0, 'msg' => '没有新评论要回', 'wait' => jn_auto_gap($c), 'state' => $d));
    }
    $cid = (string)$target['commentID'];
    $nick = isset($target['user']['nick']) ? (string)$target['user']['nick'] : '楼主';
    if (isset($_GET['dry']) && (string)$_GET['dry'] === '1') {
        jn_auto_out(array('ok' => 1, 'dry' => 1, 'msg' => '会回 #' . $cid . ' ' . $nick, 'wait' => jn_auto_gap($c), 'state' => $d));
    }
    $ctx = '';
    if (isset($target['content'])) $ctx = (string)$target['content'];
    elseif (isset($target['text'])) $ctx = (string)$target['text'];
    $text = jn_auto_text($c, 'reply', $ctx);
    $r = jn_comment_create($c['pid'], $text, $cid);
    if (!isset($r['status']) || $r['status'] != 1) {
        $msg = isset($r['msg']) ? (string)$r['msg'] : '没发出去';
        $d['reply']['fail']++;
        jn_auto_log($d, '回复 ' . $nick . ' 失败：' . $msg);
        jn_auto_save($d);
        $cool = (strpos($msg, '太快') !== false || strpos($msg, '休息') !== false || strpos($msg, '喝') !== false) ? 60 : 0;
        jn_auto_out(array('ok' => 0, 'msg' => $msg, 'cool' => $cool, 'wait' => $cool > 0 ? $cool : jn_auto_gap($c), 'state' => $d));
    }
    $seen[] = $cid;
    $d['reply']['seen'] = $seen;
    $d['reply']['used']++;
    jn_auto_log($d, '回了 ' . $nick . ' · #' . $cid . ' · ' . mb_substr($text, 0, 14, 'UTF-8'));
    jn_auto_save($d);
    jn_auto_out(array('ok' => 1, 'msg' => '回了 ' . $nick, 'wait' => jn_auto_gap($c), 'state' => $d));
}

jn_auto_out(array('ok' => 0, 'msg' => '不认识的指令'));
