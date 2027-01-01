<?php
require_once __DIR__ . '/jn_core.php';
require_once __DIR__ . '/ui.php';

/* 我的审核帖：审核中 / 未通过，这两种在普通「我的帖子」里是看不到的，得走 postaudit 那套接口 */
if (!jn_logged()) {
    echo '<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>审核帖 · 小Jn</title>' . jn_ui_css() . '</head><body><div class="jn-wrap">'
        . '<div class="jn-h1">先登录</div><div class="jn-sub">审核中的帖子只对作者本人可见，所以要带登录态查</div>'
        . '<div class="jn-card"><div class="jn-row"><a class="jn-btn" href="./login.php">去登录</a>'
        . '<a class="jn-btn ghost" href="./tool.php">返回面板</a></div></div></div></body></html>';
    exit;
}

$listStart = isset($_GET['start']) ? preg_replace('/\D/', '', (string) $_GET['start']) : '0';
if ($listStart === '') $listStart = '0';
$r = jn_audit_list($listStart, 30);

/* 加载更多的 JSON 出口 */
if (!empty($_GET['json'])) {
    @ini_set('display_errors', '0');
    header('Content-Type: application/json; charset=utf-8');
    $ok = (isset($r['status']) && $r['status'] == 1);
    $items = array();
    if ($ok) {
        foreach ((isset($r['posts']) ? $r['posts'] : array()) as $p) {
            $st = jn_audit_status($p);
            $items[] = array(
                'id'    => isset($p['postID']) ? (int) $p['postID'] : 0,
                'title' => isset($p['title']) ? (string) $p['title'] : '(无标题)',
                'd'     => trim(preg_replace('/\s+/u', ' ', strip_tags(isset($p['detail']) ? (string) $p['detail'] : ''))),
                's'     => $st[0],
                'k'     => $st[2],
                'c'     => $st[1],
                't'     => !empty($p['createTime']) ? date('Y-m-d H:i', (int) ($p['createTime'] / 1000)) : '',
            );
        }
    }
    $ns = isset($r['start']) ? (string) $r['start'] : '';
    echo json_encode(array(
        'ok'    => $ok ? 1 : 0,
        'msg'   => $ok ? '' : (isset($r['msg']) ? (string) $r['msg'] : '加载失败'),
        'items' => $items,
        'start' => $ns,
        'more'  => (!empty($r['more']) || ($ns !== '' && $ns !== '0')) ? 1 : 0,
    ), JSON_UNESCAPED_UNICODE);
    exit;
}
$posts = isset($r['posts']) && is_array($r['posts']) ? $r['posts'] : array();
$err = '';
if (!isset($r['status']) || $r['status'] != 1) {
    $err = isset($r['msg']) ? (string) $r['msg'] : '官方接口没给数据';
    if (isset($r['code']) && (int) $r['code'] === 103) $err = '登录态失效了（未登录 / 被顶号），重新登录一下';
} elseif (isset($r['code']) && (int) $r['code'] === 100) {
    $err = '官方返回「出错了，请联系客服」，一般是这批数据在同一时间请求太多，过会儿再试';
}

$nextStart = isset($r['start']) ? (string) $r['start'] : '';
$more = !empty($r['more']) || ($nextStart !== '' && $nextStart !== '0');

$cntWg = 0; $cntNo = 0;
foreach ($posts as $p) {
    $st = jn_audit_status($p);
    if ($st[2] === 'wg') $cntWg++;
    if ($st[2] === 'no') $cntNo++;
}

