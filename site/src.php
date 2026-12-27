<?php require_once __DIR__ . '/jn_core.php'; ?>
<?php require_once __DIR__ . '/ui.php'; ?>
<?php $repo = 'https://github.com/Jn6661314/xiaojnyun'; ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<meta name="theme-color" content="#0a0d11">
<title>源码 · 小Jn</title>
<?php echo jn_ui_css(); ?>
</head>
<body>
<div class="jn-wrap">
  <h1 class="jn-h1">源码</h1>
  <div class="jn-sub">本项目的全部代码都在这个仓库</div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('doc', 17); ?>仓库地址</div>
    <div class="jn-kv"><span>GitHub</span><b>Jn6661314/xiaojnyun</b></div>
    <div class="jn-row" style="margin-top:14px">
      <a class="jn-btn" href="<?php echo $repo; ?>" target="_blank" rel="noopener">打开仓库</a>
      <button class="jn-btn ghost" type="button" onclick="cpRepo(this)">复制地址</button>
    </div>
  </div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('shield', 17); ?>说明</div>
    <div class="jn-note">
      这里放的是云端版 + 三楼的融合源码，PHP 页面 + 统一 UI 层（jn_core.php / ui.php）。<br>
      APK 是内置 PHP 服务器 + WebView 的壳，打包脚本和网页部署包也在仓库里。<br>
      只有 README 和发布包时说明源码还在陆续上传，下载 APK 可以直接用发布页。
    </div>
  </div>

  <div class="jn-row" style="margin:14px 0 28px">
    <a class="jn-btn ghost" href="./tool.php" style="flex:1">返回面板</a>
  </div>
</div>
<script>
function cpRepo(btn){
  var t = '<?php echo $repo; ?>';
  function done(ok){ btn.textContent = ok ? '已复制' : '复制失败'; setTimeout(function(){ btn.textContent='复制地址'; }, 1200); }
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(t).then(function(){ done(true); }, function(){ done(false); });
  } else { done(false); }
}
</script>
</body>
</html>
