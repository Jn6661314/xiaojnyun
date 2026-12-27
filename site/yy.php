<?php require_once __DIR__ . '/jn_core.php'; ?>
<?php require_once __DIR__ . '/ui.php'; ?>
<?php
$cat = isset($_GET['c']) ? preg_replace('/[^a-z]/', '', (string)$_GET['c']) : 'k';
if ($cat === '') $cat = 'k';
$cats = array('k' => '日常', 'd' => '文学', 'i' => '诗词', 'a' => '动画', 'x' => '搞笑');

$line = '';
$src = '本地语料';
$r = jn_fetch('https://v1.hitokoto.cn/?c=' . $cat . '&encode=json', null, true);
if (is_string($r) && $r !== '') {
    $j = json_decode($r, true);
    if (isset($j['hitokoto']) && trim((string)$j['hitokoto']) !== '') {
        $line = trim((string)$j['hitokoto']);
        $from = isset($j['from']) ? trim((string)$j['from']) : '';
        $who  = isset($j['from_who']) ? trim((string)$j['from_who']) : '';
        $src = $from !== '' ? ($who !== '' ? $who . '·' . $from : $from) : '一言接口';
    }
}
if ($line === '') {
    $pool = jn_lines_local();
    shuffle($pool);
    $line = $pool[0];
    $src = '内置语料';
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<meta name="theme-color" content="#0a0d11">
<title>一言 · 小Jn</title>
<?php echo jn_ui_css(); ?>
<style>
.yy-quote{margin:18px 0 0;font-size:19px;line-height:1.85;color:#eef4fb;font-weight:600;letter-spacing:.2px}
.yy-src{margin-top:12px;font-size:12.5px;color:#7f8d9d}
.yy-tabs{display:flex;gap:8px;flex-wrap:wrap;margin-top:4px}
.yy-tab{padding:6px 13px;border-radius:20px;background:#131c26;border:1px solid #24313d;color:#9fb0c4;text-decoration:none;font-size:13px}
.yy-tab.on{background:linear-gradient(180deg,#3d84ea,#2b63bd);border-color:transparent;color:#fff;font-weight:600}
</style>
</head>
<body>
<div class="jn-wrap">

  <h1 class="jn-h1">一言</h1>
  <div class="jn-sub">随机一句，换换心情</div>

  <div class="jn-card">
    <div class="yy-tabs">
      <?php foreach ($cats as $k => $v): ?>
        <a class="yy-tab<?php echo $k === $cat ? ' on' : ''; ?>" href="./yy.php?c=<?php echo $k; ?>"><?php echo $v; ?></a>
      <?php endforeach; ?>
    </div>
    <div class="yy-quote" id="q" data-t="<?php echo htmlspecialchars($line, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($line, ENT_QUOTES, 'UTF-8'); ?></div>
    <div class="yy-src">—— <?php echo htmlspecialchars($src, ENT_QUOTES, 'UTF-8'); ?></div>
    <div class="jn-row" style="margin-top:16px">
      <a class="jn-btn" href="./yy.php?c=<?php echo $cat; ?>&r=1" style="flex:1">换一句</a>
      <button class="jn-btn ghost" type="button" onclick="cpLine(this)">复制</button>
    </div>
  </div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('spark', 17); ?>想发帖？</div>
    <div class="jn-sub" style="margin:0 0 10px">用「AI 写内容」生成更像真人写的日常，再粘到发帖框</div>
    <div class="jn-row">
      <a class="jn-btn sm ghost" href="./ai.php">AI 写内容</a>
      <a class="jn-btn sm ghost" href="./water.php">水帖面板</a>
      <a class="jn-btn sm ghost" href="./community.php">社区</a>
    </div>
  </div>

  <div class="jn-row" style="margin:14px 0 28px">
    <a class="jn-btn ghost" href="./tool.php" style="flex:1">返回面板</a>
  </div>
</div>
<script>
function cpLine(btn){
  var t = document.getElementById('q').getAttribute('data-t') || '';
  function done(ok){ btn.textContent = ok ? '已复制' : '复制失败'; setTimeout(function(){ btn.textContent='复制'; }, 1200); }
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(t).then(function(){ done(true); }, function(){ fb(); });
  } else { fb(); }
  function fb(){ try { var ta=document.createElement('textarea'); ta.value=t; ta.style.position='fixed'; ta.style.opacity='0';
    document.body.appendChild(ta); ta.select(); var ok=document.execCommand('copy'); document.body.removeChild(ta); done(ok); } catch(e){ done(false); } }
}
</script>
</body>
</html>
