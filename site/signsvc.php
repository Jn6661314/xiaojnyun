<?php
require_once __DIR__ . '/jn_core.php';
require_once __DIR__ . '/ui.php';

$ready = jn_native_ready();
$sample = 'device_code[d]test-key13800000000title测试detail正文images';
$native = $ready ? jn_native_sign($sample) : '';
$staticSign = jn_sign(array('device_code' => '[d]test'));
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<meta name="theme-color" content="#0a0d11">
<title>签名桥诊断 · 小Jn</title>
<?php echo jn_ui_css(); ?>
</head>
<body>
<div class="jn-wrap">
  <h1 class="jn-h1">签名桥诊断</h1>
  <div class="jn-sub">发帖接口要求官方原生签名，这里检查 APK 内的 libhuluxia-lib.so 是否已经跑起来</div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('spark', 16); ?>bridge 状态</div>
    <div class="jn-alert <?php echo $ready ? 'ok' : 'err'; ?>">
      <?php echo $ready ? '已连接 127.0.0.1:8130，原生签名可用' : '连不上 127.0.0.1:8130 —— 网页版没有原生库，只有装 APK 才有'; ?>
    </div>
    <div class="jn-sub" style="margin-top:8px">待签串：<code style="word-break:break-all"><?php echo htmlspecialchars($sample, ENT_QUOTES, 'UTF-8'); ?></code></div>
    <div class="jn-row" style="margin-top:10px">
      <div style="flex:1"><div class="jn-sub">原生 ffb</div><div style="font-size:13px;word-break:break-all"><?php echo $native !== '' ? htmlspecialchars($native, ENT_QUOTES, 'UTF-8') : '—'; ?></div></div>
      <div style="flex:1"><div class="jn-sub">静态 md5（仅参考）</div><div style="font-size:13px;word-break:break-all"><?php echo htmlspecialchars($staticSign, ENT_QUOTES, 'UTF-8'); ?></div></div>
    </div>
  </div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('doc', 16); ?>下一步</div>
    <div class="jn-row" style="gap:8px">
      <a class="jn-btn sm block" href="./newpost.php">去发帖</a>
      <a class="jn-btn ghost sm block" href="./upload.php">上传图片</a>
    </div>
  </div>
</div>
</body>
</html>
