<?php
require_once __DIR__ . '/jn_core.php';
require_once __DIR__ . '/ui.php';

$ready  = jn_native_ready();
$logged = jn_logged();
$cats   = function_exists('jn_cats_all') ? jn_cats_all() : array();
/* 默认发到「泳池」的日常帖，不再默认选软件区（之前默认 43 软件，容易把工具推广帖发出去被判违规） */
$defCat = 0;
foreach ($cats as $cid => $cname) { if (trim((string)$cname) === '泳池') { $defCat = (int)$cid; break; } }
if ($defCat <= 0) $defCat = 2;
$result = null;
$ok     = false;
$newPid = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['act']) && $_POST['act'] === 'post') {
    $title  = trim((string)(isset($_POST['title']) ? $_POST['title'] : ''));
    $detail = trim((string)(isset($_POST['detail']) ? $_POST['detail'] : ''));
    $images = trim((string)(isset($_POST['images']) ? $_POST['images'] : ''));
    $catId  = (int)(isset($_POST['cat_id']) ? $_POST['cat_id'] : 0);
    $tagId  = (int)(isset($_POST['tag_id']) ? $_POST['tag_id'] : 0);
    if ($title === '' || $detail === '') {
        $result = array('status' => '-1', 'msg' => '标题和正文都要填');
    } else {
        $result = jn_post_create($title, $detail, $images, $catId, $tagId);
        $ok = isset($result['status']) && $result['status'] == 1;
        if ($ok) $newPid = trim((string)(isset($result['_post_id']) ? $result['_post_id'] : ''));
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<meta name="theme-color" content="#0a0d11">
<title>发帖 · 小Jn</title>
<?php echo jn_ui_css(); ?>
<style>
.np-in{width:100%;box-sizing:border-box;background:#0d141c;border:1px solid #24303c;border-radius:10px;color:#e7edf5;padding:10px 12px;font-size:14px;font-family:inherit}
.np-in:focus{outline:0;border-color:#2f6fe0}
.np-lab{font-size:12.5px;color:var(--tx2);margin:10px 0 5px}
.np-res{font-size:12.5px;white-space:pre-wrap;word-break:break-all;background:#0b1118;border:1px solid #1c2632;border-radius:10px;padding:10px;color:#b9c7d8}
</style>
</head>
<body>
<div class="jn-wrap">
  <h1 class="jn-h1">发帖</h1>
  <div class="jn-sub">用的是官方原生签名（APK 内可用），发完直接出现在葫芦侠里</div>

  <div class="jn-card" style="padding:12px 14px">
    <?php if (!$ready): ?>
      <div class="jn-alert err" style="margin:0">签名桥没起来：发帖要用 APK 里的原生签名库，纯网页版用不了这个页面（装 APK 后再来）</div>
    <?php elseif (!$logged): ?>
      <div class="jn-alert err" style="margin:0">还没登录，先 <a href="./login.php?force=1">去登录</a></div>
    <?php else: ?>
      <div class="jn-alert ok" style="margin:0">已登录 <?php echo htmlspecialchars(jn_name(), ENT_QUOTES, 'UTF-8'); ?> · 签名桥正常</div>
    <?php endif; ?>
  </div>

  <?php if ($result !== null): ?>
    <?php echo jn_alert($ok ? ('发帖成功 · 帖子 ID ' . ($newPid !== '' ? $newPid : '接口没返回')) : ('发帖失败：' . (isset($result['msg']) ? $result['msg'] : '未知') . (isset($result['code']) ? '（code ' . $result['code'] . '）' : '')), $ok ? 'ok' : 'err'); ?>
    <?php if ($ok && $newPid !== ''): ?>
      <div class="jn-card">
        <a class="jn-btn block" id="goPost" href="./post.php?post_id=<?php echo htmlspecialchars($newPid, ENT_QUOTES, 'UTF-8'); ?>">一键打开刚发的帖子</a>
        <div class="jn-note" style="margin-top:8px">一秒后自动跳过去，没跳就点上面的按钮</div>
      </div>
    <?php elseif ($ok): ?>
      <div class="jn-card"><div class="jn-note">帖子已经发出去了，但这个版本的接口没回帖子 ID。去<a href="./mpost.php">我的帖子</a>里看，第一条就是。</div></div>
    <?php endif; ?>
    <div class="jn-card"><div class="np-res"><?php echo htmlspecialchars(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), ENT_QUOTES, 'UTF-8'); ?></div></div>
    <?php if ($ok && $newPid !== ''): ?>
      <script>setTimeout(function(){ location.replace('./post.php?post_id=<?php echo urlencode($newPid); ?>'); }, 900);</script>
    <?php endif; ?>
  <?php endif; ?>

  <form method="post" class="jn-card">
    <input type="hidden" name="act" value="post">
    <div class="np-lab">标题</div>
    <input class="np-in" name="title" maxlength="60" placeholder="标题，60 字以内">
    <div class="np-lab">正文</div>
    <textarea class="np-in" name="detail" rows="6" placeholder="想说的话…"></textarea>
    <div class="np-lab">图片 key（逗号分隔，可留空；在「上传图片」页拿到）</div>
    <input class="np-in" name="images" placeholder="g4/M00/xx/xxx.png,g4/M00/yy/yyy.png">
    <div class="jn-row" style="gap:10px;margin-top:10px">
      <div style="flex:1">
        <div class="np-lab" style="margin-top:0">板块</div>
        <select class="np-in" name="cat_id">
          <?php foreach ($cats as $cid => $cname): ?>
            <option value="<?php echo (int)$cid; ?>"<?php echo (int)$cid === $defCat ? ' selected' : ''; ?>><?php echo htmlspecialchars($cname, ENT_QUOTES, 'UTF-8'); ?></option>
          <?php endforeach; ?>
          <?php if (!$cats): ?><option value="<?php echo (int)$defCat; ?>">泳池</option><?php endif; ?>
        </select>
      </div>
      <div style="flex:1">
        <div class="np-lab" style="margin-top:0">标签 ID</div>
        <input class="np-in" name="tag_id" placeholder="可留空">
      </div>
    </div>
    <button class="jn-btn block" type="submit" style="margin-top:14px">发布</button>
  </form>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('doc', 16); ?>配套</div>
    <div class="jn-row" style="gap:8px">
      <a class="jn-btn ghost sm block" href="./upload.php">上传图片</a>
      <a class="jn-btn ghost sm block" href="./signsvc.php">签名诊断</a>
      <a class="jn-btn ghost sm block" href="./water.php">生成文案</a>
    </div>
  </div>
</div>
</body>
</html>
