<?php
require_once __DIR__ . '/jn_core.php';
require_once __DIR__ . '/ui.php';

if (isset($_GET['refresh'])) {
    if (jn_logged()) jn_sign_official(null, true);
    header('Location: ./signin.php');
    exit;
}

/* 自检探针：signin.php?probe=1 —— 打不开签到页时用它看卡在哪一步 */
if (isset($_GET['probe'])) {
    @ini_set('display_errors', '0'); error_reporting(0);
    while (ob_get_level() > 0) { @ob_end_clean(); } ob_start();
    $d = array('php' => PHP_VERSION, 'logged' => jn_logged() ? 1 : 0, 'uid' => jn_logged() ? (string) jn_uid() : '');
    try {
        $d['can_sign'] = jn_can_sign() ? 1 : 0;
        $d['sign_sample'] = substr((string) jn_native_sign_ok('caller_probe'), 0, 16);
        $d['bridge_err'] = substr((string) jn_native_sign('caller_probe'), 0, 80);
        if (jn_logged()) {
            $st = jn_sign_official(jn_uid(), true);
            $d['signed_today'] = !empty($st['signed']) ? 1 : 0;
            $d['days'] = (int) $st['days'];
            $d['detail_today'] = isset($st['today']) ? (int) $st['today'] : -1;
        }
    } catch (Throwable $e) { $d['err'] = $e->getMessage(); }
    while (ob_get_level() > 0) { @ob_end_clean(); }
    if (!headers_sent()) header('Content-Type: application/json; charset=utf-8');
    $js = json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    echo $js === false ? '{"ok":0,"msg":"json_fail"}' : $js;
    exit;
}

/* 单板块签到（前端逐个调用，避免整页卡死）
   注意：响应必须是纯 JSON —— 任何 notice/warning 混进来，前端 JSON.parse 失败就会显示“网络异常”。 */
