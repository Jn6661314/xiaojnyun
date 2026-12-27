<?php
/**
 * 水帖格式页公共实现（st1~st4）
 * 页面只负责：显示登录状态 / 按格式生成可复制的文案 / 上传图片
 * 发帖（post/create）需要原生签名：APK 内由 libhuluxia-lib.so 计算，这里只生成文案，去 newpost.php 发布
 */
require_once __DIR__ . '/jn_core.php';
require_once __DIR__ . '/ui.php';

$ST_NO = isset($ST_NO) ? (int)$ST_NO : 1;
$ST_META = array(
    1 => array('短句水帖', '一句话，最像随手发的'),
    2 => array('带表情', '加表情和换行，像手机随手打'),
    3 => array('长段落', '多行描述，像日记'),
    4 => array('问答体', '抛个问题引回复'),
);
$meta = isset($ST_META[$ST_NO]) ? $ST_META[$ST_NO] : $ST_META[1];

$logged = jn_logged();
$nick   = jn_name();
$uid    = jn_uid();
$lines  = array();
$done   = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['act']) && $_POST['act'] === 'gen') {
    $done = true;
    $n = isset($_POST['n']) ? max(1, min(20, (int)$_POST['n'])) : 5;
    $r = jn_gen_lines($n, '日常');
    $raw = isset($r['lines']) ? $r['lines'] : array();
    foreach ($raw as $i => $t) {
        $t = trim((string)$t);
        if ($t === '') continue;
        if ($ST_NO === 1) {
            $t = mb_substr($t, 0, 40, 'UTF-8');
        } elseif ($ST_NO === 2) {
            $em = array('😂', '😅', '🤣', '🙃', '👀', '😭', '✨', '🍚');
            $t = $t . ' ' . $em[$i % count($em)];
        } elseif ($ST_NO === 3) {
            $t = $t . "\n\n" . $t;
        } else {
            $t = $t . "\n—— 你们平时也这样吗？";
        }
        $lines[] = $t;
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<meta name="theme-color" content="#0a0d11">
<title><?php echo $meta[0]; ?> · 小Jn</title>
<?php echo jn_ui_css(); ?>
<style>
.st-out{list-style:none;padding:0;margin:0}
.st-out li{display:flex;gap:10px;align-items:flex-start;padding:11px 0;border-bottom:1px solid #1b2530}
.st-out li:last-child{border-bottom:0}
.st-out .tt{flex:1;font-size:14px;line-height:1.65;color:#e2e9f2;white-space:pre-wrap}
</style>
</head>
<body>
<div class="jn-wrap">

  <h1 class="jn-h1"><?php echo $meta[0]; ?></h1>
  <div class="jn-sub"><?php echo $meta[1]; ?></div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('account', 16); ?>当前登录态</div>
    <?php if ($logged): ?>
      <div class="jn-alert ok">已登录：<b><?php echo htmlspecialchars($nick !== '' ? $nick : '小Jn', ENT_QUOTES, 'UTF-8'); ?></b>（UID <?php echo htmlspecialchars($uid, ENT_QUOTES, 'UTF-8'); ?>）</div>
    <?php else: ?>
      <div class="jn-alert err">还没登录，先 <a href="./login.php?force=1">去登录</a>，登录后回这个页面就能用。</div>
    <?php endif; ?>
  </div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('spark', 16); ?>生成<?php echo $meta[0]; ?><span class="jn-tag">逐条复制</span></div>
    <form method="post">
      <input type="hidden" name="act" value="gen">
      <div class="jn-row" style="gap:10px;align-items:center">
        <label style="font-size:13px;color:var(--tx2)">条数</label>
        <select name="n" class="jn-field" style="flex:1;background:#0d141c;border:1px solid #24303c;border-radius:10px;color:#e7edf5;padding:9px">
          <?php foreach (array(3, 5, 8, 10) as $v): ?>
            <option value="<?php echo $v; ?>"<?php echo (isset($_POST['n']) && (int)$_POST['n'] === $v) ? ' selected' : ''; ?>><?php echo $v; ?> 条</option>
          <?php endforeach; ?>
        </select>
        <button class="jn-btn" type="submit">生成</button>
      </div>
    </form>
    <?php if ($done && !$lines): ?>
      <?php echo jn_alert('这次没生成出来，稍等再点一次，或去「批量水帖」用 AI 生成。', 'err'); ?>
    <?php endif; ?>
    <?php if ($lines): ?>
      <ul class="st-out" style="margin-top:8px">
        <?php foreach ($lines as $t): ?>
          <li>
            <div class="tt"><?php echo htmlspecialchars($t, ENT_QUOTES, 'UTF-8'); ?></div>
            <button class="jn-btn sm ghost" type="button"
              onclick="jnCopy(this)">复制</button>
            <textarea style="display:none"><?php echo htmlspecialchars($t, ENT_QUOTES, 'UTF-8'); ?></textarea>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('doc', 16); ?>配图 / 发布</div>
    <div class="jn-row" style="gap:8px">
      <a class="jn-btn ghost sm block" href="./upload.php">上传图片拿链接</a>
      <a class="jn-btn ghost sm block" href="./water.php">图文帖编辑器</a>
    </div>
    <div class="jn-sub" style="margin-top:9px;font-size:12.2px">发帖接口（<code>post/create</code>）需要官方原生签名：APK 内已接好，复制文案后去 <a href="./newpost.php"><b>发帖</b></a> 页粘贴图片 key 就能直接发布；纯网页版才需要手动去 App 里发。</div>
  </div>
</div>
<script>
function jnCopy(btn){
  var li = btn.closest('li');
  var ta = li.querySelector('textarea');
  var txt = ta ? ta.value : '';
  if (navigator.clipboard) navigator.clipboard.writeText(txt).then(function(){ btn.textContent = '已复制'; setTimeout(function(){ btn.textContent = '复制'; }, 1200); });
  else { ta.style.display = 'block'; ta.select(); document.execCommand('copy'); ta.style.display = 'none'; btn.textContent = '已复制'; setTimeout(function(){ btn.textContent = '复制'; }, 1200); }
}
</script>
</body>
</html>
