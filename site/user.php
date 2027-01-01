<?php
/* 个人主页（重做版）：点谁的头像就看谁，不再被登录态顶回自己 */
require_once __DIR__ . '/jn_core.php';
require_once __DIR__ . '/ui.php';

/* 关键：jn_core 的登录态桥接会先把 $_GET['user_id'] 填成自己的 uid，
   所以这里必须无条件按 uid / user_id 覆盖，否则点别人头像永远落到自己主页 */
$want = '';
if (isset($_GET['uid']) && $_GET['uid'] !== '') $want = trim((string) $_GET['uid']);
elseif (isset($_POST['user_id']) && $_POST['user_id'] !== '') $want = trim((string) $_POST['user_id']);
elseif (isset($_GET['user_id']) && $_GET['user_id'] !== '') $want = trim((string) $_GET['user_id']);
if ($want === '') $want = jn_uid();
$_GET['user_id'] = $want;
$_REQUEST['user_id'] = $want;

/* 关注 / 取关走这里，前端 fetch 完直接刷新 */
if (isset($_POST['do']) && ($_POST['do'] === 'follow' || $_POST['do'] === 'unfollow')) {
    header('Content-Type: application/json; charset=utf-8');
    if (!jn_logged()) {
        echo json_encode(array('status' => 0, 'msg' => '先登录才能关注'));
        exit;
    }
    if ($want === '' || $want === jn_uid()) {
        echo json_encode(array('status' => 0, 'msg' => '不能关注自己'));
        exit;
    }
    echo json_encode(jn_follow($want, $_POST['do'] === 'unfollow'), JSON_UNESCAPED_UNICODE);
    exit;
}

$uid = $want;
$u = array();
$err = '';
if ($uid !== '') {
    $r = jn_api('user/info', array('user_id' => $uid));
    if (isset($r['nick'])) $u = $r;
    else $err = (isset($r['msg']) && $r['msg'] !== '') ? (string) $r['msg'] : '查不到这个用户';
} else {
    $err = '没指定要看谁的主页';
}

$fs = -1;
if ($u && jn_logged() && (string) $u['userID'] !== jn_uid()) {
    $c = jn_api('friendship/check', array('user_id' => (string) $u['userID']));
    if (isset($c['friendship'])) $fs = (int) $c['friendship'];
}

