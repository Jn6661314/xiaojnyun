<?php
require_once __DIR__ . '/jn_core.php';
require_once __DIR__ . '/ui.php';

if (isset($_GET['logout'])) {
    jn_logout();
    header('Location: ./login.php');
    exit;
}
if (jn_logged() && !isset($_GET['force'])) {
    header('Location: ./tool.php');
    exit;
}

/* ---------- 发短信验证码（AJAX）----------
   前端先让用户划一次腾讯滑块，拿到 ticket / randstr 再提交到这里；
   官方 vcode/send 会校验这张票据，所以这一步必须真人操作。 */
if (isset($_GET['act']) && $_GET['act'] === 'sendcode') {
    header('Content-Type: application/json; charset=utf-8');
    $phone = isset($_POST['phone']) ? trim((string)$_POST['phone']) : '';
    $ticket = isset($_POST['ticket']) ? (string)$_POST['ticket'] : '';
    $randstr = isset($_POST['randstr']) ? (string)$_POST['randstr'] : '';
    $r = jn_send_vcode($phone, $ticket, $randstr, '1', isset($_POST['voice']) && $_POST['voice'] ? '2' : '1');
    if (isset($r['status']) && $r['status'] == 1) {
        echo json_encode(array('ok' => true, 'msg' => '验证码已经发到 ' . substr($phone, 0, 3) . '****' . substr($phone, -4), 'wait' => 60), JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode(array('ok' => false, 'msg' => isset($r['msg']) ? $r['msg'] : '发送失败'), JSON_UNESCAPED_UNICODE);
    }
    exit;
}

$err = '';
if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }
$mode = isset($_POST['mode']) ? $_POST['mode'] : 'pwd';
$tab = isset($_GET['tab']) ? $_GET['tab'] : ($mode === 'sms' ? 'sms' : 'pwd');
if (!in_array($tab, array('pwd', 'sms'), true)) $tab = 'pwd';
$saved = jn_acc_all();
$smsSent = isset($_GET['sent']) ? trim((string)$_GET['sent']) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $mode === 'pwd') {
    $acc = trim($_POST['account']);
    $pwd = trim($_POST['password']);
    if ($acc === '' || $pwd === '') {
        $err = '请填写手机号和密码';
    } else {
        $r = jn_login($acc, $pwd);
        if (isset($r['status']) && $r['status'] == 1 && !empty($r['_key'])) {
            $f = jn_user_fields($r);
            if (!empty($_POST['remember'])) {
                jn_acc_save($acc, $pwd, array('uid' => $f['uid'], 'nick' => $f['nick'] !== '' ? $f['nick'] : $acc, 'level' => $f['level'], 'key' => $r['_key']));
            }
            header('Location: ./tool.php');
            exit;
        }
        $err = isset($r['msg']) ? $r['msg'] : '';
        if ($err === '' || $err === null || $err === '登录失败,请重新登录') $err = '手机号或密码不对（官方只回一句「登录失败」，不区分是哪一项）';
    }
}

