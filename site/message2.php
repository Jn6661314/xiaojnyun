<?php
require_once __DIR__ . '/jn_core.php';
require_once __DIR__ . '/ui.php';

$tab = isset($_GET['tab']) ? $_GET['tab'] : 'reply';
if (!in_array($tab, array('reply', 'system', 'praise'), true)) $tab = 'reply';

/* 实测（官方 4.4.1.8 接口 message/new/list）：
   type_id=1 → contentType 101 系统通知
   type_id=2/3/4 → 恒为空，回复并不在这里
   type_id=8 → 201「赞了你的评论」+ 206「@了你 / 回复你」（内容里带 remindUsers、post）
   所以「回复我的」取 type_id=8 里的 206（以及带 @ 提醒的条目），
   「赞与关注」取同一批里的 201。以前把 reply 写成 type_id=2，接口成功但 0 条，页面就成了空白。 */
$err = ''; $datas = array(); $total = 0;
if (!jn_logged()) {
    $err = '未登录';
} else {
    $typeId = $tab === 'system' ? '1' : '8';
    $r = jn_api('message/new/list', array('type_id' => $typeId, 'start' => '0', 'count' => '60'));
    if (isset($r['status']) && $r['status'] == 1) {
        $all = isset($r['datas']) ? $r['datas'] : array();
        $total = count($all);
        $seen = array(); $f = array();
        foreach ($all as $d) {
            $ct = isset($d['contentType']) ? (int)$d['contentType'] : 0;
            $c = isset($d['content']) ? $d['content'] : array();
            if ($tab === 'system') {
                if ($ct !== 101) continue;
            } elseif ($tab === 'reply') {
                $isReply = ($ct === 206) || !empty($c['remindUsers']) || !empty($c['refComment']);
                if (!$isReply) continue;
            } else {
                if ($ct !== 201) continue;
            }
            $k = (isset($d['createTime']) ? $d['createTime'] : '') . '_' . (isset($c['commentID']) ? $c['commentID'] : mt_rand());
            if (isset($seen[$k])) continue;
            $seen[$k] = 1;
            $f[] = $d;
        }
        $datas = $f;
    } else {
        $err = (isset($r['msg']) && $r['msg'] !== '') ? $r['msg'] : '接口返回异常';
    }
}

