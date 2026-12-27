<?php
require_once __DIR__ . '/jn_core.php';
require_once __DIR__ . '/ui.php';

$pid = null; $err = ''; $following = null; $favorites = null;
if (isset($_POST['link'])) {
    $link = trim($_POST['link']);
    if (preg_match('/post_?id=(\d+)/i', $link, $m) || preg_match('/(\d{5,})/', $link, $m)) {
        $pid = $m[1];
    } else {
        $err = '没能从这段内容里识别出帖子 ID';
    }
}
if (isset($_GET['following']) && jn_logged()) {
    $r = jn_api('friendship/following/list', array('user_id' => jn_uid(), 'start' => 0, 'count' => 50));
    $following = isset($r['users']) ? $r['users'] : array();
}
if (isset($_GET['favorites']) && jn_logged()) {
    $r = jn_api('post/favorite/list', array('user_id' => jn_uid(), 'start' => 0, 'count' => 30, 'groupId' => 0));
    $favorites = isset($r['posts']) ? $r['posts'] : array();
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>ID 查询 · 小Jn葫芦侠</title>
<?php echo jn_ui_css(); ?>
</head>
<body>
<div class="wrap">
  <h1>ID 查询</h1>
  <div class="dim">不用登录也能提取帖子 ID；关注与收藏列表需要登录</div>

  <form class="card" method="post">
    <h2>① 帖子链接 / ID</h2>
    <input name="link" placeholder="粘贴帖子链接，或直接输入帖子ID" value="<?php echo isset($_POST['link']) ? htmlspecialchars($_POST['link'], ENT_QUOTES, 'UTF-8') : ''; ?>">
    <div class="row" style="margin-top:12px"><button class="btn" type="submit">提取</button></div>
    <?php if ($pid): ?>
      <div class="kv" style="margin-top:14px"><span>帖子 ID</span><b style="font-size:16px"><?php echo $pid; ?></b></div>
      <div class="row" style="margin-top:10px"><a class="btn ghost" href="./post.php?pid=<?php echo $pid; ?>">打开帖子</a></div>
    <?php elseif ($err): ?>
      <div class="kv bad" style="margin-top:12px"><?php echo $err; ?></div>
    <?php endif; ?>
  </form>

  <div class="card">
    <h2>② 关注列表</h2>
    <?php if (!jn_logged()): ?>
      <div class="dim">需要登录</div><div class="row" style="margin-top:10px"><a class="btn ghost" href="./login.php">去登录</a></div>
    <?php else: ?>
      <a class="btn ghost" href="./idquery.php?following=1">查询我的关注</a>
      <?php if ($following !== null): ?>
        <table style="margin-top:12px"><tr><th>昵称</th><th>UID</th></tr>
        <?php foreach ($following as $f): ?>
          <tr><td><?php echo htmlspecialchars(isset($f['nick']) ? $f['nick'] : '-', ENT_QUOTES, 'UTF-8'); ?></td>
              <td><?php echo isset($f['userID']) ? $f['userID'] : '-'; ?></td></tr>
        <?php endforeach; ?>
        </table>
        <?php if (!$following): ?><div class="dim" style="margin-top:10px">暂无数据</div><?php endif; ?>
      <?php endif; ?>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2>③ 收藏列表</h2>
    <?php if (!jn_logged()): ?>
      <div class="dim">需要登录</div>
    <?php else: ?>
      <a class="btn ghost" href="./idquery.php?favorites=1">查询我的收藏</a>
      <?php if ($favorites !== null): ?>
        <?php foreach ($favorites as $p): ?>
          <div class="kv"><a href="./post.php?pid=<?php echo $p['postID']; ?>" style="color:#9fd0ff;text-decoration:none"><?php echo htmlspecialchars($p['title'], ENT_QUOTES, 'UTF-8'); ?></a><span class="dim">#<?php echo $p['postID']; ?></span></div>
        <?php endforeach; ?>
        <?php if (!$favorites): ?><div class="dim" style="margin-top:10px">暂无收藏</div><?php endif; ?>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