$errDetail = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $mode === 'sms') {
    $acc = trim($_POST['account']);
    $code = trim($_POST['code']);
    if ($acc === '' || $code === '') {
        $err = '手机号和短信验证码都要填';
    } else {
        $r = jn_login_vcode($acc, $code);
        if (isset($r['status']) && $r['status'] == 1 && !empty($r['_key'])) {
            $f = jn_user_fields($r);
            if (!empty($_POST['remember'])) {
                /* 短信登录拿不到密码，池里存令牌，切号时直接用令牌换登录态 */
                jn_acc_save($acc, '', array('uid' => $f['uid'], 'nick' => $f['nick'] !== '' ? $f['nick'] : $acc, 'level' => $f['level'], 'key' => $r['_key']));
            }
            header('Location: ./tool.php');
            exit;
        }
        $err = isset($r['msg']) ? $r['msg'] : '登录失败';
        if (!empty($r['detail'])) $errDetail = (string)$r['detail'];
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<meta name="theme-color" content="#0a0d11">
<title>登录 · 小Jn</title>
<?php echo jn_ui_css(); ?>
</head>
<body>
<div class="jn-wrap" style="max-width:440px;padding-top:26px">

  <div style="text-align:center;margin:8px 0 20px">
    <div style="width:64px;height:64px;margin:0 auto 12px;border-radius:20px;display:flex;align-items:center;justify-content:center;
      background:linear-gradient(150deg,#1e4777,#12324f);border:1px solid #2b4a68;color:#9ec7ff"><?php echo jn_icon('shield', 30); ?></div>
    <div class="jn-h1" style="margin:0">葫芦侠登录</div>
    <div class="jn-sub" style="margin-top:5px">登录一次即可浏览、签到、收藏、点赞、看消息</div>
  </div>

  <div class="jn-card">
    <div class="jn-row" style="gap:7px;margin-bottom:14px">
      <a class="jn-btn sm <?php echo $tab === 'pwd' ? '' : 'ghost'; ?>" href="./login.php?force=1&tab=pwd" style="flex:1">密码登录</a>
      <a class="jn-btn sm <?php echo $tab === 'sms' ? '' : 'ghost'; ?>" href="./login.php?force=1&tab=sms" style="flex:1">短信验证码</a>
    </div>

    <?php if ($tab === 'sms'): ?>
    <form method="post" id="smsForm">
      <input type="hidden" name="mode" value="sms">
      <div class="jn-field">
        <label>手机号</label>
        <input type="tel" name="account" id="smsPhone" inputmode="numeric" maxlength="11" autocomplete="username" placeholder="11 位手机号"
          value="<?php echo isset($_POST['account']) ? htmlspecialchars($_POST['account'], ENT_QUOTES, 'UTF-8') : ''; ?>">
      </div>
      <div class="jn-field">
        <label>短信验证码</label>
        <div style="display:flex;gap:9px;align-items:center">
          <input type="tel" name="code" id="smsCode" inputmode="numeric" maxlength="8" autocomplete="one-time-code" placeholder="手机收到的验证码" style="flex:1;min-width:0">
          <button class="jn-btn sm ghost" type="button" id="getCode" onclick="jnSendCode(false)" style="white-space:nowrap;min-width:104px">获取验证码</button>
        </div>
        <div style="margin-top:6px;text-align:right"><a href="javascript:;" onclick="jnSendCode(true)" style="font-size:12px;color:#6d8298">收不到短信？改用语音验证码（电话播报）</a></div>
        <div class="jn-note" style="margin-top:6px" id="smsTip">点「获取验证码」会先弹一次滑动验证（官方要求），划过后短信就发到你手机</div>
      </div>
      <label style="display:flex;align-items:center;gap:8px;margin-top:14px;font-size:13px;color:var(--tx2)">
        <input type="checkbox" name="remember" value="1" checked style="width:17px;height:17px;accent-color:#3f8cff">
        保存到本机账号池（可在「账号管理」里一键切换）
      </label>
      <button class="jn-btn block" type="submit" style="margin-top:16px;padding:13px">登录</button>
    </form>
    <?php else: ?>

    <form method="post">
      <input type="hidden" name="mode" value="pwd">
      <div class="jn-field">
        <label>手机号 / 账号</label>
        <input type="tel" name="account" inputmode="numeric" autocomplete="username" placeholder="请输入手机号"
          value="<?php echo isset($_POST['account']) ? htmlspecialchars($_POST['account'], ENT_QUOTES, 'UTF-8') : ''; ?>">
      </div>
      <div class="jn-field">
        <label>密码</label>
        <input type="password" name="password" autocomplete="current-password" placeholder="请输入葫芦侠密码">
      </div>
      <label style="display:flex;align-items:center;gap:8px;margin-top:14px;font-size:13px;color:var(--tx2)">
        <input type="checkbox" name="remember" value="1" checked style="width:17px;height:17px;accent-color:#3f8cff">
        保存到本机账号池（可在「账号管理」里一键切换）
      </label>
      <button class="jn-btn block" type="submit" style="margin-top:16px;padding:13px">登录</button>
    </form>
    <?php endif; ?>

    <?php if ($err !== ''): ?><?php echo jn_alert($err, 'err'); ?>
    <?php if (!empty($errDetail)): ?>
    <details style="margin:-6px 0 12px;font-size:11.5px;line-height:1.7;color:#7f93a8">
      <summary style="cursor:pointer;color:#5f7488">失败原因（官方逐条返回）</summary>
      <div style="margin-top:6px;word-break:break-all"><?php echo htmlspecialchars($errDetail); ?></div>
    </details>
    <?php endif; ?>
    <?php endif; ?>

    <div style="margin-top:14px">
      <?php echo jn_alert('短信通道用的是官方 vcode/send 接口，走官方行为验证码（AppID 2054854677），所以需要你亲手划一次；票据只对这一次发码有效，过期就再划一次。', 'info'); ?>
    </div>
  </div>

  <?php if ($saved): ?>
    <div class="jn-card">
      <div class="jn-card-t"><?php echo jn_icon('users', 16); ?>本机已存账号<span class="jn-tag">点一下直接登录</span></div>
      <ul class="jn-list">
        <?php foreach ($saved as $it): ?>
          <li class="jn-item">
            <div class="main">
              <div class="t"><?php echo htmlspecialchars($it['nick'] !== '' ? $it['nick'] : $it['account'], ENT_QUOTES, 'UTF-8'); ?></div>
              <div class="s"><?php echo htmlspecialchars($it['account'], ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
            <a class="jn-btn sm" href="./accounts.php?act=switch&acc=<?php echo urlencode($it['account']); ?>">登录</a>
          </li>
        <?php endforeach; ?>
      </ul>
      <div class="jn-row" style="margin-top:12px"><a class="jn-btn ghost sm block" href="./accounts.php">账号管理 / 批量登录</a></div>
    </div>
  <?php endif; ?>

  <div class="jn-note" style="margin-top:16px;text-align:center">
    账号信息只在本机内置服务器内处理，不上传任何第三方；<br>
    频繁失败多为官方风控限频，等几分钟再试。
  </div>
</div>

<script src="https://turing.captcha.qcloud.com/TCaptcha.js"></script>
<script>
function jnToast(msg){
  var d = document.createElement('div');
  d.textContent = msg;
  d.style.cssText = 'position:fixed;left:50%;bottom:9%;transform:translateX(-50%);background:rgba(28,32,40,.95);color:#fff;padding:11px 18px;border-radius:12px;font-size:13.5px;z-index:9999;box-shadow:0 6px 24px rgba(0,0,0,.4);max-width:84vw;text-align:center';
  document.body.appendChild(d);
  setTimeout(function(){ d.style.opacity='0'; d.style.transition='opacity .3s'; }, 2200);
  setTimeout(function(){ d.remove(); }, 2600);
}
var counting = false;
function jnSendCode(voice){
  if (counting) return;
  var phoneEl = document.getElementById('smsPhone');
  var phone = (phoneEl && phoneEl.value || '').trim();
  if (!/^1\d{10}$/.test(phone)) { jnToast('先填 11 位手机号'); if (phoneEl) phoneEl.focus(); return; }
  if (typeof TencentCaptcha === 'undefined') { jnToast('滑块组件没加载出来，检查网络后重试'); return; }
  var cap = new TencentCaptcha('2054854677', function(res){
    if (!res || res.ret !== 0 || !res.ticket) { jnToast('滑块没过，再划一次'); return; }
    jnToast(voice ? '滑块通过，正在申请语音验证码…' : '滑块通过，正在发短信…');
    var body = 'phone=' + encodeURIComponent(phone)
      + '&ticket=' + encodeURIComponent(res.ticket || '')
      + '&randstr=' + encodeURIComponent(res.randstr || '')
      + (voice ? '&voice=1' : '');
    fetch('./login.php?act=sendcode', {
      method: 'POST',
      credentials: 'same-origin',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: body
    }).then(function(r){ return r.json(); }).then(function(j){
      if (j && j.ok) {
        var tip = document.getElementById('smsTip');
        if (tip) tip.textContent = voice ? '语音验证码会打你电话播报，接起来听 6 位数字' : (j.msg || '验证码已发送');
        jnToast(j.msg || '验证码已发送');
        var btn = document.getElementById('getCode');
        var left = j.wait || 60;
        counting = true;
        btn.disabled = true;
        btn.textContent = left + ' 秒后重发';
        var timer = setInterval(function(){
          left--;
          if (left <= 0) {
            clearInterval(timer); counting = false;
            btn.disabled = false; btn.textContent = '重新获取';
          } else {
            btn.textContent = left + ' 秒后重发';
          }
        }, 1000);
        var codeEl = document.getElementById('smsCode');
        if (codeEl) codeEl.focus();
      } else {
        jnToast((j && j.msg) || '发送失败');
      }
    }).catch(function(){ jnToast('网络异常，没发出去'); });
  });
  try { cap.show(); } catch (e) { jnToast('滑块异常：' + e.message); }
}
</script>
</body>
</html>