function jn_m_text($d)
{
    $t = isset($d['content']['text']) ? $d['content']['text'] : '';
    return trim((string)$t) !== '' ? $t : '（无文本内容）';
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<meta name="theme-color" content="#0a0d11">
<title>消息 · 小Jn</title>
<?php echo jn_ui_css(); ?>
</head>
<body>
<div class="jn-wrap">
  <div class="jn-h1">消息中心</div>
  <div class="jn-sub">回复、系统通知分开显示，点哪条进哪个帖子或用户</div>

  <div class="jn-row" style="margin-top:14px;gap:8px">
    <?php
    $tabs = array(array('reply', '回复我的', 'message'), array('system', '系统通知', 'shield'), array('praise', '赞与关注', 'star'));
    foreach ($tabs as $t): $on = $tab === $t[0]; ?>
      <a class="jn-btn sm <?php echo $on ? '' : 'ghost'; ?>" href="./message2.php?tab=<?php echo $t[0]; ?>">
        <?php echo jn_icon($t[2], 14); ?><?php echo $t[1]; ?>
      </a>
    <?php endforeach; ?>
  </div>

  <?php if ($err !== ''): ?>
    <?php if ($err === '未登录'): ?>
      <div class="jn-card">
        <div class="jn-empty">还没有登录，登录后才能看消息</div>
        <a class="jn-btn block" href="./login.php">去登录</a>
      </div>
    <?php else: ?>
      <div class="jn-card"><?php echo jn_alert('读取消息失败：' . $err, 'err'); ?></div>
    <?php endif; ?>
  <?php elseif (!$datas): ?>
    <div class="jn-card">
      <div class="jn-empty"><?php echo $tab === 'system' ? '没有系统通知' : ($tab === 'reply' ? '接口这次没有返回 @我/回复 类消息' : '暂时没有新的赞或关注'); ?></div>
        <?php if ($total > 0 && $tab !== 'system'): ?><div class="jn-note" style="margin-top:10px;text-align:center">本分类共拉到 <?php echo (int)$total; ?> 条消息，但都不属于这一栏；换个标签看看</div><?php endif; ?>
    </div>
  <?php else: ?>
    <div class="jn-card tight">
      <div class="jn-card-t"><?php echo jn_icon('message', 16); ?><?php echo count($datas); ?> 条</div>
      <ul class="jn-list">
        <?php foreach ($datas as $d):
            $cu = isset($d['content']['user']) ? $d['content']['user'] : array();
            $cp = isset($d['content']['post']) ? $d['content']['post'] : array();
            $nam = isset($cu['nick']) ? $cu['nick'] : '葫芦侠';
            $ava = isset($cu['avatar']) ? $cu['avatar'] : '';
            $uid = isset($cu['userID']) ? $cu['userID'] : '';
            $pid = isset($cp['postID']) ? $cp['postID'] : '';
            $ptit = isset($cp['title']) ? $cp['title'] : '';
            $cid = isset($d['content']['commentID']) ? $d['content']['commentID'] : '';
            $seq = isset($d['content']['seq']) ? (int)$d['content']['seq'] : 0;
            $page = $seq > 0 ? (int)ceil($seq / 20) : 1;
        ?>
        <li style="padding:13px 0;border-bottom:1px solid #1c242e">
          <div style="display:flex;gap:10px;align-items:flex-start">
            <div class="jn-avatar" style="width:38px;height:38px;font-size:14px">
              <?php if ($ava !== ''): ?><img src="<?php echo htmlspecialchars($ava, ENT_QUOTES, 'UTF-8'); ?>" referrerpolicy="no-referrer" alt=""><?php else: echo htmlspecialchars(mb_substr($nam, 0, 1, 'UTF-8'), ENT_QUOTES, 'UTF-8'); endif; ?>
            </div>
            <div style="flex:1;min-width:0">
              <div style="display:flex;align-items:center;gap:8px">
                <?php if ($uid !== ''): ?>
                  <a href="./user.php?uid=<?php echo $uid; ?>" style="color:#cfe2ff;font-weight:650;font-size:13.5px"><?php echo htmlspecialchars($nam, ENT_QUOTES, 'UTF-8'); ?></a>
                <?php else: ?>
                  <span style="color:#cfe2ff;font-weight:650;font-size:13.5px"><?php echo htmlspecialchars($nam, ENT_QUOTES, 'UTF-8'); ?></span>
                <?php endif; ?>
                <?php if ($tab === 'system'): ?><span class="jn-badge">系统</span><?php endif; ?>
              </div>
              <div style="font-size:13.5px;line-height:1.55;margin-top:5px;color:#dbe4ef;word-break:break-word"><?php echo nl2br(htmlspecialchars(jn_m_text($d), ENT_QUOTES, 'UTF-8')); ?></div>
              <?php if ($pid !== '' && $tab !== 'system'): ?>
                <a href="./post.php?pid=<?php echo $pid; ?>&page=<?php echo $page; ?>" style="display:block;margin-top:7px;font-size:12.5px;color:#8fb6ff">
                  <?php echo htmlspecialchars($ptit !== '' ? mb_substr($ptit, 0, 26, 'UTF-8') : '来自帖子', ENT_QUOTES, 'UTF-8'); ?> · 查看原帖
                </a>
              <?php endif; ?>
              <div class="jn-row" style="margin-top:9px">
                <?php if ($pid !== ''): ?>
                  <a class="jn-btn sm ghost" href="./post.php?pid=<?php echo $pid; ?>&page=<?php echo $page; ?>"><?php echo jn_icon('link', 13); ?>原帖</a>
                <?php endif; ?>
                <?php if ($uid !== ''): ?>
                  <a class="jn-btn sm ghost" href="./user.php?uid=<?php echo $uid; ?>"><?php echo jn_icon('account', 13); ?>TA的主页</a>
                <?php endif; ?>
                <?php if ($pid !== '' && $cid !== ''): ?>
                  <button class="jn-btn sm ghost" type="button" data-rpid="<?php echo $pid; ?>" data-rcid="<?php echo $cid; ?>" onclick="jnReplyBox(this)">回复</button>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <div class="jn-row" style="margin-top:16px">
    <a class="jn-btn ghost sm" href="./tool.php"><?php echo jn_icon('home', 15); ?>返回面板</a>
  </div>
</div>
<script>
function jnReplyBox(btn){
  var li = btn.closest('li');
  if (!li) return;
  var old = li.querySelector('.jn-replybox');
  if (old) { old.querySelector('textarea').focus(); return; }
  var pid = btn.getAttribute('data-rpid'), cid = btn.getAttribute('data-rcid');
  var box = document.createElement('div');
  box.className = 'jn-replybox';
  box.style.cssText = 'margin-top:9px;padding:9px;background:#12181f;border-radius:12px';
  box.innerHTML = '<textarea rows="2" placeholder="回一句…" style="width:100%;box-sizing:border-box;background:#0f141a;border:1px solid #1e2833;border-radius:10px;color:#dbe6f2;padding:8px 10px;font-size:13.5px;line-height:1.6;outline:none"></textarea>'
    + '<div style="display:flex;gap:8px;align-items:center;margin-top:7px"><button class="jn-btn sm" type="button">发送</button>'
    + '<span class="jn-meta"></span></div>';
  li.appendChild(box);
  var ta = box.querySelector('textarea'), send = box.querySelector('button'), tip = box.querySelector('.jn-meta');
  ta.focus();
  send.onclick = function(){
    var v = (ta.value || '').trim();
    if (v.length < 2) { tip.textContent = '太短了'; return; }
    send.disabled = true; tip.textContent = '发送中…';
    fetch('./cmt.php?act=comment', {
      method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
      body:'post_id='+encodeURIComponent(pid)+'&comment_id='+encodeURIComponent(cid)+'&text='+encodeURIComponent(v)
    }).then(function(r){return r.json();}).then(function(j){
      if (j && j.ok) { tip.textContent = j.msg || '发出去了'; send.textContent='已回'; send.disabled=true;
        setTimeout(function(){ box.remove(); btn.textContent='已回'; btn.disabled=true; }, 1200);
      } else { send.disabled = false; tip.textContent = (j && j.msg) || '没发出去'; }
    }).catch(function(){ send.disabled = false; tip.textContent = '网络断了'; });
  };
}
</script>
</body>
</html>