function jn_audit_time($ms)
{
    $ms = (int) $ms;
    return $ms > 0 ? date('Y-m-d H:i', (int) ($ms / 1000)) : '';
}
function jn_audit_plain($s)
{
    $s = strip_tags((string) $s);
    $s = preg_replace('/\s+/u', ' ', $s);
    return trim($s);
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<title>审核帖 · 小Jn</title>
<?php echo jn_ui_css(); ?>
<style>
.aud-tabs{display:flex;gap:8px;margin-top:12px}
.aud-tab{flex:1;text-align:center;padding:9px 4px;border-radius:12px;border:1px solid var(--line2);
  background:rgba(9,13,18,.5);color:var(--tx2);font-size:13px;font-weight:600}
.aud-tab.on{background:linear-gradient(180deg,rgba(63,140,255,.26),rgba(63,140,255,.10));color:#cfe3ff;border-color:rgba(120,180,255,.45)}
.aud-tab b{font-size:11px;font-weight:500;color:var(--tx3);margin-left:3px}
.aud-item{display:block;padding:12px 0;border-bottom:1px solid #1c242e;color:var(--tx)}
.aud-item:last-child{border-bottom:0}
.aud-top{display:flex;align-items:flex-start;gap:8px}
.aud-title{flex:1;font-size:14.5px;font-weight:650;line-height:1.45;
  display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.aud-desc{font-size:12px;color:var(--tx3);margin-top:5px;
  display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.aud-meta{font-size:11px;color:#5b6a7a;margin-top:6px;display:flex;gap:10px;flex-wrap:wrap}
.aud-st{font-size:11px;padding:2px 8px;border-radius:20px;white-space:nowrap;border:1px solid}
</style>
</head>
<body>
<div class="jn-wrap">
  <div class="jn-h1">我的审核帖</div>
  <div class="jn-sub">审核中、没通过审核的帖子在这里能看正文，普通「我的帖子」里是看不到的</div>

  <?php if ($err !== ''): ?>
    <div class="jn-alert err"><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></div>
    <div class="jn-card"><div class="jn-row">
      <a class="jn-btn sm" href="./audit.php">重新加载</a>
      <a class="jn-btn sm ghost" href="./login.php">重新登录</a>
      <a class="jn-btn sm ghost" href="./mpost.php">我的帖子</a>
    </div>
    <div class="jn-note" style="margin-top:9px">审核帖走的是 <code>postaudit/create/list</code> 这套接口，登录态一失效就会报错。</div>
    </div>
  <?php else: ?>
  <div class="aud-tabs" id="tabs">
    <div class="aud-tab on" data-k="all">全部<b><?php echo count($posts); ?></b></div>
    <div class="aud-tab" data-k="wg">审核中<b><?php echo $cntWg; ?></b></div>
    <div class="aud-tab" data-k="no">未通过<b><?php echo $cntNo; ?></b></div>
  </div>

  <div class="jn-card" style="margin-top:12px" id="listBox">
    <?php if (!$posts): ?>
      <div class="jn-empty" id="emptyBox">这里空着，说明现在没有审核中或没通过的帖子<br>
        <span class="jn-note">刚发的帖子如果还在审，过一会儿再回来刷</span></div>
    <?php endif; ?>
    <?php foreach ($posts as $p):
        $st = jn_audit_status($p);
        $pid = isset($p['postID']) ? (int) $p['postID'] : 0;
        $cat = isset($p['category']['categoryName']) ? (string) $p['category']['categoryName'] : '';
        $t = jn_audit_time(isset($p['createTime']) ? $p['createTime'] : 0);
        $desc = jn_audit_plain(isset($p['detail']) ? $p['detail'] : '');
    ?>
      <a class="aud-item" data-k="<?php echo $st[2]; ?>" href="./auditpost.php?post_id=<?php echo $pid; ?>">
        <div class="aud-top">
          <div class="aud-title"><?php echo htmlspecialchars(isset($p['title']) ? (string) $p['title'] : '(无标题)', ENT_QUOTES, 'UTF-8'); ?></div>
          <span class="aud-st" style="color:<?php echo $st[1]; ?>;border-color:<?php echo $st[1]; ?>55;background:<?php echo $st[1]; ?>14"><?php echo $st[0]; ?></span>
        </div>
        <?php if ($desc !== ''): ?><div class="aud-desc"><?php echo htmlspecialchars($desc, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
        <div class="aud-meta">
          <span>#<?php echo $pid; ?></span>
          <?php if ($cat !== ''): ?><span><?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
          <?php if ($t !== ''): ?><span><?php echo $t; ?></span><?php endif; ?>
          <span>点开看全文</span>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
  <?php if ($posts): ?>
  <div class="jn-row" style="margin-top:12px">
    <button class="jn-btn sm ghost" id="moreBtn" type="button" <?php echo $more ? '' : 'disabled'; ?>><?php echo $more ? '加载更多' : '没有更多了'; ?></button>
    <a class="jn-btn sm ghost" href="./mpost.php">已通过的帖子</a>
  </div>
  <?php endif; ?>
  <?php endif; ?>

  <div class="jn-card tight">
    <div class="jn-note" style="line-height:1.8">
      · 「审核中」= 发出去等着排队审；「未通过」= 被打回了，正文还能在这里翻到，改完重发就行<br>
      · 状态是按官方返回的 status 判的：1 审核中，2 / 7 未通过，其它当已通过
    </div>
    <div class="jn-row" style="margin-top:10px">
      <a class="jn-btn sm ghost" href="./tool.php">返回面板</a>
      <a class="jn-btn sm ghost" href="./community.php">去社区</a>
    </div>
  </div>
</div>
<script>
var tabK = 'all';
document.getElementById('tabs') && document.getElementById('tabs').addEventListener('click', function (e) {
  var t = e.target.closest('.aud-tab'); if (!t) return;
  tabK = t.getAttribute('data-k');
  Array.prototype.forEach.call(document.querySelectorAll('.aud-tab'), function (x) { x.classList.toggle('on', x === t); });
  document.querySelectorAll('.aud-item').forEach(function (it) {
    it.style.display = (tabK === 'all' || it.getAttribute('data-k') === tabK) ? '' : 'none';
  });
});
(function () {
  var btn = document.getElementById('moreBtn'); if (!btn) return;
  var start = <?php echo json_encode($nextStart); ?>;
  btn.addEventListener('click', function () {
    if (!start || btn.disabled) return;
    btn.disabled = true; btn.textContent = '加载中…';
    fetch('./audit.php?json=1&start=' + encodeURIComponent(start), { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j || !j.ok) { btn.textContent = (j && j.msg) ? j.msg : '没加载到'; btn.disabled = false; return; }
        var box = document.getElementById('listBox');
        (j.items || []).forEach(function (it) {
          var a = document.createElement('a');
          a.className = 'aud-item';
          a.setAttribute('data-k', it.k);
          a.href = './auditpost.php?post_id=' + it.id;
          if (tabK !== 'all' && it.k !== tabK) a.style.display = 'none';
          a.innerHTML = '<div class="aud-top"><div class="aud-title"></div>'
            + '<span class="aud-st" style="color:' + it.c + ';border-color:' + it.c + '55;background:' + it.c + '14">' + it.s + '</span></div>'
            + (it.d ? '<div class="aud-desc"></div>' : '')
            + '<div class="aud-meta"><span>#' + it.id + '</span>' + (it.t ? '<span>' + it.t + '</span>' : '') + '<span>点开看全文</span></div>';
          a.querySelector('.aud-title').textContent = it.title;
          if (it.d) a.querySelector('.aud-desc').textContent = it.d;
          box.appendChild(a);
        });
        start = j.start || '';
        if (j.more) { btn.disabled = false; btn.textContent = '加载更多'; }
        else { btn.textContent = '没有更多了'; }
      })
      .catch(function () { btn.textContent = '加载失败'; btn.disabled = false; });
  });
})();
</script>
</body>
</html>
