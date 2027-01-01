<?php
/* 多账号一键签到：每个账号用本地密码重新登录拿新令牌，再把全部板块逐个签一遍。 */
require_once __DIR__ . '/jn_core.php';
require_once __DIR__ . '/ui.php';

$accs = jn_acc_all();

/* 单个账号执行（前端一个个调，避免一次请求跑太久被系统掐掉） */
if (isset($_GET['acc'])) {
    @ini_set('display_errors', '0');
    error_reporting(0);
    while (ob_get_level() > 0) { @ob_end_clean(); }
    @set_time_limit(0);
    @ignore_user_abort(true);
    ob_start();
    $out = array('ok' => 0, 'msg' => '未知错误');
    try {
        $i = (int)$_GET['acc'];
        if (!isset($accs[$i])) throw new Exception('账号不存在');
        $r = jn_multi_sign_acc($accs[$i]);
        if (!empty($r['err'])) {
            $out = array('ok' => 0, 'msg' => $r['err'], 'account' => $r['account'], 'nick' => $r['nick']);
        } else {
            $out = array(
                'ok' => 1, 'account' => $r['account'], 'nick' => $r['nick'],
                'board_ok' => $r['ok'], 'board_fail' => $r['fail'], 'exp' => $r['exp'],
                'bad' => isset($r['bad']) ? $r['bad'] : array(),
                'msg' => '成功 ' . $r['ok'] . ' 个板块，失败 ' . $r['fail'] . ' 个，+ ' . $r['exp'] . ' 经验',
            );
        }
    } catch (Throwable $e) {
        $out = array('ok' => 0, 'msg' => '出错：' . $e->getMessage());
    }
    while (ob_get_level() > 0) { @ob_end_clean(); }
    if (!headers_sent()) header('Content-Type: application/json; charset=utf-8');
    echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$cats = jn_cats_all();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<meta name="theme-color" content="#0a0d11">
<title>多账号签到 · 小Jn</title>
<?php echo jn_ui_css(); ?>
<style>
.jn-acc-row{display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid #1b242f}
.jn-acc-row:last-child{border-bottom:0}
.jn-acc-nick{flex:1;font-size:14px}
.jn-acc-sub{font-size:11.5px;color:#6f8296}
.jn-log{margin:0;padding:0;list-style:none;font-size:12.5px}
.jn-log li{padding:7px 0;border-bottom:1px solid #16202b;display:flex;gap:8px}
.jn-log li:last-child{border-bottom:0}
.jn-log .st{flex:0 0 auto;font-size:11px;padding:1px 6px;border-radius:4px}
.jn-log .st.ok{background:#153a28;color:#5cd08a}
.jn-log .st.bad{background:#3a1f1f;color:#e08a8a}
</style>
</head>
<body>
<div class="jn-wrap">
  <div class="jn-h1">多账号签到</div>
  <div class="jn-sub">每个账号单独登录一次，再把 <?php echo count($cats); ?> 个板块逐个签过去</div>

  <?php if (!$accs): ?>
    <div class="jn-card"><div class="jn-empty">账号池是空的</div><a class="jn-btn block" href="./accounts.php">去添加账号</a></div>
  <?php else: ?>
    <div class="jn-card">
      <div class="jn-card-t">账号池 <span class="jn-tag"><?php echo count($accs); ?> 个</span></div>
      <?php foreach ($accs as $i => $a): ?>
        <div class="jn-acc-row">
          <div class="jn-acc-nick">
            <?php echo htmlspecialchars($a['nick'] !== '' ? $a['nick'] : $a['account'], ENT_QUOTES, 'UTF-8'); ?>
            <div class="jn-acc-sub"><?php echo htmlspecialchars($a['account'], ENT_QUOTES, 'UTF-8'); ?> · uid <?php echo htmlspecialchars(isset($a['uid']) ? $a['uid'] : '-', ENT_QUOTES, 'UTF-8'); ?></div>
          </div>
        </div>
      <?php endforeach; ?>
      <div class="jn-row" style="margin-top:12px">
        <button class="jn-btn" id="go" type="button">全部账号一键签</button>
        <button class="jn-btn ghost" id="stop" type="button" disabled>停止</button>
      </div>
    </div>

    <div class="jn-card">
      <div class="jn-card-t">结果 <span class="jn-tag" id="sum">还没开始</span></div>
      <ul class="jn-log" id="log"><li class="jn-empty">点上面的按钮开始，一个账号一个账号地签</li></ul>
    </div>
  <?php endif; ?>

  <div class="jn-row" style="margin-top:14px">
    <a class="jn-btn ghost sm" href="./signin.php">单账号签到</a>
    <a class="jn-btn ghost sm" href="./tool.php">返回面板</a>
  </div>
</div>
<script>
var ACCS = <?php echo json_encode(array_values(array_map(function ($a) {
    return array('account' => $a['account'], 'nick' => $a['nick'] !== '' ? $a['nick'] : $a['account']);
}, $accs)), JSON_UNESCAPED_UNICODE); ?>;
var running = false, stopFlag = false;

function el(id) { return document.getElementById(id); }
function makeLine(name) {
    var li = document.createElement('li');
    var st = document.createElement('span');
    st.className = 'st'; st.textContent = '进行中';
    var sp = document.createElement('span');
    sp.innerHTML = '<b>' + name + '</b> · 登录中…';
    li.appendChild(st); li.appendChild(sp);
    el('log').appendChild(li);
    el('log').scrollTop = el('log').scrollHeight;
    return li;
}

function runOne(i) {
    return fetch('./multisign.php?acc=' + i, { credentials: 'same-origin' })
        .then(function (r) { return r.text(); })
        .then(function (t) {
            try { return JSON.parse(t); }
            catch (e) { return { ok: 0, msg: '服务端返回异常：' + String(t).replace(/\s+/g, ' ').slice(0, 100) }; }
        })
        .catch(function () { return { ok: 0, msg: '请求失败，没拿到返回' }; });
}

function runAll() {
    if (running) return;
    running = true; stopFlag = false;
    el('go').disabled = true; el('stop').disabled = false;
    el('log').innerHTML = '';
    var totalOk = 0, totalFail = 0, totalExp = 0, idx = 0;

    function next() {
        if (stopFlag || idx >= ACCS.length) {
            el('sum').textContent = '完成 · ' + totalOk + ' 成功 / ' + totalFail + ' 失败 · 经验 +' + totalExp;
            el('sum').style.color = '#9ec7ff';
            el('go').disabled = false; el('stop').disabled = true;
            running = false;
            return;
        }
        var a = ACCS[idx];
        var li = makeLine(a.nick);
        el('sum').textContent = '进行中 ' + (idx + 1) + '/' + ACCS.length;
        runOne(idx).then(function (j) {
            totalOk += (j.board_ok || 0); totalFail += (j.board_fail || 0); totalExp += (j.exp || 0);
            var st = li.querySelector('.st');
            st.className = 'st ' + (j.ok ? 'ok' : 'bad');
            st.textContent = j.ok ? '成功' : '失败';
            var extra = (j.bad && j.bad.length) ? '（' + j.bad.join('；') + '）' : '';
            li.querySelector('span:last-child').innerHTML = '<b>' + a.nick + '</b> · ' + (j.msg || '') + extra;
            el('sum').textContent = '进行中 · 成功板块 ' + totalOk + ' · 失败 ' + totalFail + ' · 经验 +' + totalExp;
            idx++;
            next();
        });
    }
    next();
}

if (el('go')) {
    el('go').addEventListener('click', runAll);
    el('stop').addEventListener('click', function () { stopFlag = true; el('stop').disabled = true; });
}
</script>
</body>
</html>