if (isset($_GET['one'])) {
    @ini_set('display_errors', '0');
    error_reporting(0);
    while (ob_get_level() > 0) { @ob_end_clean(); }
    ob_start();
    $out = array('ok' => false, 'msg' => '未知错误');
    try {
        if (!jn_logged()) throw new Exception('未登录，先去登录');
        $cid = (int) $_GET['one'];
        /* 葫芦侠签到是「每天一次」而不是每板块一次：官方已经签过就别再打接口了 */
        $resign = !empty($_GET['resign']);   /* 页面显示已签，但仍要强制向官方再发一次 */
        $st = jn_sign_official(jn_uid(), !empty($_GET['force']));   /* resign 时不用强制刷新，省一次请求 */
        if (!empty($st['signed']) && !$resign) {
            $out = array('ok' => true, 'already' => true, 'msg' => '今天已经签过了', 'cid' => $cid,
                'signed_today' => true, 'days' => (int) $st['days']);
        } else {
            $r = jn_signin($cid);
            $msg = isset($r['msg']) ? trim((string) $r['msg']) : '';
            $already = ($msg !== '' && (mb_strpos($msg, '已签') !== false || mb_strpos($msg, '签过') !== false || mb_strpos($msg, '重复') !== false));
            $ok = (isset($r['status']) && $r['status'] == 1) || $already;
            if (!empty($r['tried']) && is_array($r['tried']) && count($r['tried']) >= 3) {
                /* 所有签名方式都被官方拒了：别再一个板块一个板块地撞，整轮停掉 */
                $out = array('ok' => false, 'allfail' => 1, 'cid' => $cid,
                    'msg' => $msg !== '' ? $msg : '所有签名方式都被官方拒绝',
                    'tried' => $r['tried']);
            } elseif (isset($r['status']) && $r['status'] == '-9') {
                /* 网页版没有官方原生签名库，接口必定拒；整轮直接收掉 */
                $out = array('ok' => false, 'need_app' => true, 'msg' => '官方签到接口现在要求 App 原生签名，网页版签不了',
                    'cid' => $cid, 'signed_today' => jn_signed_today(jn_uid()), 'days' => 0);
            } elseif ($resign && $already) {
                /* 强制再签时，官方明确说已签过：这是官方拒绝，不是我们签上了 */
                $out = array('ok' => false, 'already' => 1, 'msg' => '官方：今天已经签过了，不能重复签',
                    'cid' => $cid, 'signed_today' => true, 'days' => (int) (isset($st['days']) ? $st['days'] : 0));
            } elseif ($ok) {
                jn_sign_mark(jn_uid(), $cid);   /* 接口不返回状态时，主页靠这条记录判断今日已签 */
                $st2 = jn_sign_official(jn_uid(), true);   /* 签完立刻回问官方，把“今日已签”写实 */
                $out = array('ok' => true, 'already' => $already, 'done' => 1,
                    'msg' => $already ? '今天已经签过了' : '签到成功',
                    'cid' => $cid, 'signed_today' => true,
                    'days' => (int) (isset($st2['days']) && $st2['days'] ? $st2['days'] : (isset($st['days']) ? $st['days'] : 0)));
            } else {
                $out = array('ok' => false, 'msg' => $msg !== '' ? $msg : '签到失败（官方没给原因）',
                    'cid' => $cid, 'code' => isset($r['code']) ? $r['code'] : 0,
                    'signed_today' => jn_signed_today(jn_uid()), 'days' => 0);
            }
        }
    } catch (Throwable $e) {
        $out = array('ok' => false, 'msg' => '签到出错：' . $e->getMessage());
    }
    while (ob_get_level() > 0) { @ob_end_clean(); }
    if (!headers_sent()) header('Content-Type: application/json; charset=utf-8');
    $js = json_encode($out, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    echo $js === false ? '{"ok":false,"msg":"返回编码失败"}' : $js;
    exit;
}

$cats = jn_cats_all();
/* 活动类板块不可签到，直接排除，页面计数与签到列表都按这个走 */
foreach ($cats as $__k => $__v) {
    $__t = trim((string)$__v);
    if (preg_match('/^(3楼|三楼)?活动$/u', $__t) || intval($__k) === 94 || intval($__k) === 33) unset($cats[$__k]);
}
$signSt = array('signed' => false, 'days' => 0);
if (jn_logged()) $signSt = jn_sign_official();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<meta name="theme-color" content="#0a0d11">
<title>一键签到 · 小Jn</title>
<?php echo jn_ui_css(); ?>
<style>
@keyframes jnflow{0%{background-position:0 0}to{background-position:28px 0}}
#bar.running{background-image:repeating-linear-gradient(115deg,#3f8cff 0 10px,#20c7a8 10px 20px);background-size:28px 100%;animation:jnflow .8s linear infinite}
.jn-start{background:#12202e;border:1px solid #24425c;border-radius:12px;color:#9ec7ff;font-size:13px;line-height:1.5}
.jn-start b{color:#fff}
</style>
</head>
<body>
<div class="jn-wrap">
  <div class="jn-h1">一键签到</div>
  <div class="jn-sub">按板块逐个签，共 <?php echo count($cats); ?> 个板块，结果实时刷新</div>

  <?php if (!jn_logged()): ?>
    <div class="jn-card">
      <div class="jn-empty">未登录，签到需要先登录</div>
      <a class="jn-btn block" href="./login.php">去登录</a>
    </div>
  <?php else: ?>

  <?php if (!empty($signSt['signed'])): ?>
  <div class="jn-card tight" style="border-color:#245c3c;background:#0e1d16">
    <div class="jn-row" style="gap:9px;align-items:center">
      <span class="jn-badge g">今日已签到</span>
      <span style="font-size:13px;color:#9fe0b8">连续 <?php echo (int)$signSt['days']; ?> 天，明天 0 点之后才算新的一天</span>
    </div>
    <div class="jn-note" style="margin-top:8px">葫芦侠的签到是「每天一次」，已经签过就不会再签一次，也不会重复占次数。想再确认可以点下面的按钮问一次官方。</div>
    <div class="jn-row" style="margin-top:10px">
      <a class="jn-btn sm ghost" href="./signin.php?refresh=1"><?php echo jn_icon('signin', 15); ?>重新查一次</a>
      <button class="jn-btn sm" onclick="forceSign()" title="不管页面显示的是否已签，直接向官方再发一次签到请求">强制再签一次</button>
      <a class="jn-btn sm ghost" href="./tool.php">返回面板</a>
    </div>
  </div>
  <?php endif; ?>

  <?php if (!jn_can_sign()): ?>
  <div class="jn-card tight" style="border-color:#5c3a24;background:#1d140e">
    <div class="jn-card-t" style="color:#ffb066">网页版签到受官方限制</div>
    <div class="jn-note" style="margin-top:6px">2026-12-28 起，葫芦侠签到接口改成必须带「App 原生签名」（参数 <b>cat_id + time + sign</b>，sign 只能由官方 App 内的原生库算出）。纯网页跑不算这个签名，服务器一律回<b>参数异常</b>。</div>
    <div class="jn-note" style="margin-top:6px">想签到：用 <b>小Jn 葫芦侠 APK</b> 打开这套页面（APK 里带了签名库），点开始即可秒签；或直接用官方 App 签。</div>
    <div class="jn-row" style="margin-top:10px">
      <a class="jn-btn sm ghost" href="./tool.php"><?php echo jn_icon('home', 15); ?>返回面板</a>
    </div>
  </div>
  <?php endif; ?>

  <div class="jn-card tight"<?php echo (!empty($signSt['signed']) || !jn_can_sign()) ? ' style="display:none"' : ''; ?>>
    <div class="jn-row" style="justify-content:space-between">
      <div style="font-size:13px;color:var(--tx2)" id="hint">准备就绪，点开始后按板块逐个签</div>
      <div class="jn-badge" id="cnt">0 / <?php echo count($cats); ?></div>
    </div>
    <div style="height:6px;border-radius:6px;background:#1b242f;margin-top:10px;overflow:hidden">
      <div id="bar" style="height:100%;width:0;background:linear-gradient(90deg,#3f8cff,#20c7a8);transition:width .25s"></div>
    </div>
    <div class="jn-row" style="margin-top:12px">
      <button class="jn-btn" id="go" onclick="runAll()"><?php echo jn_icon('signin', 15); ?>开始签到</button>
      <button class="jn-btn ghost" id="stop" onclick="stopAll()" disabled>停止</button>
    </div>
  </div>

  <div class="jn-card tight">
    <div class="jn-card-t"><?php echo jn_icon('clock', 16); ?>签到节奏<span class="jn-tag">可自定义</span></div>
    <div class="jn-row" style="gap:10px;align-items:flex-end">
      <div style="flex:1">
        <div style="font-size:12.5px;color:var(--tx2);margin-bottom:6px">固定间隔（秒）</div>
        <input id="gapS" type="number" step="0.1" min="0" max="60" inputmode="decimal" value="0.3"
          style="width:100%;box-sizing:border-box;background:#0d141c;border:1px solid #24303c;border-radius:10px;color:#e7edf5;font-size:15px;padding:10px 11px;outline:none">
      </div>
      <div style="flex:1">
        <div style="font-size:12.5px;color:var(--tx2);margin-bottom:6px">随机追加 0~N 秒</div>
        <input id="randS" type="number" step="0.1" min="0" max="60" inputmode="decimal" value="0"
          style="width:100%;box-sizing:border-box;background:#0d141c;border:1px solid #24303c;border-radius:10px;color:#e7edf5;font-size:15px;padding:10px 11px;outline:none">
      </div>
    </div>
    <div class="jn-note" style="margin-top:9px">每个板块签完，会等「固定间隔 + 0~N 秒随机」再去签下一个；间隔太短容易被官方风控，建议 1~3 秒并把随机开着。设置只存本机，下次进来还是这套。</div>
  </div>

  <div class="jn-card tight">
    <div class="jn-card-t"><?php echo jn_icon('clock', 16); ?>签到结果<span class="jn-tag" id="sum">等待开始</span></div>
    <ul class="jn-list" id="log"><li class="jn-empty">还没有开始</li></ul>
  </div>

  <div class="jn-row" style="margin-top:16px">
    <a class="jn-btn ghost sm" href="./tool.php"><?php echo jn_icon('home', 15); ?>返回面板</a>
    <button class="jn-btn ghost sm" onclick="forceSign()" title="忽略本地“已签到”判断，直接让官方再裁决一次">强制再签一次</button>
    <a class="jn-btn ghost sm" href="./signin.php?probe=1" title="签到自检：把签名桥、登录、官方状态一次性列出来">自检</a>
  </div>
  <?php endif; ?>
</div>
<script>
var CATS = <?php
$__cats = array();
foreach ($cats as $__cid => $__nm) {
    $__t = trim((string)$__nm);
    /* 活动类板块不是可签到板块，跳过 */
    if (preg_match('/^(3楼|三楼)?活动$/u', $__t) || intval($__cid) === 94 || intval($__cid) === 33) continue;
    $__cats[] = array('id' => intval($__cid), 'name' => $__t);
}
echo json_encode($__cats, JSON_UNESCAPED_UNICODE);
?>;
var SIGNED_TODAY = <?php echo !empty($signSt['signed']) ? 'true' : 'false'; ?>;
var okN = 0, failN = 0, stopFlag = false, idx = 0, running = false;
var goBtn = document.getElementById('go'), goHTML = goBtn ? goBtn.innerHTML : '';

function el(id) { return document.getElementById(id); }
function addLog(name, ok, msg) {
  var ul = el('log');
  var empty = ul.querySelector('.jn-empty');
  if (empty) empty.remove();
  var li = document.createElement('li');
  li.className = 'jn-item';
  li.innerHTML = '<span class="jn-badge ' + (ok ? 'g' : 'r') + '">' + (ok ? '成功' : '失败') + '</span>'
    + '<div class="main"><div class="t">' + name + '</div>'
    + '<div class="s">' + (msg || (ok ? '已签到' : '签到失败')) + '</div></div>';
  ul.appendChild(li);
}
function setProgress(n) {
  el('bar').style.width = Math.round(n * 100 / CATS.length) + '%';
  el('cnt').textContent = n + ' / ' + CATS.length;
}
function setRunning(on) {
  running = on;
  if (!goBtn) return;
  goBtn.disabled = on;
  goBtn.innerHTML = on ? '签到中…' : goHTML;
  el('stop').disabled = !on;
  if (on) el('bar').className = 'running'; else el('bar').className = '';
}
function stopAll() {
  if (!running) return;
  stopFlag = true;
  el('hint').textContent = '已停止：后面的板块不再签，已打卡的不受影响';
}
function forceSign() {
  var cid = CATS.length ? CATS[0].id : 2;
  if (el('sum')) { el('sum').textContent = '强制签到 · 进行中'; el('sum').style.color = '#9ec7ff'; }
  if (el('hint')) el('hint').textContent = '正在向官方强制发送签到…';
  fetch('./signin.php?one=' + cid + '&force=1&resign=1', { credentials: 'same-origin' })
    .then(function (r) { return r.text(); })
    .then(function (t) {
      var j;
      try { j = JSON.parse(t); } catch (e) { j = { ok: false, msg: '服务端返回异常：' + String(t).replace(/\s+/g, ' ').slice(0, 120) }; }
      if (j.allfail) {
        addLog(c.name, false, (j.msg || '被官方拒绝') + ' · 已试 ' + (j.tried ? j.tried.length : 0) + ' 种签名');
        el('hint').textContent = '所有签名方式都被官方拒绝了，先停下来别继续撞接口';
        el('sum').textContent = '受阻 · 签名不被受理';
        el('sum').style.color = '#e08a8a';
        stopFlag = true; finish();
        return;
      }
      if (j.need_app) { addLog('强制签到', false, '这个环境没有官方签名库，签不了'); return; }
      addLog('强制签到', !!j.ok, (j.ok ? '官方受理了' : '官方拒绝') + ' · ' + (j.msg || '没给原因') + (j.days ? '（连续 ' + j.days + ' 天）' : ''));
      if (el('sum')) {
        el('sum').textContent = j.ok ? '强制签到 · 成功' : '强制签到 · 官方拒绝';
        el('sum').style.color = j.ok ? '#38c172' : '#e0a33a';
      }
      if (j.ok) setTimeout(function () { location.reload(); }, 1200);
    })
    .catch(function () {
      addLog('强制签到', false, '连接失败，没拿到服务端返回');
    });
}

function runAll() {
  if (running) return;
  if (SIGNED_TODAY) {
    /* 已经签过也允许再跑一轮：每个板块都会带 resign=1 让官方重新裁决 */
    el('hint').textContent = '今天已签过，仍按板块逐个强制再签一次';
  }
  if (!CATS.length) { el('hint').textContent = '没有读到板块列表，请返回重进本页'; return; }
  if (idx >= CATS.length) { idx = 0; okN = 0; failN = 0; setProgress(0); }

  /* —— 立刻给反馈，不等第一个请求 —— */
  stopFlag = false;
  setRunning(true);
  el('sum').textContent = '已开始 · 进行中';
  el('sum').style.color = '#9ec7ff';
  el('bar').style.width = '3%';
  var ul = el('log');
  if (idx === 0) {
    el('hint').textContent = '已开始签到，共 ' + CATS.length + ' 个板块，正在签第 1 个…';
    ul.innerHTML = '<li class="jn-empty jn-start">已开始签到 · 共 <b>' + CATS.length + '</b> 个板块，会一个个签，结果实时出现（官方接口偏慢，单个可能要几秒）</li>';
  } else {
    el('hint').textContent = '继续签到，共 ' + CATS.length + ' 个板块，从第 ' + (idx + 1) + ' 个开始…';
    ul.innerHTML += '<li class="jn-empty jn-start">继续签到 · 剩下 <b>' + (CATS.length - idx) + '</b> 个板块</li>';
  }

  step();
}
/* —— 自定义签到节奏：固定间隔 + 0~N 秒随机 —— */
var gapInput = document.getElementById('gapS'), randInput = document.getElementById('randS');
var gapSec = 0.3, randSec = 0;
function readCfg() {
  var g = parseFloat(gapInput && gapInput.value);
  var r = parseFloat(randInput && randInput.value);
  gapSec = isNaN(g) ? 0 : Math.min(Math.max(g, 0), 60);
  randSec = isNaN(r) ? 0 : Math.min(Math.max(r, 0), 60);
  try { localStorage.setItem('jn_sign_gap', String(gapSec)); localStorage.setItem('jn_sign_rand', String(randSec)); } catch (e) {}
}
function loadCfg() {
  try {
    var g = parseFloat(localStorage.getItem('jn_sign_gap'));
    var r = parseFloat(localStorage.getItem('jn_sign_rand'));
    if (!isNaN(g)) gapSec = Math.min(Math.max(g, 0), 60);
    if (!isNaN(r)) randSec = Math.min(Math.max(r, 0), 60);
  } catch (e) {}
  if (gapInput) gapInput.value = gapSec;
  if (randInput) randInput.value = randSec;
}
if (gapInput) gapInput.addEventListener('input', readCfg);
if (randInput) randInput.addEventListener('input', readCfg);
loadCfg();

function waitThenStep() {
  if (stopFlag || idx >= CATS.length) { finish(); return; }
  var ms = Math.round(gapSec * 1000 + (randSec > 0 ? Math.random() * randSec * 1000 : 0));
  if (ms < 80) { setTimeout(step, 80); return; }
  var end = Date.now() + ms;
  function tick() {
    if (stopFlag) { finish(); return; }
    var leftMs = end - Date.now();
    if (leftMs <= 0) { step(); return; }
    el('hint').textContent = '下一个：' + (idx + 1) + ' / ' + CATS.length + '　·　' + (leftMs / 1000).toFixed(1) + ' 秒后开始';
    setTimeout(tick, 100);
  }
  tick();
}

function step() {
  if (stopFlag) { finish(); return; }
  if (idx >= CATS.length) { finish(); return; }
  var c = CATS[idx];
  el('hint').textContent = '正在签到：' + c.name + '（第 ' + (idx + 1) + ' / ' + CATS.length + ' 个）';

  var slowTimer = setTimeout(function () {
    if (running && idx < CATS.length && CATS[idx].name === c.name) {
      el('hint').textContent = '正在签到：' + c.name + '（官方接口较慢，仍在等待返回，没卡住）';
    }
  }, 3500);

  /* resign=1：每个板块都真的向官方发一次，不被本地「今天已签」拦住 */
  fetch('./signin.php?one=' + c.id + '&resign=1', { credentials: 'same-origin' })
    .then(function (r) {
      return r.text().then(function (t) {
        try { return JSON.parse(t); } catch (e) {
          return { ok: false, msg: '服务端返回异常：' + String(t).replace(/\s+/g, ' ').slice(0, 120) };
        }
      });
    })
    .then(function (j) {
      clearTimeout(slowTimer);
      if (j.need_app) {
        addLog(c.name, false, '这个环境没有官方签名库，签不了');
        el('hint').textContent = '网页版签不了：官方接口现在必须原生签名';
        el('sum').textContent = '受限 · 请用 APK 签到';
        el('sum').style.color = '#e0a33a';
        stopFlag = true; finish();
        return;
      }
      if (j.ok) {
        okN++;
        addLog(c.name, true, j.msg + (j.days ? '，连续 ' + j.days + ' 天' : ''));
      } else if (j.already) {
        okN++;
        addLog(c.name, true, '这个板块今天已经签过了');
      } else {
        failN++;
        addLog(c.name, false, j.msg || '签到失败');
      }
      idx++; setProgress(idx);
      el('sum').textContent = '进行中 · 成功 ' + okN + ' · 失败 ' + failN;
      el('sum').style.color = '#9ec7ff';
      waitThenStep();
    })
    .catch(function () {
      clearTimeout(slowTimer);
      failN++; addLog(c.name, false, '连接失败（页面没拿到返回）');
      idx++; setProgress(idx);
      el('sum').textContent = '进行中 · 成功 ' + okN + ' · 失败 ' + failN;
      waitThenStep();
    });
}
function finish() {
  setRunning(false);
  setProgress(idx);
  if (stopFlag) {
    el('hint').textContent = '已手动停止，可再点开始继续剩下的板块';
    el('sum').textContent = '已停止 · 成功 ' + okN + ' · 失败 ' + failN;
    el('sum').style.color = '#e0a33a';
  } else {
    el('hint').textContent = '全部完成，共 ' + CATS.length + ' 个板块';
    el('sum').textContent = '完成 · 成功 ' + okN + ' · 失败 ' + failN;
    el('sum').style.color = failN ? '#e0a33a' : '#38c172';
  }
}
</script>
</body>
</html>
