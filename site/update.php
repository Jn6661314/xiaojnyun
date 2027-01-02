<?php
/* 检查更新：直接对 GitHub Release 查最新版；一键热更新只换网页部分，不用重装 APK。 */
define('JN_NO_AUTOCHECK', 1);  /* 更新页自己就是检查入口，别再自动弹一次 */
require_once __DIR__ . '/jn_core.php';
require_once __DIR__ . '/ui.php';

$json = !empty($_GET['json']);
$force = !empty($_GET['check']);
$hot = !empty($_GET['hot']);

/* 进度轮询：热更新在同一个请求里边干边吐，万一 SAPI 缓冲了，前端可以来这儿取最后一条 */
if (!empty($_GET['hotprog'])) {
    header('Content-Type: application/json; charset=utf-8');
    $f = jn_data_dir() . '/hotprogress.json';
    echo is_file($f) ? (string)@file_get_contents($f) : '{"stage":"idle"}';
    exit;
}

/* 热更新：下载最新版里的「网页部署包」并顶掉当前 www。边干边吐 NDJSON，前端才有进度条 */
if ($hot) {
    @ini_set('display_errors', '0');
    error_reporting(0);
    @set_time_limit(0);
    @ini_set('zlib.output_compression', '0');
    if (!headers_sent()) {
        header('Content-Type: application/x-ndjson; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Accel-Buffering: no');
    }
    /* 丢掉 jn_core 那个 HTML 注入缓冲（clean 而不是 flush，否则它会把 shim 脚本塞到 NDJSON 前面） */
    while (ob_get_level() > 0) { @ob_end_clean(); }
    ob_implicit_flush(true);

    $t0 = microtime(true);
    $last = 0.0;
    $emit = function ($row) {
        echo json_encode($row, JSON_UNESCAPED_UNICODE) . "\n";
        @flush();
    };
    $say = function ($stage, $pct, $text, $extra = array()) use ($emit, &$last, $t0) {
        $now = microtime(true);
        /* 下载进度回调很密，60ms 内只吐一条，别把连接塞满 */
        if ($stage === 'download' && $now - $last < 0.06) return;
        $last = $now;
        $row = array_merge(array(
            'stage' => $stage,
            'pct' => $pct === null ? null : round((float)$pct, 1),
            'text' => (string)$text,
            'sec' => round($now - $t0, 1),
        ), $extra);
        @file_put_contents(jn_data_dir() . '/hotprogress.json', json_encode($row + array('ok' => 0), JSON_UNESCAPED_UNICODE));
        $emit($row);
    };

    $out = array('ok' => 0, 'msg' => '未知错误');
    try {
        $say('check', null, '正在确认最新版本…');
        $u = jn_update_check(true);
        if (empty($u['assets'])) throw new Exception('没拿到更新包列表');
        $cands = array(); $name = '';
        /* CDN 直链 → 国内镜像 → release 原址，挨个试 */
        foreach ($u['assets'] as $a) {
            if (preg_match('/\.zip$/i', $a['name'])) {
                if ($name === '') $name = $a['name'];
                foreach (jn_download_urls($a['url'], !empty($u['cdndl']['www']) ? (string)$u['cdndl']['www'] : '') as $c) $cands[] = $c;
            }
        }
        if (!$cands) throw new Exception('这个版本没带网页部署包');
        $r = jn_hot_update($cands, $say);
        if (!empty($r['ok'])) {
            $out = array('ok' => 1, 'msg' => $r['msg'], 'ver' => $u['tag'], 'file' => $name, 'reload' => 1, 'pct' => 100, 'stage' => 'done', 'text' => $r['msg']);
        } else {
            $out = array('ok' => 0, 'msg' => isset($r['msg']) ? $r['msg'] : '热更新失败', 'stage' => 'error', 'text' => isset($r['msg']) ? $r['msg'] : '热更新失败');
        }
    } catch (Throwable $e) {
        $out = array('ok' => 0, 'msg' => '出错：' . $e->getMessage(), 'stage' => 'error', 'text' => '出错：' . $e->getMessage());
    }
    $out['ts'] = microtime(true);
    @file_put_contents(jn_data_dir() . '/hotprogress.json', json_encode($out, JSON_UNESCAPED_UNICODE));
    $emit($out);
    exit;
}

/* 下载用的 APK 直链：优先走 CDN（国内快），没有再退回 Release 资产地址 */
function jn_apk_link($u)
{
    if (!empty($u['cdndl']['apk'])) return (string)$u['cdndl']['apk'];
    foreach ((array)(isset($u['assets']) ? $u['assets'] : array()) as $a) {
        if (preg_match('/\.apk$/i', isset($a['name']) ? $a['name'] : '')) return (string)$a['url'];
    }
    return '';
}

$u = jn_update_check($force);
$hasNew = jn_update_has_new($u);

