<?php
/* 签到签名算法探测：把几种可能的签名串都真发一次给官方，看哪条被受理。
   只有在 APK 里跑得动（签名桥 127.0.0.1:8130）。 */
require_once __DIR__ . '/jn_core.php';
require_once __DIR__ . '/ui.php';

$run = !empty($_GET['run']);

function jn_alg_try($catId, $extra, $path, $method = 'GET', $timeMode = 'ms')
{
    $t = $timeMode === 's' ? (string) time() : (string) round(microtime(true) * 1000);
    $map = array('cat_id' => (string) $catId, 'time' => $t);
    if (is_array($extra)) $map = array_merge($map, $extra);
    $sign = jn_native_sign_ok(jn_join_sorted($map));
    if ($sign === '') return array('sign' => '', 'status' => '-9', 'msg' => '签名桥不可用');
    $p = jn_pub();
    $p['device_code'] = jn_device();
    $p['_key'] = jn_key();
    foreach ($map as $k => $v) $p[$k] = $v;
    $p['sign'] = $sign;
    $url = JN_HOST . $path;
    if ($method === 'POST') {
        $r = jn_curl($url . '?' . http_build_query($p), $p);
    } else {
        $r = jn_curl($url . '?' . http_build_query($p));
    }
    return array(
        'sign' => $sign,
        'status' => isset($r['status']) ? $r['status'] : '?',
        'code' => isset($r['code']) ? $r['code'] : '',
        'msg' => isset($r['msg']) ? (string) $r['msg'] : '',
    );
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<meta name="theme-color" content="#0a0d11">
<title>签到算法探测 · 小Jn</title>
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
  <div class="jn-h1">签到算法探测</div>
  <div class="jn-sub">把几种可能的签名串各发一次给官方 /user/signin，看哪条能过</div>

  <?php if (!jn_logged()): ?>
    <div class="jn-card"><div class="jn-empty">未登录</div><a class="jn-btn block" href="./login.php">去登录</a></div>
  <?php elseif (!jn_can_sign()): ?>
    <div class="jn-card"><div class="jn-empty">这个环境没有官方签名库（网页版），要探测请用 APK 打开本页</div></div>
  <?php else: ?>
    <?php if (!$run): ?>
      <div class="jn-card">
        <div class="jn-note">这一页会真发 8 次签到请求（每次一个候选算法），官方返回什么原话就记什么。已签过的号可能全被判「已签」，建议换一个今天还没签的号来探测。</div>
        <a class="jn-btn block" href="./signalg.php?run=1">开始探测</a>
      </div>
    <?php else: ?>
      <?php
      $cats = jn_cats_all();
      $cid = 2;
      foreach ($cats as $k => $v) {
          if (preg_match('/^(3楼|三楼)?活动$/u', trim((string)$v))) continue;
          $cid = (int) $k; break;
      }
      $dev = '[' . jn_device() . ']';
      $cases = array(
        array('① cat_id+time（当前实现，毫秒）', array(), '/user/signin/ANDROID/4.2.6', 'GET', 'ms'),
        array('② cat_id+time（秒）', array(), '/user/signin/ANDROID/4.2.6', 'GET', 's'),
        array('③ cat_id+time+_key', array('_key' => jn_key()), '/user/signin/ANDROID/4.2.6', 'GET', 'ms'),
        array('④ cat_id+time+device_code', array('device_code' => $dev), '/user/signin/ANDROID/4.2.6', 'GET', 'ms'),
        array('⑤ cat_id+time+user_id', array('user_id' => (string) jn_uid()), '/user/signin/ANDROID/4.2.6', 'GET', 'ms'),
        array('⑥ cat_id+time+platform+gkey+app_version', array('platform' => '2', 'gkey' => '000000', 'app_version' => '4.4.1.8'), '/user/signin/ANDROID/4.2.6', 'GET', 'ms'),
        array('⑦ cat_id+time（POST 提交）', array(), '/user/signin/ANDROID/4.2.6', 'POST', 'ms'),
        array('⑧ cat_id+time 走 4.5.0 路径', array(), '/user/signin/ANDROID/4.5.0', 'GET', 'ms'),
      );
      ?>
      <div class="jn-card tight">
        <div class="jn-card-t">结果（板块 id = <?php echo $cid; ?>）</div>
        <table class="jn-tb">
          <tr><th>候选</th><th>官方返回</th></tr>
          <?php foreach ($cases as $c) {
              $r = jn_alg_try($cid, $c[1], $c[2], $c[3], $c[4]);
              $ok = (isset($r['status']) && $r['status'] == 1);
              $txt = 'status=' . $r['status'] . (isset($r['code']) && $r['code'] !== '' ? ' code=' . $r['code'] : '') . ' ' . $r['msg'];
              ?>
          <tr>
            <td><?php echo htmlspecialchars($c[0], ENT_QUOTES, 'UTF-8'); ?><br><code><?php echo substr(htmlspecialchars($r['sign'], ENT_QUOTES, 'UTF-8'), 0, 24); ?></code></td>
            <td class="<?php echo $ok ? 'jn-ok' : 'jn-bad'; ?>"><?php echo htmlspecialchars($txt, ENT_QUOTES, 'UTF-8'); ?></td>
          </tr>
          <?php } ?>
        </table>
        <div class="jn-note" style="margin-top:10px">哪一行回 status=1 或「已签到」以外的成功语，那一行就是官方现在认的算法；全绿说明签名本身没问题、是别的参数在挡。</div>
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
