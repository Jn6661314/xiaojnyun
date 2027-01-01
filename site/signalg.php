<?php
/* 签到请求形状探测：sign 到底该放哪（query / POST 表单体 / 都放），各发一次看官方认哪个。
   只有在 APK 里跑得动（签名桥 127.0.0.1:8130）。 */
require_once __DIR__ . '/jn_core.php';
require_once __DIR__ . '/ui.php';

$run = !empty($_GET['run']);

/* $mode: post_body 官方形状(query 放参数、体放 sign) / post_both / post_all_body / get_query / post_nokey / post_427 */
function jn_alg_try($catId, $mode, $path = '/user/signin/ANDROID/4.2.6')
{
    $t = (string) round(microtime(true) * 1000);
    $sign = jn_native_sign_ok(jn_join_sorted(array('cat_id' => (string) $catId, 'time' => $t)));
    if ($sign === '') return array('sign' => '', 'status' => '-9', 'code' => '', 'msg' => '签名桥不可用');

    $q = jn_pub();
    $q['device_code'] = jn_device();
    $q['_key'] = jn_key();
    $q['cat_id'] = (string) $catId;
    $q['time'] = $t;
    $base = JN_HOST . $path;

    switch ($mode) {
        case 'post_body':
            $r = jn_curl($base . '?' . http_build_query($q), 'sign=' . rawurlencode($sign));
            break;
        case 'post_both':
            $q['sign'] = $sign;
            $r = jn_curl($base . '?' . http_build_query($q), 'sign=' . rawurlencode($sign));
            break;
        case 'post_all_body':
            $q['sign'] = $sign;
            $r = jn_curl($base, http_build_query($q));
            break;
        case 'get_query':
            $q['sign'] = $sign;
            $r = jn_curl($base . '?' . http_build_query($q));
            break;
        case 'post_nokey':
            unset($q['_key']);
            $r = jn_curl($base . '?' . http_build_query($q), 'sign=' . rawurlencode($sign));
            break;
        case 'post_427':
            $r = jn_curl(JN_HOST . '/user/signin/ANDROID/4.2.7?' . http_build_query($q), 'sign=' . rawurlencode($sign));
            break;
        default:
            $r = array('status' => '-1', 'msg' => 'unknown mode');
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
<title>签到形状探测 · 小Jn</title>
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
  <div class="jn-h1">签到形状探测</div>
  <div class="jn-sub">同一个签名，只改 sign 放的位置，看官方认哪种</div>

  <?php if (!jn_logged()): ?>
    <div class="jn-card"><div class="jn-empty">未登录</div><a class="jn-btn block" href="./login.php">去登录</a></div>
  <?php elseif (!jn_can_sign()): ?>
    <div class="jn-card"><div class="jn-empty">这个环境没有官方签名库（网页版），要探测请用 APK 打开本页</div></div>
  <?php else: ?>
    <?php if (!$run): ?>
      <div class="jn-card">
        <div class="jn-note">全发 6 次落在一个板块上，官方每行返回什么原话就记什么。挑一个今天还没签的板块来测更准。</div>
        <a class="jn-btn block" href="./signalg.php?run=1">开始探测</a>
      </div>
    <?php else: ?>
      <?php
      $cats = jn_cats_all();
      $cid = 2;
      foreach ($cats as $k => $v) {
          if (preg_match('/^(3楼|三楼)?活动$/u', trim((string) $v))) continue;
          $cid = (int) $k;
          break;
      }
      $cases = array(
        array('① 官方形状：POST，query 带 cat_id/time，体里 sign', 'post_body'),
        array('② POST，体和 query 都带 sign', 'post_both'),
        array('③ POST，全部参数都塞表单体', 'post_all_body'),
        array('④ GET，sign 在 query（旧做法）', 'get_query'),
        array('⑤ POST 官方形状但不带 _key', 'post_nokey'),
        array('⑥ POST 官方形状走 4.2.7 路径', 'post_427'),
      );
      ?>
      <div class="jn-card tight">
        <div class="jn-card-t">结果（板块 id = <?php echo $cid; ?>）</div>
        <table class="jn-tb">
          <tr><th>形状</th><th>官方返回</th></tr>
          <?php foreach ($cases as $c) {
              $r = jn_alg_try($cid, $c[1]);
              $ok = (isset($r['status']) && $r['status'] == 1);
              $txt = 'status=' . $r['status'] . ($r['code'] !== '' ? ' code=' . $r['code'] : '') . ' ' . $r['msg'];
              ?>
          <tr>
            <td><?php echo htmlspecialchars($c[0], ENT_QUOTES, 'UTF-8'); ?><br><code><?php echo substr(htmlspecialchars($r['sign'], ENT_QUOTES, 'UTF-8'), 0, 24); ?></code></td>
            <td class="<?php echo $ok ? 'jn-ok' : 'jn-bad'; ?>"><?php echo htmlspecialchars($txt, ENT_QUOTES, 'UTF-8'); ?></td>
          </tr>
          <?php } ?>
        </table>
        <div class="jn-note" style="margin-top:10px">① 直接就是 v2.6.8 里签到用的形状，它回 status=1 说明已经能签了；只有 ②③ 能过就把对应的形态写死进 jn_signin。</div>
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
