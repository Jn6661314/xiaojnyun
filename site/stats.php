<?php
require_once __DIR__ . '/jn_core.php';
require_once __DIR__ . '/ui.php';

$r = jn_api('category/list');
$cats = isset($r['categories']) ? $r['categories'] : array();
$list = array();
foreach ($cats as $c) {
    if (empty($c['categoryID']) || $c['categoryID'] <= 0) continue;
    $c['views'] = isset($c['viewCount']) ? (int)$c['viewCount'] : 0;
    $c['posts'] = isset($c['postCount']) ? (int)$c['postCount'] : 0;
    $list[] = $c;
}
usort($list, function ($a, $b) { return $b['views'] - $a['views']; });
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>板块统计 · 小Jn葫芦侠</title>
<?php echo jn_ui_css(); ?>
</head>
<body>
<div class="wrap">
  <h1>板块统计</h1>
  <div class="dim">按浏览量排序，共 <?php echo count($list); ?> 个板块</div>
  <div class="card">
    <table>
      <tr><th>板块</th><th>浏览量</th><th>帖子数</th><th></th></tr>
      <?php foreach ($list as $c): ?>
        <tr>
          <td><?php echo htmlspecialchars($c['title'], ENT_QUOTES, 'UTF-8'); ?></td>
          <td><?php echo number_format($c['views']); ?></td>
          <td><?php echo number_format($c['posts']); ?></td>
          <td><a href="./plate.php?cat_id=<?php echo $c['categoryID']; ?>" style="color:#9fd0ff;text-decoration:none">进入</a></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
</body>
</html>
