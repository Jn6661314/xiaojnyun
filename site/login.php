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

$err = '';
if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }
$mode = isset($_POST['mode']) ? $_POST['mode'] : 'pwd';
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'pwd';
if ($mode === 'captcha') $tab = 'captcha';
if (!in_array($tab, array('pwd', 'captcha'), true)) $tab = 'pwd';
$saved = jn_acc_all();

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
                jn_acc_save($acc, $pwd, array('uid' => $f['uid'], 'nick' => $f['nick'] !== '' ? $f['nick'] : $acc, 'level' => $f['level']));
            }
            header('Location: ./tool.php');
            exit;
        }
        $err = isset($r['msg']) ? $r['msg'] : '';
        if ($err === '' || $err === null) $err = '登录失败（官方返回异常）';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $mode === 'captcha') {
    $acc = trim($_POST['account']);
    $pwd = trim($_POST['password']);
    $code = isset($_POST['code']) ? strtoupper(trim($_POST['code'])) : '';
    $sc = isset($_SESSION['verifycode']) ? strtoupper(trim($_SESSION['verifycode'])) : '';
    if ($acc === '' || $pwd === '') {
        $err = '请填写手机号和密码';
    } elseif ($sc === '') {
        $err = '验证码已过期，点一下图片换一张再填';
    } elseif ($code === '' || $code !== $sc) {
        $err = '验证码不对，换一张图片再试';
    } else {
        unset($_SESSION['verifycode']);
        $r = jn_login($acc, $pwd);
        if (isset($r['status']) && $r['status'] == 1 && !empty($r['_key'])) {
            $f = jn_user_fields($r);
            if (!empty($_POST['remember'])) {
                jn_acc_save($acc, $pwd, array('uid' => $f['uid'], 'nick' => $f['nick'] !== '' ? $f['nick'] : $acc, 'level' => $f['level']));
            }
            header('Location: ./tool.php');
            exit;
        }
        $err = isset($r['msg']) ? $r['msg'] : '';
        if ($err === '' || $err === null) $err = '登录失败（官方返回异常）';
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
      <a class="jn-btn sm <?php echo $tab === 'captcha' ? '' : 'ghost'; ?>" href="./login.php?force=1&tab=captcha" style="flex:1">验证码登录</a>
      <a class="jn-btn sm ghost" href="javascript:void(0)" onclick="jnSliderLogin()" style="flex:1">滑块登录</a>
    </div>

    <?php if ($tab === 'captcha'): ?>
    <form method="post">
      <input type="hidden" name="mode" value="captcha">
      <div class="jn-field">
        <label>手机号 / 账号</label>
        <input type="tel" name="account" inputmode="numeric" autocomplete="username" placeholder="请输入手机号"
          value="<?php echo isset($_POST['account']) ? htmlspecialchars($_POST['account'], ENT_QUOTES, 'UTF-8') : ''; ?>">
      </div>
      <div class="jn-field">
        <label>密码</label>
        <input type="password" name="password" autocomplete="current-password" placeholder="请输入葫芦侠密码">
      </div>
      <div class="jn-field">
        <label>图片验证码</label>
        <div style="display:flex;gap:9px;align-items:center">
          <input type="text" name="code" inputmode="numeric" maxlength="4" autocomplete="off" placeholder="右边图里的 4 位数字" style="flex:1;min-width:0">
          <img id="jnCode" src="./verifycode.php?t=<?php echo time(); ?>" alt="验证码"
               onclick="this.src='./verifycode.php?t='+Date.now()"
               style="height:44px;width:auto;min-width:106px;border-radius:10px;border:1px solid #2b3a4d;background:#fff;cursor:pointer">
        </div>
        <div class="jn-note" style="margin-top:6px">看不清就点图片换一张；填错只是验证码过期，不影响账号</div>
      </div>
      <label style="display:flex;align-items:center;gap:8px;margin-top:14px;font-size:13px;color:var(--tx2)">
        <input type="checkbox" name="remember" value="1" checked style="width:17px;height:17px;accent-color:#3f8cff">
        保存到本机账号池（可在「账号管理」里一键切换）
      </label>
      <button class="jn-btn block" type="submit" style="margin-top:16px;padding:13px">验证码登录</button>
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

    <?php if ($err !== ''): ?><?php echo jn_alert($err, 'err'); ?><?php endif; ?>

    <div style="margin-top:14px">
      <?php echo jn_alert('「滑块登录」会先弹出腾讯滑块，划过后用上面填写的手机号和密码完成登录；滑块只是为了拦住脚本爆破，官方接口本身不校验票据。网络无法加载滑块组件时，直接点蓝色「登录」按钮即可。', 'info'); ?>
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
    账号密码只在本机内置服务器内处理，不上传任何第三方；<br>
    频繁失败多为官方风控限频，等几分钟再试。
  </div>
</div>

<script src="https://turing.captcha.qcloud.com/TCaptcha.js"></script>
<script>
function jnToast(msg){
  var d = document.createElement('div');
  d.textContent = msg;
  d.style.cssText = 'position:fixed;left:50%;bottom:9%;transform:translateX(-50%);background:rgba(28,32,40,.95);color:#fff;padding:11px 18px;border-radius:12px;font-size:13.5px;z-index:9999;box-shadow:0 6px 24px rgba(0,0,0,.4)';
  document.body.appendChild(d);
  setTimeout(function(){ d.style.opacity='0'; d.style.transition='opacity .3s'; }, 1800);
  setTimeout(function(){ d.remove(); }, 2200);
}
function jnSliderLogin(){
  var f = document.querySelector('form');
  if (!f) return;
  var acc = (f.account && f.account.value || '').trim();
  var pwd = (f.password && f.password.value || '').trim();
  if (!acc || !pwd) { jnToast('先把手机号和密码填好，再划滑块'); return; }
  if (typeof TencentCaptcha === 'undefined') { jnToast('滑块组件没加载出来，直接点蓝色登录按钮'); return; }
  var cap = new TencentCaptcha('2054854677', function(res){
    if (res && res.ret === 0) {
      var t = document.createElement('input');
      t.type = 'hidden'; t.name = 'tc_ticket'; t.value = res.ticket || '';
      f.appendChild(t);
      var r = document.createElement('input');
      r.type = 'hidden'; r.name = 'tc_randstr'; r.value = res.randstr || '';
      f.appendChild(r);
      jnToast('滑块通过，正在登录…');
      f.submit();
    } else {
      jnToast('滑块未通过，可再试一次');
    }
  });
  try { cap.show(); } catch (e) { jnToast('滑块异常：' + e.message); }
}
</script>
</body>
</html>
