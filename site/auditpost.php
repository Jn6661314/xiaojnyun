<?php
require_once __DIR__ . '/jn_core.php';
require_once __DIR__ . '/ui.php';

/* 审核帖正文：走 postaudti/detail，拿不到就退回普通 post/detail */
$pid = '';
foreach (array('post_id', 'pid', 'id') as $k) {
    if (!empty($_GET[$k])) { $pid = preg_replace('/\D/', '', (string) $_GET[$k]); break; }
}

function jn_aud_body($raw)
{
    $s = htmlspecialchars((string) $raw, ENT_QUOTES, 'UTF-8');
    $s = preg_replace_callback('/&lt;image&gt;(.*?)&lt;\/image&gt;/is', function ($m) {
        $p = explode(',', $m[1]);
        $u = trim($p[0]);
        if (!preg_match('#^https?://#i', $u)) return '';
        return '<img src="' . $u . '" referrerpolicy="no-referrer" style="max-width:100%;border-radius:12px;margin:8px 0;display:block">';
    }, $s);
    $s = preg_replace('/&lt;\/?text&gt;/i', "\n", $s);
    $s = preg_replace('#&lt;/?[a-z]+&gt;#i', '', $s);
    $out = '';
    foreach (preg_split('/\n{2,}/', trim($s)) as $p) {
        $t = nl2br(trim($p));
        if ($t !== '') $out .= '<p style="margin:0 0 10px;line-height:1.8;font-size:14.5px;color:#cbd6e3">' . $t . '</p>';
    }
    return $out;
}

if ($pid === '') {
    echo '<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>审核帖 · 小Jn</title>' . jn_ui_css() . '</head><body><div class="jn-wrap">'
        . '<div class="jn-h1">没指定帖子</div><div class="jn-sub">从「我的审核帖」列表点进来看</div>'
        . '<div class="jn-card"><div class="jn-row"><a class="jn-btn" href="./audit.php">我的审核帖</a>'
        . '<a class="jn-btn ghost" href="./mpost.php">我的帖子</a></div></div></div></body></html>';
    exit;
}

$r = jn_audit_detail($pid);
$post = isset($r['post']) && is_array($r['post']) ? $r['post'] : array();

if (!$post) {
    $msg = isset($r['msg']) ? (string) $r['msg'] : '';
    echo '<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>审核帖打不开 · 小Jn</title>' . jn_ui_css() . '</head><body><div class="jn-wrap">'
        . '<div class="jn-h1">这个帖子打不开</div><div class="jn-sub">ID ' . htmlspecialchars($pid, ENT_QUOTES, 'UTF-8')
        . ($msg !== '' ? ' · 官方返回：' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') : ' · 可能已经删了，或者不是你自己发的')
        . '</div><div class="jn-card"><div class="jn-row"><a class="jn-btn" href="./audit.php">我的审核帖</a>'
        . '<a class="jn-btn ghost" href="./post.php?post_id=' . htmlspecialchars($pid, ENT_QUOTES, 'UTF-8') . '">按普通帖子看</a>'
        . '</div></div></div></body></html>';
    exit;
}

$st = jn_audit_status($post);
$title = isset($post['title']) ? (string) $post['title'] : '(无标题)';
$ct = !empty($post['createTime']) ? date('Y-m-d H:i', (int) ($post['createTime'] / 1000)) : '';
$catName = isset($post['category']['categoryName']) ? (string) $post['category']['categoryName'] : '';
$hit = isset($post['hit']) ? (int) $post['hit'] : 0;
$cm = isset($post['commentCount']) ? (int) $post['commentCount'] : 0;

/* 拒绝原因：不同版本字段名不一样，能捞到哪个算哪个 */
$reason = '';
foreach (array('auditReason', 'reason', 'auditMsg', 'audit_memo', 'memo', 'noticeMsg', 'auditDesc') as $k) {
    if (!empty($post[$k]) && is_string($post[$k])) { $reason = $post[$k]; break; }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<title><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?> · 小Jn</title>
<?php echo jn_ui_css(); ?>
</head>
<body>
<div class="jn-wrap">
  <div class="jn-row" style="justify-content:space-between">
    <a class="jn-btn sm ghost" href="./audit.php">返回审核帖</a>
    <span class="jn-badge <?php echo $st[2] === 'no' ? 'r' : ($st[2] === 'ok' ? 'g' : ''); ?>"><?php echo $st[0]; ?></span>
  </div>

  <div class="jn-h1" style="margin-top:14px"><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></div>
  <div class="jn-sub">
    #<?php echo (int) $pid; ?>
    <?php if ($catName !== ''): ?>· <?php echo htmlspecialchars($catName, ENT_QUOTES, 'UTF-8'); ?><?php endif; ?>
    <?php if ($ct !== ''): ?>· <?php echo $ct; ?><?php endif; ?>
    · 阅读 <?php echo $hit; ?> · 评论 <?php echo $cm; ?>
  </div>

  <?php if ($st[2] === 'wg'): ?>
    <div class="jn-alert info" style="margin-top:12px">这条还在审核队列里，只有你自己能看到，改不了的话就等它出结果。</div>
  <?php elseif ($st[2] === 'no'): ?>
    <div class="jn-alert err" style="margin-top:12px">这条没通过审核<?php echo $reason !== '' ? '：' . htmlspecialchars($reason, ENT_QUOTES, 'UTF-8') : '，官方没给具体理由，正文在下面可以照着改重发'; ?>。</div>
  <?php endif; ?>

  <div class="jn-card">
    <div class="jn-card-t">正文</div>
    <?php echo jn_aud_body(isset($post['detail']) ? $post['detail'] : ''); ?>
    <?php if (empty($post['detail'])): ?><div class="jn-empty">这条只有标题，没写正文</div><?php endif; ?>
  </div>

  <?php
  $imgs = array();
  if (!empty($post['images']) && is_array($post['images'])) $imgs = $post['images'];
  if ($imgs): ?>
  <div class="jn-card">
    <div class="jn-card-t">图片 <span class="jn-tag"><?php echo count($imgs); ?> 张</span></div>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(110px,1fr));gap:8px">
      <?php foreach ($imgs as $im):
          $u = is_string($im) ? $im : (isset($im['url']) ? (string) $im['url'] : '');
          if (!preg_match('#^https?://#i', $u)) continue; ?>
        <a href="<?php echo htmlspecialchars($u, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">
          <img src="<?php echo htmlspecialchars($u, ENT_QUOTES, 'UTF-8'); ?>" referrerpolicy="no-referrer"
               style="width:100%;height:110px;object-fit:cover;border-radius:12px;border:1px solid #232d39">
        </a>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <div class="jn-card tight">
    <div class="jn-note" style="line-height:1.8">
      · 审核帖的正文走的是官方 <code>postaudti/detail</code> 接口，普通帖子详情页看不到它<br>
      · 已通过的话两边都能打开，没通过就只能在这里看
    </div>
    <div class="jn-row" style="margin-top:10px">
      <a class="jn-btn sm ghost" href="./post.php?post_id=<?php echo (int) $pid; ?>">按普通帖子看</a>
      <a class="jn-btn sm ghost" href="./newpost.php">重新发一条</a>
    </div>
  </div>
</div>
</body>
</html>
