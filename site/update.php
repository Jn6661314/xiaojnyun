<?php
/* 检查更新：直接对 GitHub Release 查最新版；一键热更新只换网页部分，不用重装 APK。 */
require_once __DIR__ . '/jn_core.php';
require_once __DIR__ . '/ui.php';

$json = !empty($_GET['json']);
$force = !empty($_GET['check']);
$hot = !empty($_GET['hot']);

/* 热更新：下载最新版里的「网页部署包」并顶掉当前 www */
if ($hot) {
    @ini_set('display_errors', '0');
    error_reporting(0);
    while (ob_get_level() > 0) { @ob_end_clean(); }
    @set_time_limit(0);
    ob_start();
    $out = array('ok' => 0, 'msg' => '未知错误');
    try {
        $u = jn_update_check(true);
        if (empty($u['assets'])) throw new Exception('没拿到更新包列表');
        $cands = array(); $name = '';
        /* CDN 直链优先（github 下载在国内经常抽），再退到 release 附件 */
        if (!empty($u['cdndl']['www'])) $cands[] = (string)$u['cdndl']['www'];
        foreach ($u['assets'] as $a) {
            if (preg_match('/\.zip$/i', $a['name'])) {
                if ($name === '') $name = $a['name'];
                $cands[] = $a['url'];
            }
        }
        if (!$cands) throw new Exception('这个版本没带网页部署包');
        $r = jn_hot_update($cands);
        if (!empty($r['ok'])) {
            $out = array('ok' => 1, 'msg' => $r['msg'], 'ver' => $u['tag'], 'file' => $name, 'reload' => 1);
        } else {
            $out = array('ok' => 0, 'msg' => isset($r['msg']) ? $r['msg'] : '热更新失败');
        }
    } catch (Throwable $e) {
        $out = array('ok' => 0, 'msg' => '出错：' . $e->getMessage());
    }
    while (ob_get_level() > 0) { @ob_end_clean(); }
    if (!headers_sent()) header('Content-Type: application/json; charset=utf-8');
    echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$u = jn_update_check($force);
$hasNew = jn_update_has_new($u);

if ($json) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array(
        'cur' => JN_APP_VER, 'tag' => isset($u['tag']) ? $u['tag'] : '',
        'has_new' => $hasNew ? 1 : 0, 'err' => isset($u['err']) ? $u['err'] : '',
        'assets' => isset($u['assets']) ? $u['assets'] : array(),
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

$apk = null; $zip = null;
if (!empty($u['assets'])) {
    foreach ($u['assets'] as $a) {
        if (!$apk && preg_match('/\.apk$/i', $a['name'])) $apk = $a;
        if (!$zip && preg_match('/\.zip$/i', $a['name'])) $zip = $a;
    }
}
/* 下载走 CDN 更稳，GitHub 那边经常抽 */
if ($apk && !empty($u['cdndl']['apk'])) $apk['url'] = (string)$u['cdndl']['apk'];
$inShell = jn_www_root() !== '';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<meta name="theme-color" content="#0a0d11">
<title>检查更新 · 小Jn</title>
<?php echo jn_ui_css(); ?>
<style>
.jn-ver-row{display:flex;justify-content:space-between;align-items:baseline;padding:6px 0;font-size:13.5px}
.jn-ver-row b{font-size:15px}
.jn-new{color:#5cd08a}
.jn-old{color:#8fa6bd}
.jn-body{font-size:12.5px;line-height:1.65;color:#b7c8d8;white-space:pre-wrap;word-break:break-word;max-height:260px;overflow:auto;margin-top:6px}
.jn-size{font-size:11.5px;color:#6f8296}
</style>
</head>
<body>
<div class="jn-wrap">
  <div class="jn-h1">检查更新</div>
  <div class="jn-sub">对 GitHub 上的发布页查最新版；网页部分可以直接热更新，不用重装 APK</div>

  <div class="jn-card">
    <div class="jn-ver-row"><span class="jn-old">当前版本</span><b>v<?php echo JN_APP_VER; ?></b></div>
    <div class="jn-ver-row">
      <span class="jn-old">最新版本</span>
      <?php if (!empty($u['tag'])): ?>
        <b class="<?php echo $hasNew ? 'jn-new' : ''; ?>"><?php echo htmlspecialchars($u['tag'], ENT_QUOTES, 'UTF-8'); echo $hasNew ? '（有新版）' : '（已是最新）'; ?></b>
      <?php else: ?>
        <b class="jn-old">查不到（<?php echo htmlspecialchars(isset($u['err']) ? $u['err'] : '网络问题', ENT_QUOTES, 'UTF-8'); ?>）</b>
      <?php endif; ?>
    </div>
    <div class="jn-row" style="margin-top:12px">
      <a class="jn-btn sm" href="./update.php?check=1">重新检查</a>
      <?php if ($apk): ?><a class="jn-btn sm ghost" href="<?php echo htmlspecialchars($apk['url'], ENT_QUOTES, 'UTF-8'); ?>">下载新 APK</a><?php endif; ?>
    </div>
    <?php if ($zip && $inShell): ?>
      <button class="jn-btn sm" id="hot" type="button" style="margin-top:10px;width:100%">一键热更新网页部分（不用重装）</button>
      <div class="jn-size" style="margin-top:6px">包大小 <?php echo round(($zip['size'] ?? 0) / 1048576, 1); ?> MB · 只替换 App 内的网页文件，账号和登录态都在 www 外面，不会被清</div>
    <?php elseif (!$inShell): ?>
      <div class="jn-size" style="margin-top:8px">当前是网页部署环境，直接覆盖服务器上的源码就行，不用热更新</div>
    <?php endif; ?>
    <div id="hotmsg" class="jn-size" style="margin-top:8px"></div>
  </div>

  <?php if (!empty($u['body'])): ?>
  <div class="jn-card">
    <div class="jn-card-t">更新说明</div>
    <div class="jn-body"><?php echo htmlspecialchars($u['body'], ENT_QUOTES, 'UTF-8'); ?></div>
  </div>
  <?php endif; ?>

  <div class="jn-row" style="margin-top:14px">
    <a class="jn-btn ghost sm" href="./tool.php">返回面板</a>
  </div>
</div>
<script>
(function () {
  var b = document.getElementById('hot');
  if (!b) return;
  var box = document.getElementById('hotmsg');
  b.addEventListener('click', function () {
    if (!confirm('下载最新网页包并替换当前网页文件？')) return;
    b.disabled = true;
    box.textContent = '正在下载并替换…（包比较大，可能要几十秒）';
    fetch('./update.php?hot=1', { credentials: 'same-origin' })
      .then(function (r) { return r.text(); })
      .then(function (t) {
        var j;
        try { j = JSON.parse(t); } catch (e) { j = { ok: 0, msg: '返回异常：' + String(t).slice(0, 100) }; }
        box.textContent = (j.ok ? '✅ ' : '❌ ') + (j.msg || '');
        box.style.color = j.ok ? '#5cd08a' : '#e08a8a';
        if (j.ok) {
          b.textContent = '已更新，点这里重新加载';
          b.disabled = false;
          b.onclick = function () { location.href = './tool.php'; };
        } else {
          b.disabled = false;
        }
      })
      .catch(function () { box.textContent = '❌ 连接失败'; b.disabled = false; });
  });
})();
</script>
</body>
</html>
