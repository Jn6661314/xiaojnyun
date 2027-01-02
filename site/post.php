<?php
require_once __DIR__ . '/jn_core.php';
require_once __DIR__ . '/ui.php';

/* 帖子详情：兼容 ?post_id= / ?pid= / ?id= ，老链接不再打不开 */
$pid = '';
foreach (array('post_id', 'pid', 'postid', 'id') as $k) {
    if (!empty($_GET[$k])) { $pid = preg_replace('/\D/', '', (string) $_GET[$k]); break; }
}
$page = isset($_GET['page_no']) ? max(1, (int) $_GET['page_no']) : 1;

/* 把正文里的 <text>/<image> 标签转成可读内容 */
function jn_post_body($raw)
{
    $s = (string) $raw;
    $s = htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $s = preg_replace_callback('/&lt;image&gt;(.*?)&lt;\/image&gt;/is', function ($m) {
        $p = explode(',', $m[1]);
        $u = trim($p[0]);
        if (!preg_match('#^https?://#i', $u)) return '';
        return '<img src="' . $u . '" referrerpolicy="no-referrer" style="max-width:100%;border-radius:12px;margin:8px 0;display:block">';
    }, $s);
    $s = preg_replace('/&lt;\/?text&gt;/i', "\n", $s);
    $s = preg_replace('#&lt;/?[a-z]+&gt;#i', '', $s);
    $paras = preg_split('/\n{2,}/', trim($s));
    $out = '';
    foreach ($paras as $p) {
        $t = nl2br(trim($p));
        if ($t !== '') $out .= '<p style="margin:0 0 10px;line-height:1.75;font-size:14.5px;color:#cbd6e3">' . $t . '</p>';
    }
    return $out;
}
function jn_ts($ms)
{
    $ms = (int) $ms;
    if ($ms <= 0) return '';
    return date('Y-m-d H:i', (int) ($ms / 1000));
}
function jn_ava($u)
{
    $a = isset($u['avatar']) ? trim((string) $u['avatar']) : '';
    return preg_match('#^https?://#i', $a) ? $a : '';
}

if ($pid === '') {
    echo '<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>帖子 · 小Jn</title>' . jn_ui_css() . '</head><body><div class="jn-wrap">'
        . '<div class="jn-h1">没指定帖子</div><div class="jn-sub">从社区或板块列表点进来看，也可以用「ID 查询」把帖子链接转成 ID</div>'
        . '<div class="jn-card"><div class="jn-row"><a class="jn-btn" href="./mpost.php">我的帖子</a>'
        . '<a class="jn-btn ghost" href="./audit.php">审核帖</a>'
        . '<a class="jn-btn ghost" href="./community.php">去社区</a>'
        . '<a class="jn-btn ghost" href="./idquery.php">ID 查询</a></div>'
        . '<div class="jn-note" style="margin-top:8px">想看自己发过的帖子点「我的帖子」，那一页不用带帖子 ID。</div></div></div></body></html>';
    exit;
}

$r = jn_api('post/detail', array('post_id' => $pid, 'page_no' => $page, 'page_size' => 20, 'doc' => 1));
$post = isset($r['post']) && is_array($r['post']) ? $r['post'] : array();
/* 翻过头了（该帖没有这么多页）就回退到第 1 页，别显示“打不开” */
if (empty($post) && $page > 1) {
    $page = 1;
    $r = jn_api('post/detail', array('post_id' => $pid, 'page_no' => 1, 'page_size' => 20, 'doc' => 1));
    $post = isset($r['post']) && is_array($r['post']) ? $r['post'] : array();
}
$comments = isset($r['comments']) && is_array($r['comments']) ? $r['comments'] : array();
$totalPage = isset($r['totalPage']) ? (int) $r['totalPage'] : 1;

