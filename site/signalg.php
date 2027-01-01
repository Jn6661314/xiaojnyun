<?php
/* 签名方式探测：把 md5(盐) / 原生 so 几种可能的签名各真发一次，看官方受理哪个，
   受理哪个就自动锁定（写进 data/signmode.json），签到以后直接用那一套。 */
require_once __DIR__ . '/jn_core.php';
require_once __DIR__ . '/ui.php';

$run = !empty($_GET['run']);
$catId = isset($_GET['cid']) ? (int) $_GET['cid'] : 0;
if (!empty($_GET['clear'])) {
    @unlink(jn_signmode_file());
    header('Location: signalg.php');
    exit;
}
$locked = jn_signmode_get();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<meta name="theme-color" content="#0a0d11">
<title>签名方式探测 · 小Jn</title>
<?php echo jn_ui_css(); ?>
<style>
.jn-tb{width:100%;border-collapse:collapse;font-size:12.5px;margin-top:8px}
.jn-tb th,.jn-tb td{border-bottom:1px solid #1e2a36;padding:7px 6px;text-align:left;vertical-align:top;word-break:break-all}
.jn-tb th{color:#8fa6bd;font-weight:500;font-size:12px}
.jn-ok{color:#5cd08a}.jn-bad{color:#e08a8a}
code{font-size:11.5px;color:#9ec7ff;word-break:break-all}
</style>
</head>
<body>
<div class="jn-wrap">
  <div class="jn-h1">签名方式探测</div>
  <div class="jn-sub">几种可能的 sign 各发一次，哪个被受理就锁定哪个</div>

  <?php if (!jn_logged()): ?>
    <div class="jn-card"><div class="jn-empty">未登录</div><a class="jn-btn block" href="./login.php">去登录</a></div>
  <?php else: ?>
    <?php
    if ($catId <= 0) {
        $cats = jn_cats_all();
        foreach ($cats as $k => $v) {
            $catId = (int) $k;
            break;
        }
    }
    ?>
    <?php if (!$run): ?>
      <div class="jn-card">
        <div class="jn-note">当前锁定的签名方式：<b><?php echo $locked !== '' ? htmlspecialchars($locked, ENT_QUOTES, 'UTF-8') : '未锁定（签到时会自己挨个试）'; ?></b></div>
        <div class="jn-note">探测会真发 <?php echo count(jn_sign_modes()); ?> 次请求，全部落在板块 id = <?php echo $catId; ?> 上。今天已经签过的号，被受理时也会回「已签到」，同样能说明这套签名能用。</div>
        <div class="jn-row">
          <a class="jn-btn" href="./signalg.php?run=1&cid=<?php echo $catId; ?>">开始探测</a>
          <?php if ($locked !== ''): ?><a class="jn-btn ghost" href="./signalg.php?clear=1">清掉锁定</a><?php endif; ?>
        </div>
      </div>
    <?php else: ?>
      <div class="jn-card tight">
        <div class="jn-card-t">结果（板块 id = <?php echo $catId; ?>）</div>
        <table class="jn-tb">
          <tr><th>签名方式</th><th>sign</th><th>官方返回</th></tr>
          <?php
          $hit = '';
          foreach (jn_sign_modes() as $m) {
              $t = $m['unit'] === 's' ? (string) time() : (string) round(microtime(true) * 1000);
              $sign = jn_sign_calc($m, jn_join_sorted(array('cat_id' => (string) $catId, 'time' => $t)));
              if ($sign === '') {
                  echo '<tr><td>' . htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8') . '</td><td colspan="2" class="jn-bad">算不出来（原生库不在）</td></tr>';
                  continue;
              }
              $r = jn_signin_send($catId, $t, $sign);
              $ok = jn_signin_ok_resp($r);
              if ($ok && $hit === '') {
                  $hit = $m['id'];
                  jn_signmode_set($m['id']);
              }
              $txt = 'status=' . (isset($r['status']) ? $r['status'] : '?') . (isset($r['code']) ? ' code=' . $r['code'] : '') . ' ' . (isset($r['msg']) ? $r['msg'] : '');
              echo '<tr><td>' . htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8') . '</td>'
                  . '<td><code>' . substr(htmlspecialchars($sign, ENT_QUOTES, 'UTF-8'), 0, 20) . '</code></td>'
                  . '<td class="' . ($ok ? 'jn-ok' : 'jn-bad') . '">' . htmlspecialchars($txt, ENT_QUOTES, 'UTF-8') . '</td></tr>';
          }
          ?>
        </table>
        <div class="jn-note" style="margin-top:10px">
          <?php if ($hit !== ''): ?>
            已锁定 <b><?php echo htmlspecialchars($hit, ENT_QUOTES, 'UTF-8'); ?></b>，回签到页点「开始签到」即可按板块逐个签。
          <?php else: ?>
            全都没被受理。把这一页截图发我，我按官方返回的原话再改。
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <div class="jn-row" style="margin-top:14px">
      <a class="jn-btn ghost sm" href="./signin.php">返回签到</a>
      <a class="jn-btn ghost sm" href="./tool.php">返回面板</a>
    </div>
  <?php endif; ?>
</div>
</body>
</html>