$nick  = isset($u['nick']) ? (string) $u['nick'] : '未找到';
$uid2  = isset($u['userID']) ? (string) $u['userID'] : $uid;
$ava   = isset($u['avatar']) ? (string) $u['avatar'] : '';
$lv    = isset($u['level']) ? (int) $u['level'] : 0;
$cred  = isset($u['credits']) ? (int) $u['credits'] : 0;
$inte  = isset($u['integral']) ? (int) $u['integral'] : 0;
$inick = isset($u['integralNick']) ? (string) $u['integralNick'] : '';
$title = isset($u['identityTitle']) ? (string) $u['identityTitle'] : '';
$tcol  = isset($u['identityColor']) ? (string) $u['identityColor'] : '';
$sigt  = isset($u['signature']) ? (string) $u['signature'] : '';
$ip    = isset($u['ipAddr']) ? (string) $u['ipAddr'] : '';
$age   = isset($u['age']) ? (int) $u['age'] : 0;
$gen   = isset($u['gender']) ? (int) $u['gender'] : 0;
$cnt = array(
    'following' => isset($u['followingCount']) ? (int) $u['followingCount'] : 0,
    'follower'  => isset($u['followerCount']) ? (int) $u['followerCount'] : 0,
    'post'      => isset($u['postCount']) ? (int) $u['postCount'] : 0,
    'comment'   => isset($u['commentCount']) ? (int) $u['commentCount'] : 0,
    'favorite'  => isset($u['favoriteCount']) ? (int) $u['favoriteCount'] : 0,
);
$isMe = ($uid2 !== '' && $uid2 === jn_uid());
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<meta name="theme-color" content="#0a0d11">
<title><?php echo htmlspecialchars($nick, ENT_QUOTES, 'UTF-8'); ?> · 主页 · 小Jn</title>
<?php echo jn_ui_css(); ?>
<style>
.jn-pf{display:flex;gap:12px;align-items:center}
.jn-pf .jn-avatar{width:58px;height:58px;font-size:20px}
.jn-pf-t{min-width:0;flex:1}
.jn-pf-t .n{font-size:16.5px;font-weight:700;color:#e8f0f8;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.jn-chips{display:flex;gap:6px;flex-wrap:wrap;margin-top:6px}
.jn-chipx{font-size:11px;line-height:1;padding:4px 7px;border-radius:6px;background:#16202b;border:1px solid #22303d;color:#9fb3c8}
.jn-chipx.t{color:#0a0d11;font-weight:700}
.jn-sig{margin-top:12px;font-size:13px;color:#a9bacb;line-height:1.6;word-break:break-word}
.jn-stats{grid-template-columns:repeat(5,1fr)}
.jn-stats a.jn-stat{text-decoration:none;color:inherit}
</style>
</head>
<body>
<div class="jn-wrap">
  <div class="jn-h1"><?php echo $isMe ? '我的主页' : 'Ta 的主页'; ?></div>
  <div class="jn-sub">UID <?php echo htmlspecialchars($uid2, ENT_QUOTES, 'UTF-8'); ?></div>

  <?php if (!$u): ?>
  <div class="jn-card">
    <div class="jn-empty"><?php echo htmlspecialchars($err !== '' ? $err : '没找到这个人', ENT_QUOTES, 'UTF-8'); ?></div>
    <a class="jn-btn block ghost" href="./community.php" style="margin-top:10px">回社区</a>
  </div>
  <?php else: ?>
  <div class="jn-card">
    <div class="jn-pf">
      <div class="jn-avatar"><?php if ($ava !== ''): ?><img src="<?php echo htmlspecialchars($ava, ENT_QUOTES, 'UTF-8'); ?>" referrerpolicy="no-referrer" alt=""><?php else: echo htmlspecialchars(mb_substr($nick, 0, 1, 'UTF-8'), ENT_QUOTES, 'UTF-8'); endif; ?></div>
      <div class="jn-pf-t">
        <div class="n"><?php echo htmlspecialchars($nick, ENT_QUOTES, 'UTF-8'); ?></div>
        <div class="jn-chips">
          <span class="jn-chipx">Lv.<?php echo $lv; ?></span>
          <?php if ($gen === 1 || $gen === 2): ?><span class="jn-chipx"><?php echo $gen === 1 ? '女' : '男'; ?><?php echo $age > 0 ? ' · ' . $age : ''; ?></span><?php endif; ?>
          <?php if ($title !== ''): ?><span class="jn-chipx t" style="background:<?php echo htmlspecialchars($tcol !== '' && $tcol !== '0' ? $tcol : '#8ab4f8', ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
          <?php if ($ip !== ''): ?><span class="jn-chipx"><?php echo htmlspecialchars($ip, ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
        </div>
      </div>
    </div>

    <div class="jn-meta" style="margin-top:10px"><?php if ($inick !== ''): ?><?php echo htmlspecialchars($inick, ENT_QUOTES, 'UTF-8'); ?> · <?php endif; ?><?php echo number_format($inte); ?> 贡献 · <?php echo number_format($cred); ?> 葫芦</div>

    <?php if ($sigt !== ''): ?><div class="jn-sig"><?php echo nl2br(htmlspecialchars($sigt, ENT_QUOTES, 'UTF-8')); ?></div><?php endif; ?>

    <div class="jn-stats">
      <a class="jn-stat" href="./friendship.php?following=true&user_id=<?php echo $uid2; ?>"><b><?php echo $cnt['following']; ?></b><i>关注</i></a>
      <a class="jn-stat" href="./friendship.php?follower=true&user_id=<?php echo $uid2; ?>"><b><?php echo $cnt['follower']; ?></b><i>粉丝</i></a>
      <a class="jn-stat" href="./mpost.php?user_id=<?php echo $uid2; ?>"><b><?php echo $cnt['post']; ?></b><i>帖子</i></a>
      <a class="jn-stat" href="./reply.php?user_id=<?php echo $uid2; ?>"><b><?php echo $cnt['comment']; ?></b><i>回复</i></a>
      <a class="jn-stat" href="./favorites.php?user_id=<?php echo $uid2; ?>"><b><?php echo $cnt['favorite']; ?></b><i>收藏</i></a>
    </div>

    <div class="jn-row" style="margin-top:12px">
      <?php if ($isMe): ?>
        <a class="jn-btn sm" href="./mpost.php">我的帖子</a>
        <a class="jn-btn sm ghost" href="./audit.php">审核帖</a>
      <?php elseif ($fs === 1 || $fs === 2): ?>
        <button class="jn-btn sm ghost" id="fbtn" data-do="unfollow"><?php echo $fs === 2 ? '互相关注' : '已关注'; ?></button>
      <?php elseif ($fs === 3 || $fs === 0): ?>
        <button class="jn-btn sm" id="fbtn" data-do="follow">关注 Ta</button>
      <?php else: ?>
        <a class="jn-btn sm ghost" href="./login.php">登录后关注</a>
      <?php endif; ?>
      <a class="jn-btn sm ghost" href="./friendship.php?follower=true&user_id=<?php echo $uid2; ?>">Ta 的粉丝</a>
    </div>
    <div class="jn-meta" id="fmsg" style="margin-top:8px;display:none"></div>
  </div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('doc', 16); ?>Ta 的帖子<span class="jn-tag">点开看</span></div>
    <a class="jn-btn block sm ghost" href="./mpost.php?user_id=<?php echo $uid2; ?>">看 <?php echo htmlspecialchars($nick, ENT_QUOTES, 'UTF-8'); ?> 的帖子列表</a>
  </div>
  <?php endif; ?>

  <div class="jn-row" style="margin-top:16px">
    <a class="jn-btn ghost sm" href="./community.php"><?php echo jn_icon('community', 15); ?>社区</a>
    <a class="jn-btn ghost sm" href="./message2.php"><?php echo jn_icon('message', 15); ?>消息</a>
  </div>
</div>
<?php if ($u): ?>
<script>
(function(){
  var b=document.getElementById('fbtn'); if(!b) return;
  var msg=document.getElementById('fmsg');
  b.addEventListener('click',function(){
    if(b.disabled) return;
    var act=b.getAttribute('data-do');
    b.disabled=true;
    var old=b.textContent;
    b.textContent='处理中…';
    fetch(location.pathname+location.search,{
      method:'POST',
      headers:{'Content-Type':'application/x-www-form-urlencoded'},
      body:'do='+encodeURIComponent(act)+'&user_id='+encodeURIComponent('<?php echo $uid2; ?>')
    }).then(function(r){return r.json();}).then(function(d){
      b.disabled=false;
      if(d && (d.status===1||d.status==='1')){
        msg.style.display='block'; msg.style.color='';
        msg.textContent=(act==='unfollow')?'已取消关注':'关注成功';
        setTimeout(function(){location.reload();},350);
      }else{
        b.textContent=old;
        msg.style.display='block'; msg.style.color='#e07878';
        msg.textContent=(d&&d.msg)?d.msg:'操作失败';
      }
    }).catch(function(){
      b.disabled=false; b.textContent=old;
      msg.style.display='block'; msg.style.color='#e07878'; msg.textContent='网络错误，再点一次';
    });
  });
})();
</script>
<?php endif; ?>
</body>
</html>
