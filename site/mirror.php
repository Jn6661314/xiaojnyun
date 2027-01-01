<?php
/* 更新用的「解析接口 + 镜像探活」：
   ?list=1                     列出镜像清单
   ?probe=1&what=ver|asset     逐个探测，返回状态与耗时（只取 1KB）
   ?url=<原始 github 链接>      解析成当前可用的直链（302 跳过去）
   ?dl=1&url=...               同上，但不跳转，返回 JSON                              */
require_once __DIR__ . '/jn_core.php';

@ini_set('display_errors', '0');
error_reporting(0);
header('Access-Control-Allow-Origin: *');

$act = isset($_GET['act']) ? (string)$_GET['act'] : '';
if ($act === '') {
    if (!empty($_GET['list'])) $act = 'list';
    elseif (!empty($_GET['probe'])) $act = 'probe';
    elseif (!empty($_GET['dl'])) $act = 'dl';
    elseif (!empty($_GET['url'])) $act = 'go';
}

$verUrl = 'https://raw.githubusercontent.com/' . JN_REPO . '/main/version.json';

/* 探测用的大文件：拿最新版网页包，没有就退到 APK */
function jn_probe_asset_url()
{
    $u = jn_update_check(false);
    $zip = '';
    foreach ((isset($u['assets']) ? $u['assets'] : array()) as $a) {
        if (preg_match('/\.zip$/i', $a['name'])) { $zip = $a['url']; break; }
    }
    if ($zip === '') foreach ((isset($u['assets']) ? $u['assets'] : array()) as $a) $zip = $a['url'];
    return $zip;
}

function jn_mirror_json($data)
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ($act === 'list') {
    $conf = jn_mirror_conf();
    jn_mirror_json(array(
        'ver' => $conf['ver'],
        'raw' => $conf['raw'],
        'off' => $conf['off'],
        'ver_url' => $verUrl,
        'asset_url' => jn_probe_asset_url(),
    ));
}

if ($act === 'probe') {
    $what = isset($_GET['what']) ? (string)$_GET['what'] : 'ver';
    $target = $what === 'asset' ? jn_probe_asset_url() : $verUrl;
    if ($target === '') jn_mirror_json(array('ok' => 0, 'msg' => '还没有可探测的包地址', 'list' => array()));
    $list = array();
    foreach (jn_mirror_urls($target) as $u) {
        $p = jn_mirror_probe($u);
        $list[] = $p;
    }
    /* 顺带把 CDN 直链也探一下 */
    $u = jn_update_check(false);
    if ($what === 'asset' && !empty($u['cdndl']['www'])) {
        $list[] = jn_mirror_probe((string)$u['cdndl']['www']);
    }
    usort($list, function ($a, $b) {
        if ($a['ok'] !== $b['ok']) return $b['ok'] - $a['ok'];
        return $a['ms'] - $b['ms'];
    });
    jn_mirror_json(array('ok' => 1, 'what' => $what, 'target' => $target, 'list' => $list));
}

if ($act === 'go' || $act === 'dl') {
    $url = isset($_GET['url']) ? trim((string)$_GET['url']) : '';
    if ($url === '' || !preg_match('#^https?://#i', $url)) jn_mirror_json(array('ok' => 0, 'msg' => '要带一个 http(s) 链接'));
    /* 只放行 GitHub 域名，别被人拿去当开放代理 */
    $host = parse_url($url, PHP_URL_HOST);
    if (!preg_match('/^(.*\.)?(github\.com|githubusercontent\.com)$/i', (string)$host)) {
        jn_mirror_json(array('ok' => 0, 'msg' => '只解析 GitHub 的链接'));
    }
    $cdn = '';
    $u = jn_update_check(false);
    if (!empty($u['cdndl'])) {
        foreach ((isset($u['assets']) ? $u['assets'] : array()) as $a) {
            if ($a['url'] === $url) {
                if (preg_match('/\.zip$/i', $a['name']) && !empty($u['cdndl']['www'])) $cdn = (string)$u['cdndl']['www'];
                elseif (!empty($u['cdndl']['apk'])) $cdn = (string)$u['cdndl']['apk'];
                break;
            }
        }
    }
    $cands = jn_download_urls($url, $cdn);
    foreach ($cands as $c) {
        $p = jn_mirror_probe($c, 8);
        if (!empty($p['ok'])) {
            if ($act === 'dl') jn_mirror_json(array('ok' => 1, 'url' => $c, 'ms' => $p['ms'], 'cands' => $cands));
            header('Location: ' . $c, true, 302);
            exit;
        }
    }
    jn_mirror_json(array('ok' => 0, 'msg' => '所有源都不通，过会儿再试', 'cands' => $cands));
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<title>更新源 · 小Jn</title>
<?php require_once __DIR__ . '/ui.php'; echo jn_ui_css(); ?>
</head>
<body>
<div class="jn-wrap">
  <div class="jn-h1">更新源</div>
  <div class="jn-sub">更新和热更新都会按「原地址 → 国内镜像」的顺序挨个试，谁先通用谁</div>
  <div class="jn-card">
    <div class="jn-card-t">接口</div>
    <div class="jn-note" style="line-height:1.9">
      · <code>mirror.php?list=1</code> 镜像清单<br>
      · <code>mirror.php?probe=1&amp;what=ver</code> 探测 version.json 各源<br>
      · <code>mirror.php?probe=1&amp;what=asset</code> 探测安装包各源<br>
      · <code>mirror.php?url=&lt;github链接&gt;</code> 解析成可用直链（302）<br>
      · <code>mirror.php?dl=1&amp;url=&lt;github链接&gt;</code> 同上，返回 JSON
    </div>
    <div class="jn-row" style="margin-top:12px">
      <a class="jn-btn sm" href="./update.php">检查更新</a>
      <a class="jn-btn sm ghost" href="./tool.php">返回面板</a>
    </div>
  </div>
</div>
</body>
</html>