if (empty($post)) {
    $msg = isset($r['msg']) ? (string) $r['msg'] : '';
    echo '<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>帖子打不开 · 小Jn</title>' . jn_ui_css() . '</head><body><div class="jn-wrap">'
        . '<div class="jn-h1">这个帖子打不开</div><div class="jn-sub">帖子 ID ' . htmlspecialchars($pid, ENT_QUOTES, 'UTF-8')
        . ($msg !== '' ? ' · 官方返回：' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') : ' · 可能已被删除、被隐藏，或者当前账号看不到')
        . '</div><div class="jn-card"><div class="jn-row"><a class="jn-btn" href="./community.php">去社区</a>'
        . '<a class="jn-btn ghost" href="./plate.php?cat_id=94">三楼活动</a></div></div></div></body></html>';
    exit;
}

$u = isset($post['user']) && is_array($post['user']) ? $post['user'] : array();
$nick = isset($u['nick']) ? (string) $u['nick'] : '匿名';
$uid = isset($u['userID']) ? (string) $u['userID'] : '';
$lv = isset($u['level']) ? (string) $u['level'] : '';
$ava = jn_ava($u);
$title = isset($post['title']) ? (string) $post['title'] : '无标题';
$body = jn_post_body(isset($post['detail']) ? $post['detail'] : '');
$cat = isset($post['category']['title']) ? (string) $post['category']['title'] : '';
$catid = isset($post['category']['categoryID']) ? (string) $post['category']['categoryID'] : '';
$ctime = jn_ts(isset($post['createTime']) ? $post['createTime'] : 0);
$hit = isset($post['hit']) ? (int) $post['hit'] : 0;
$cc = isset($post['commentCount']) ? (int) $post['commentCount'] : 0;
$praise = isset($post['praise']) ? (int) $post['praise'] : 0;
$isGood = !empty($post['isGood']);
$share = isset($r['shareUrl']) ? (string) $r['shareUrl'] : '';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<meta name="theme-color" content="#0a0d11">
<title><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?> · 小Jn</title>
<?php echo jn_ui_css(); ?>
</head>
<body>
<div class="jn-wrap">

  <div class="jn-card">
    <div class="jn-row" style="justify-content:space-between;align-items:flex-start">
      <div class="jn-row" style="gap:9px;flex:1;min-width:0">
        <?php if ($uid !== ''): ?><a href="./user.php?uid=<?php echo $uid; ?>" style="text-decoration:none;flex:0 0 auto"><?php endif; ?>
        <div class="jn-avatar" style="width:38px;height:38px">
          <?php if ($ava !== ''): ?><img src="<?php echo $ava; ?>" referrerpolicy="no-referrer" alt=""><?php else: echo htmlspecialchars(mb_substr($nick, 0, 1, 'UTF-8'), ENT_QUOTES, 'UTF-8'); endif; ?>
        </div>
        <?php if ($uid !== ''): ?></a><?php endif; ?>
        <div style="min-width:0">
          <div class="jn-name" style="max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
            <?php if ($uid !== ''): ?><a href="./user.php?uid=<?php echo $uid; ?>" style="color:inherit;text-decoration:none"><?php echo htmlspecialchars($nick, ENT_QUOTES, 'UTF-8'); ?></a><?php else: echo htmlspecialchars($nick, ENT_QUOTES, 'UTF-8'); ?><?php endif; ?>
          </div>
          <div class="jn-meta">
            <?php if ($lv !== ''): ?>Lv.<?php echo htmlspecialchars($lv, ENT_QUOTES, 'UTF-8'); ?> · <?php endif; ?>
            <?php if ($cat !== ''): ?><a href="./plate.php?cat_id=<?php echo $catid; ?>" style="color:#7fa8dd;text-decoration:none"><?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?></a> · <?php endif; ?>
            <?php echo $ctime; ?>
          </div>
        </div>
      </div>
      <?php if ($isGood): ?><span class="jn-badge g">精</span><?php endif; ?>
    </div>

    <div class="jn-h1" style="font-size:18px;line-height:1.45;margin:14px 0 10px"><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></div>

    <div style="margin:6px 0 4px"><?php echo $body !== '' ? $body : '<div class="jn-note">这个帖子没有文字正文</div>'; ?></div>

    <div class="jn-row" style="margin-top:12px;gap:8px;flex-wrap:wrap">
      <span class="jn-badge">浏览 <?php echo number_format($hit); ?></span>
      <span class="jn-badge">回复 <?php echo number_format($cc); ?></span>
      <span class="jn-badge" id="praiseNum">赞 <?php echo number_format($praise); ?></span>
      <button class="jn-btn sm" id="btnPraise" type="button" style="margin-left:auto"><?php echo jn_icon('star', 15); ?><span id="praiseTxt">点赞</span></button>
      <?php if ($share !== ''): ?><a class="jn-btn sm ghost" href="<?php echo htmlspecialchars($share, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">原帖链接</a><?php endif; ?>
    </div>
  </div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('message', 16); ?>评论<span class="jn-tag"><?php echo count($comments); ?> 条 · 第 <?php echo $page; ?>/<?php echo max(1, $totalPage); ?> 页</span></div>

    <div class="jn-note" id="replyChip" style="display:none;margin:0 0 8px;color:#9fb6cf">
      回 <b id="replyTo"></b> 的评论<a href="javascript:void(0)" onclick="jnClearReply()" style="margin-left:6px;color:#7fa8dd">取消</a>
    </div>
    <textarea id="cmtText" rows="3" placeholder="说点什么…" style="width:100%;box-sizing:border-box;background:#0f141a;border:1px solid #1e2833;border-radius:12px;color:#dbe6f2;padding:10px 12px;font-size:14px;line-height:1.6;resize:vertical;outline:none"></textarea>
    <div class="jn-row" style="margin:8px 0 14px;justify-content:space-between;align-items:center">
      <span class="jn-meta" id="cmtHint"></span>
      <button class="jn-btn sm" id="btnSend" type="button" style="margin-left:auto">发送</button>
    </div>

    <?php if (empty($comments)): ?>
      <div class="jn-empty">这一页没有回复</div>
    <?php else: ?>
    <ul class="jn-list">
      <?php foreach ($comments as $c):
          $cu = isset($c['user']) && is_array($c['user']) ? $c['user'] : array();
          $cn = isset($cu['nick']) ? (string) $cu['nick'] : '匿名';
          $cuid = isset($cu['userID']) ? (string) $cu['userID'] : '';
          $cava = jn_ava($cu);
          $seq = isset($c['seq']) ? (string) $c['seq'] : '';
          $ccid = isset($c['commentID']) ? (string) $c['commentID'] : '';
          $ref = isset($c['refComment']) && is_array($c['refComment']) ? $c['refComment'] : array();
          $refu = isset($ref['user']) && is_array($ref['user']) ? $ref['user'] : array();
          $refn = isset($refu['nick']) ? (string) $refu['nick'] : (isset($ref['text']) ? '' : '');
          $reft = isset($ref['text']) ? trim((string) $ref['text']) : '';
          $ct = jn_ts(isset($c['createTime']) ? $c['createTime'] : 0);
          $txt = jn_post_body(isset($c['text']) ? $c['text'] : '');
      ?>
      <li class="jn-item" style="align-items:flex-start">
        <?php if ($cuid !== ''): ?><a href="./user.php?uid=<?php echo $cuid; ?>" style="text-decoration:none;flex:0 0 auto"><?php endif; ?>
        <div class="jn-avatar" style="width:30px;height:30px;font-size:11px">
          <?php if ($cava !== ''): ?><img src="<?php echo $cava; ?>" referrerpolicy="no-referrer" alt=""><?php else: echo htmlspecialchars(mb_substr($cn, 0, 1, 'UTF-8'), ENT_QUOTES, 'UTF-8'); endif; ?>
        </div>
        <?php if ($cuid !== ''): ?></a><?php endif; ?>
        <div class="main" style="min-width:0">
          <div class="t" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap">
            <?php if ($cuid !== ''): ?><a href="./user.php?uid=<?php echo $cuid; ?>" style="color:#cfe2ff;text-decoration:none;font-weight:600"><?php echo htmlspecialchars($cn, ENT_QUOTES, 'UTF-8'); ?></a><?php else: echo htmlspecialchars($cn, ENT_QUOTES, 'UTF-8'); ?><?php endif; ?>
            <?php if ($seq !== ''): ?><span class="jn-badge" style="font-size:10.5px"><?php echo $seq; ?>楼</span><?php endif; ?>
            <span class="jn-meta"><?php echo $ct; ?></span>
            <?php if ($ccid !== ''): ?>
            <button class="jn-btn sm ghost" type="button" style="margin-left:auto;padding:2px 9px;font-size:11.5px"
              data-reply="<?php echo $ccid; ?>" data-nick="<?php echo htmlspecialchars($cn, ENT_QUOTES, 'UTF-8'); ?>">回复</button>
            <?php endif; ?>
          </div>
          <?php if ($reft !== '' || $refn !== ''): ?>
          <div class="jn-note" style="margin:2px 0 6px;padding:6px 9px;background:#12181f;border-left:2px solid #24425f;border-radius:0 8px 8px 0;color:#8fa3ba;font-size:12.5px;line-height:1.5">
            回复 <?php echo $refn !== '' ? '@' . htmlspecialchars($refn, ENT_QUOTES, 'UTF-8') : ''; ?>：<?php echo htmlspecialchars(mb_substr($reft, 0, 40, 'UTF-8'), ENT_QUOTES, 'UTF-8'); ?><?php echo mb_strlen($reft, 'UTF-8') > 40 ? '…' : ''; ?>
          </div>
          <?php endif; ?>
          <div class="s"><?php echo $txt !== '' ? $txt : '<span style="color:#7d8898">（空回复）</span>'; ?></div>
        </div>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>

    <div class="jn-row" style="margin-top:12px;justify-content:space-between">
      <?php if ($page > 1): ?>
        <a class="jn-btn sm ghost" href="./post.php?post_id=<?php echo $pid; ?>&page_no=<?php echo $page - 1; ?>">上一页</a>
      <?php else: ?><span></span><?php endif; ?>
      <?php if ($page < $totalPage): ?>
        <a class="jn-btn sm" href="./post.php?post_id=<?php echo $pid; ?>&page_no=<?php echo $page + 1; ?>">下一页</a>
      <?php else: ?><span class="jn-meta">到底了</span><?php endif; ?>
    </div>
  </div>

  <div class="jn-row" style="margin-top:16px">
    <a class="jn-btn ghost sm" href="./community.php"><?php echo jn_icon('community', 15); ?>社区</a>
    <?php if ($catid !== ''): ?><a class="jn-btn ghost sm" href="./plate.php?cat_id=<?php echo $catid; ?>"><?php echo jn_icon('doc', 15); ?><?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?></a><?php endif; ?>
    <a class="jn-btn ghost sm" href="./message2.php"><?php echo jn_icon('message', 15); ?>消息</a>
  </div>
</div>

<div id="jnToast" style="position:fixed;left:50%;bottom:36px;transform:translateX(-50%);max-width:86%;padding:9px 14px;border-radius:12px;background:#1b2530;color:#dfe9f5;font-size:13px;line-height:1.5;box-shadow:0 6px 20px rgba(0,0,0,.45);opacity:0;transition:opacity .18s;pointer-events:none;z-index:99"></div>
<script>
(function () {
  var PID = <?php echo json_encode($pid); ?>;
  var replyCid = '0';
  var toastEl = document.getElementById('jnToast');
  var txt = document.getElementById('cmtText');
  var hint = document.getElementById('cmtHint');
  var btnSend = document.getElementById('btnSend');
  var btnPraise = document.getElementById('btnPraise');
  var chip = document.getElementById('replyChip');
  var chipTo = document.getElementById('replyTo');
  var lock = false;

  function toast(msg) {
    toastEl.textContent = msg;
    toastEl.style.opacity = '1';
    clearTimeout(toast._t);
    toast._t = setTimeout(function () { toastEl.style.opacity = '0'; }, 2200);
  }
  function post(act, data) {
    var body = 'post_id=' + encodeURIComponent(PID);
    for (var k in data) body += '&' + k + '=' + encodeURIComponent(data[k]);
    return fetch('./cmt.php?act=' + act, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: body
    }).then(function (r) { return r.json(); });
  }

  window.jnClearReply = function () {
    replyCid = '0';
    chip.style.display = 'none';
    if (txt) txt.placeholder = '说点什么…';
  };

  document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-reply]') : null;
    if (!b) return;
    replyCid = b.getAttribute('data-reply');
    chipTo.textContent = '@' + b.getAttribute('data-nick');
    chip.style.display = 'block';
    if (txt) { txt.placeholder = '回 ' + b.getAttribute('data-nick') + ' 的评论…'; txt.focus(); }
  });

  if (btnPraise) {
    btnPraise.addEventListener('click', function () {
      if (lock) return;
      lock = true;
      btnPraise.disabled = true;
      post('praise', {}).then(function (j) {
        lock = false;
        btnPraise.disabled = false;
        if (j.ok) {
          var n = document.getElementById('praiseNum');
          if (n && j.praise >= 0) n.textContent = '赞 ' + j.praise;
          document.getElementById('praiseTxt').textContent = '已赞';
        }
        toast(j.msg || (j.ok ? '点赞成功' : '没点上'));
      }).catch(function () { lock = false; btnPraise.disabled = false; toast('网络不太行，再点一次'); });
    });
    post('check', {}).then(function (j) {
      if (j && j.isPraise === 1) document.getElementById('praiseTxt').textContent = '已赞';
    }).catch(function () {});
  }

  if (btnSend) {
    btnSend.addEventListener('click', function () {
      var v = (txt.value || '').trim();
      if (v.length < 2) { toast('多写两个字吧'); return; }
      if (lock) return;
      lock = true;
      btnSend.disabled = true;
      hint.textContent = '发送中…';
      post('comment', { text: v, comment_id: replyCid }).then(function (j) {
        lock = false;
        btnSend.disabled = false;
        hint.textContent = '';
        toast(j.msg || '');
        if (j.ok) {
          txt.value = '';
          jnClearReply();
          setTimeout(function () { location.reload(); }, 900);
        }
      }).catch(function () {
        lock = false;
        btnSend.disabled = false;
        hint.textContent = '';
        toast('网络不太行，再发一次');
      });
    });
  }
})();
</script>
</body>
</html>
