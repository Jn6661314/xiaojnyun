<?php
/* 社区首页（重做版）：只用能打开的东西，不再往官方 APP 里跳、也不再自动跳页 */
require_once __DIR__ . '/jn_core.php';
require_once __DIR__ . '/ui.php';

if (empty($_GET['user_id']) && !empty($_GET['uid'])) { $_GET['user_id'] = $_GET['uid']; }
if (empty($_GET['user_id']) && function_exists('jn_uid') && jn_uid() !== '') { $_GET['user_id'] = jn_uid(); }
require __DIR__ . '/cfg2.php';

$uid = (string)$user_id;
$me = array();
if ($uid !== '' && jn_logged()) {
    $d = json_decode(curl_get($follow_address . 'type=user/info&_key=' . $_key . '&user_id=' . $uid), true);
    if (is_array($d) && isset($d['nick'])) $me = $d;
}

$slide = array();
$dq = json_decode(curl_get($follow_address . 'type=post/slide&_key=' . $_key), true);
if (is_array($dq) && !empty($dq['postList'])) $slide = $dq['postList'];

$boards = array();
$dw = json_decode(curl_get($follow_address . 'type=category/list&_key=' . $_key), true);
if (is_array($dw) && !empty($dw['categories'])) {
    foreach ($dw['categories'] as $c) {
        if (empty($c['icon'])) continue;
        $boards[] = array('id' => (int)$c['categoryID'], 'title' => (string)$c['title'], 'icon' => (string)$c['icon']);
    }
}
if (!$boards) {
    foreach (jn_cats_all() as $cid => $cn) $boards[] = array('id' => (int)$cid, 'title' => (string)$cn, 'icon' => '');
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<meta name="theme-color" content="#0a0d11">
<title>社区 · 小Jn</title>
<?php echo jn_ui_css(); ?>
<style>
.jn-slide{display:flex;gap:10px;overflow-x:auto;padding:2px 0 8px;-webkit-overflow-scrolling:touch}
.jn-slide a{flex:0 0 78%;text-decoration:none;color:inherit}
.jn-slide .box{border-radius:12px;overflow:hidden;background:#101820;border:1px solid #1b242f}
.jn-slide img{width:100%;height:112px;object-fit:cover;display:block}
.jn-slide b{display:block;font-size:12.5px;font-weight:600;padding:7px 9px;line-height:1.35;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.jn-bd{display:flex;flex-wrap:wrap;gap:8px}
.jn-bd a{flex:0 0 calc(33.33% - 6px);display:flex;align-items:center;gap:6px;padding:8px;border-radius:10px;background:#101820;border:1px solid #1b242f;text-decoration:none;color:#cfe0f0;font-size:12px}
.jn-bd img{width:22px;height:22px;border-radius:5px;flex:0 0 auto}
.jn-bd span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
</style>
</head>
<body>
<div class="jn-wrap">
  <div class="jn-h1">社区</div>
  <div class="jn-sub">板块、热帖、我的东西都在这一页，点哪都能开</div>

  <?php if ($me): ?>
  <div class="jn-card">
    <div class="jn-idline">
      <div class="jn-avatar"><?php if (!empty($me['avatar'])): ?><img src="<?php echo htmlspecialchars($me['avatar'], ENT_QUOTES, 'UTF-8'); ?>" referrerpolicy="no-referrer" alt=""><?php else: echo htmlspecialchars(mb_substr((string)$me['nick'], 0, 1, 'UTF-8'), ENT_QUOTES, 'UTF-8'); endif; ?></div>
      <div style="min-width:0">
        <div class="jn-name"><?php echo htmlspecialchars((string)$me['nick'], ENT_QUOTES, 'UTF-8'); ?></div>
        <div class="jn-meta">UID <?php echo (int)$me['userID']; ?> · Lv.<?php echo (int)$me['level']; ?> · <?php echo (int)$me['credits']; ?> 葫芦</div>
      </div>
    </div>
    <div class="jn-stats">
      <div class="jn-stat"><b><?php echo (int)$me['followingCount']; ?></b><i>关注</i></div>
      <div class="jn-stat"><b><?php echo (int)$me['followerCount']; ?></b><i>粉丝</i></div>
      <div class="jn-stat"><b><?php echo (int)$me['postCount']; ?></b><i>帖子</i></div>
      <div class="jn-stat"><b><?php echo (int)$me['commentCount']; ?></b><i>回复</i></div>
      <div class="jn-stat"><b><?php echo (int)$me['favoriteCount']; ?></b><i>收藏</i></div>
    </div>
    <div class="jn-row" style="margin-top:12px">
      <a class="jn-btn sm" href="./user.php?uid=<?php echo (int)$me['userID']; ?>">我的主页</a>
      <a class="jn-btn sm ghost" href="./mpost.php">我的帖子</a>
      <a class="jn-btn sm ghost" href="./audit.php">审核帖</a>
      <a class="jn-btn sm ghost" href="./favorites.php">我的收藏</a>
    </div>
  </div>
  <?php else: ?>
  <div class="jn-card">
    <div class="jn-empty">还没登录，登录后这里会显示你的关注、粉丝和帖子数</div>
    <a class="jn-btn block" href="./login.php">去登录</a>
  </div>
  <?php endif; ?>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('spark', 17); ?>常用<span class="jn-tag">点开就能用</span></div>
    <div class="jn-grid">
      <a class="jn-tile" href="./signin.php"><span class="ico"><?php echo jn_icon('signin', 20); ?></span><b>一键签到</b><i>全部板块逐个签</i></a>
      <a class="jn-tile" href="./multisign.php"><span class="ico"><?php echo jn_icon('account', 20); ?></span><b>多账号签到</b><i>账号池逐个签</i></a>
      <a class="jn-tile" href="./beg.php"><span class="ico"><?php echo jn_icon('message', 20); ?></span><b>葫芦乞讨</b><i>发帖 + 捞热帖</i></a>
      <a class="jn-tile" href="./mpost.php"><span class="ico"><?php echo jn_icon('spark', 20); ?></span><b>我的帖子</b><i>发帖记录</i></a>
      <a class="jn-tile" href="./audit.php"><span class="ico"><?php echo jn_icon('shield', 20); ?></span><b>审核帖</b><i>审核中 · 未通过</i></a>
      <a class="jn-tile" href="./reply.php"><span class="ico"><?php echo jn_icon('message', 20); ?></span><b>回复</b><i>评论 · 消息</i></a>
      <a class="jn-tile" href="./idquery.php"><span class="ico"><?php echo jn_icon('search', 20); ?></span><b>ID 查询</b><i>链接转 ID</i></a>
      <a class="jn-tile" href="./stats.php"><span class="ico"><?php echo jn_icon('chart', 20); ?></span><b>板块统计</b><i>按热度排序</i></a>
    </div>
  </div>

  <?php if ($slide): ?>
  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('spark', 17); ?>推荐</div>
    <div class="jn-slide">
      <?php foreach (array_slice($slide, 0, 8) as $p):
        $jm = (string)$p['jumpMode'];
        $href = preg_match('/^[0-9]+$/', $jm) ? './post.php?post_id=' . $jm : $jm;
      ?>
      <a href="<?php echo htmlspecialchars($href, ENT_QUOTES, 'UTF-8'); ?>">
        <div class="box">
          <img src="<?php echo htmlspecialchars((string)$p['coverUrl'], ENT_QUOTES, 'UTF-8'); ?>" referrerpolicy="no-referrer" alt="">
          <b><?php echo htmlspecialchars((string)$p['title'], ENT_QUOTES, 'UTF-8'); ?></b>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('community', 17); ?>板块<span class="jn-tag"><?php echo count($boards); ?> 个</span></div>
    <div class="jn-bd">
      <?php foreach ($boards as $b): ?>
      <a href="./plate.php?cat_id=<?php echo $b['id']; ?>">
        <?php if ($b['icon'] !== ''): ?><img src="<?php echo htmlspecialchars($b['icon'], ENT_QUOTES, 'UTF-8'); ?>" referrerpolicy="no-referrer" alt=""><?php endif; ?>
        <span><?php echo htmlspecialchars($b['title'], ENT_QUOTES, 'UTF-8'); ?></span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="jn-row" style="margin-top:14px">
    <a class="jn-btn ghost sm" href="./tool.php"><?php echo jn_icon('home', 15); ?>返回面板</a>
    <a class="jn-btn ghost sm" href="./update.php">检查更新</a>
  </div>
</div>
</body>
</html>