if ($json) {
    header('Content-Type: application/json; charset=utf-8');
    $apiIf = isset($u['apiIf']) ? (int)$u['apiIf'] : 0;
    echo json_encode(array(
        'cur' => JN_APP_VER, 'tag' => isset($u['tag']) ? $u['tag'] : '',
        'name' => isset($u['name']) ? $u['name'] : '',
        'has_new' => $hasNew ? 1 : 0, 'err' => isset($u['err']) ? $u['err'] : '',
        'assets' => isset($u['assets']) ? $u['assets'] : array(),
        'curApiIf' => JN_API_IF, 'apiIf' => $apiIf,
        'force' => ($apiIf > JN_API_IF) ? 1 : 0,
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
/* 下载走 CDN / 镜像更稳，GitHub 那边经常抽 */
if ($apk) {
    $c = jn_download_urls($apk['url'], !empty($u['cdndl']['apk']) ? (string)$u['cdndl']['apk'] : '');
    if ($c) $apk['url'] = $c[0];
    $apk['alt'] = $c;
}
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
    <?php if (!empty($u['via'])): ?>
    <div class="jn-size" style="margin-top:6px">本次用的源：<?php echo htmlspecialchars($u['via'], ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
    <div class="jn-row" style="margin-top:12px">
      <a class="jn-btn sm" href="./update.php?check=1">重新检查</a>
      <button class="jn-btn sm ghost" id="probe" type="button">镜像测速</button>
      <?php if ($apk): ?><a class="jn-btn sm ghost" href="<?php echo htmlspecialchars(jn_apk_link($u), ENT_QUOTES, 'UTF-8'); ?>" id="dlapk">下载新 APK</a><?php endif; ?>
    </div>
    <?php if ($zip && $inShell): ?>
      <button class="jn-btn sm" id="hot" type="button" style="margin-top:10px;width:100%">一键热更新网页部分（不用重装）</button>
      <div class="jn-size" style="margin-top:6px">包大小 <?php echo round(($zip['size'] ?? 0) / 1048576, 1); ?> MB · 只替换 App 内的网页文件，账号和登录态都在 www 外面，不会被清</div>
    <?php elseif (!$inShell): ?>
      <div class="jn-size" style="margin-top:8px">当前是网页部署环境，直接覆盖服务器上的源码就行，不用热更新</div>
    <?php endif; ?>
    <style>
.jn-hot-bar{height:8px;border-radius:6px;background:rgba(255,255,255,.09);overflow:hidden}
.jn-hot-fill{height:100%;width:0;border-radius:6px;background:linear-gradient(90deg,#4c8dff,#5cd08a);transition:width .25s ease}
.jn-hot-fill.indet{width:35%;animation:jnhotmove 1.1s linear infinite}
.jn-hot-fill.ok{background:#5cd08a}
.jn-hot-fill.err{background:#e08a8a}
@keyframes jnhotmove{0%{margin-left:-35%}100%{margin-left:100%}}
</style>
<div id="hotwrap" style="display:none;margin-top:10px">
      <div class="jn-hot-bar"><div id="hotfill" class="jn-hot-fill"></div></div>
      <div class="jn-size" style="display:flex;justify-content:space-between;margin-top:4px">
        <span id="hotstage">准备中…</span><span id="hotpct" style="font-variant-numeric:tabular-nums">0%</span>
      </div>
    </div>
    <div id="probeBox" class="jn-size" style="margin-top:8px;line-height:1.8"></div>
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
  var pb = document.getElementById('probe');
  var box = document.getElementById('probeBox');
  if (pb && box) {
    pb.addEventListener('click', function () {
      pb.disabled = true;
      box.textContent = '正在测各个源…（只取 1KB，几秒就好）';
      fetch('./mirror.php?probe=1&what=asset', { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          if (!j || !j.list) { box.textContent = '没拿到探测结果'; pb.disabled = false; return; }
          var rows = j.list.map(function (x) {
            var mark = x.ok ? (x.ms + 'ms') : ('不通 ' + (x.err || x.code));
            var name = x.url.replace(/^https?:\/\//, '').split('/')[0];
            return '<div>' + (x.ok ? '✅' : '❌') + ' ' + name + ' · ' + mark + '</div>';
          }).join('');
          box.innerHTML = rows + '<div style="margin-top:6px;color:#6f8296">热更新会按这个顺序挑第一个可用的源</div>';
          pb.disabled = false;
        })
        .catch(function () { box.textContent = '探测失败'; pb.disabled = false; });
    });
  }
})();
(function () {
  var b = document.getElementById('hot');
  if (!b) return;
  var box = document.getElementById('hotmsg');
  var wrap = document.getElementById('hotwrap');
  var fill = document.getElementById('hotfill');
  var pctEl = document.getElementById('hotpct');
  var stageEl = document.getElementById('hotstage');
  var t0 = 0;

  function paint(j) {
    if (!j) return;
    var pct = (j.pct === null || j.pct === undefined) ? -1 : Number(j.pct);
    if (pct >= 0) {
      fill.style.width = Math.max(2, Math.min(100, pct)) + '%';
      fill.className = 'jn-hot-fill run';
      pctEl.textContent = pct.toFixed(0) + '%';
    } else {
      fill.className = 'jn-hot-fill run indet';
      pctEl.textContent = '…';
    }
    var line = j.text || '';
    if (j.total > 0 && j.got !== undefined) {
      line += ' · ' + (j.got / 1048576).toFixed(1) + '/' + (j.total / 1048576).toFixed(1) + 'MB';
      var sp = j.got / Math.max(0.5, (Date.now() - t0) / 1000) / 1048576;
      if (sp > 0) line += ' · ' + sp.toFixed(2) + 'MB/s';
      if (j.total > j.got) {
        var left = Math.round((j.total - j.got) / Math.max(1, j.got / Math.max(0.5, (Date.now() - t0) / 1000)));
        line += ' · 约剩 ' + left + 's';
      }
    }
    if (j.sec) line += '  · ' + j.sec + 's';
    stageEl.textContent = line;
  }

  function finish(j) {
    if (j.ok) {
      fill.style.width = '100%';
      fill.className = 'jn-hot-fill ok';
      pctEl.textContent = '100%';
      stageEl.textContent = '✅ 已更新到 ' + (j.ver || '最新版') + '，重新打开 App 生效';
      b.textContent = '已更新，点这里重新加载';
      b.disabled = false;
      b.onclick = function () { location.href = './tool.php'; };
    } else {
      fill.className = 'jn-hot-fill err';
      pctEl.textContent = '失败';
      stageEl.textContent = '❌ ' + (j.msg || '热更新失败');
      b.disabled = false;
    }
  }

  b.addEventListener('click', function () {
    /* 手机壳不实现 onJsConfirm，confirm() 永远返回 false；这里用页面内的 jnAsk 兜底 */
    var go = function () { start(); };
    if (window.jnAsk) { window.jnAsk('下载最新网页包并替换当前网页文件？', go, '开始更新'); return; }
    start();
  });

  function start() {
    b.disabled = true;
    b.textContent = '正在热更新…';
    wrap.style.display = 'block';
    t0 = Date.now();
    paint({ pct: 0, text: '准备中…' });

    var done = false;
    var lastTs = 0;
    var t0s = Date.now() / 1000;   /* 上一轮留下的进度文件里 ts 更早，靠这个滤掉，别一进来就当成已更新 */
    /* 轮询兜底：有些 SAPI 会把流冲成一整块，进度就靠这个文件同步 */
    var timer = setInterval(function () {
      if (done) return;
      fetch('./update.php?hotprog=1&t=' + Date.now(), { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          if (!j || done) return;
          if (j.ts && j.ts < t0s - 3) return;
          if (j.ts && j.ts <= lastTs) return;
          if (j.ts) lastTs = j.ts;
          if (j.ok !== undefined && (j.ok === 1 || j.ok === 0) && j.stage && j.stage !== 'download' && j.stage !== 'unzip' && j.stage !== 'swap' && j.stage !== 'cleanup' && j.stage !== 'check' && j.stage !== 'idle') {
            done = true; clearInterval(timer); finish(j); return;
          }
          paint(j);
        })
        .catch(function () {});
    }, 900);

    fetch('./update.php?hot=1', { credentials: 'same-origin' })
      .then(function (r) {
        if (!r.body || !r.body.getReader) return r.text().then(function (t) { eat(t); });
        var reader = r.body.getReader(), dec = new TextDecoder(), buf = '';
        function pump() {
          return reader.read().then(function (s) {
            if (s.done) { if (buf.trim()) eat(buf); return; }
            buf += dec.decode(s.value, { stream: true });
            var k;
            while ((k = buf.indexOf('\n')) >= 0) { eat(buf.slice(0, k)); buf = buf.slice(k + 1); }
            return pump();
          });
        }
        return pump();
      })
      .catch(function () { if (!done) { done = true; clearInterval(timer); finish({ ok: 0, msg: '连接中断' }); } })
      .then(function () { clearInterval(timer); });

    function eat(line) {
      var j;
      try { j = JSON.parse(line); } catch (e) { return; }
      if (!j || !j.stage) return;
      if (j.ts && j.ts < t0s - 3) return;
      if (j.ts) lastTs = j.ts;
      if (j.ok === 1 || j.ok === 0 || j.stage === 'error') {
        if (done) return;
        done = true; clearInterval(timer); finish(j); return;
      }
      paint(j);
    }
  }
})();
</script>
</body>
</html>
