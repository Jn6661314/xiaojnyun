<?php
require_once __DIR__ . '/jn_core.php';
require_once __DIR__ . '/ui.php';

$msg = ''; $msgType = 'info';
$logs = array();

$action = isset($_POST['action']) ? $_POST['action'] : (isset($_GET['act']) ? $_GET['act'] : '');

/* 切换账号：用本地存的密码重新登录（官方 key 会被新登录顶掉） */
if ($action === 'switch' && !empty($_GET['acc'])) {
    $r = jn_acc_switch($_GET['acc']);
    if (isset($r['status']) && $r['status'] == 1) {
        $f = jn_user_fields($r);
        $msg = '已切换到 ' . ($f['nick'] !== '' ? $f['nick'] : $_GET['acc']); $msgType = 'ok';
    } else {
        $msg = '切换失败：' . (isset($r['msg']) ? $r['msg'] : '未知原因'); $msgType = 'err';
    }
}

if ($action === 'del' && !empty($_GET['acc'])) {
    jn_acc_del($_GET['acc']);
    $msg = '已删除 ' . $_GET['acc'];
}

if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $acc = trim($_POST['account']);
    $pwd = trim($_POST['password']);
    if ($acc === '' || $pwd === '') {
        $msg = '手机号和密码都要填'; $msgType = 'err';
    } else {
        $r = jn_login($acc, $pwd);
        if (isset($r['status']) && $r['status'] == 1) {
            $f = jn_user_fields($r);
            jn_acc_save($acc, $pwd, array('uid' => $f['uid'], 'nick' => $f['nick'] !== '' ? $f['nick'] : $acc, 'level' => $f['level']));
            $msg = '登录成功并已保存：' . ($f['nick'] !== '' ? $f['nick'] : $acc); $msgType = 'ok';
        } else {
            $msg = '登录失败：' . (isset($r['msg']) ? $r['msg'] : '官方返回异常'); $msgType = 'err';
        }
    }
}

/* 批量登录：逐行「手机号 密码」，逐个校验后入库，停在最后一个成功的账号 */
if ($action === 'batch' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $lines = preg_split('/[\r\n]+/', trim($_POST['bulk']));
    $okN = 0; $failN = 0;
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || mb_strpos($line, '#') === 0) continue;
        $parts = preg_split('/[\s,，|\t]+/', $line);
        if (count($parts) < 2) {
            $logs[] = array($line, false, '格式不对（应为：手机号 密码）'); $failN++; continue;
        }
        $acc = $parts[0]; $pwd = $parts[1];
        $r = jn_login($acc, $pwd);
        if (isset($r['status']) && $r['status'] == 1) {
            $f = jn_user_fields($r);
            jn_acc_save($acc, $pwd, array('uid' => $f['uid'], 'nick' => $f['nick'] !== '' ? $f['nick'] : $acc, 'level' => $f['level']));
            $logs[] = array($acc . ' · ' . $f['nick'], true, '登录成功，已入库'); $okN++;
        } else {
            $logs[] = array($acc, false, isset($r['msg']) && $r['msg'] !== '' ? $r['msg'] : '登录失败'); $failN++;
        }
        usleep(400000);
    }
    $msg = '批量登录完成：成功 ' . $okN . ' 个，失败 ' . $failN . ' 个';
    $msgType = $failN === 0 ? 'ok' : 'info';
}

$accs = jn_acc_all();
$curId = jn_uid(); $curName = jn_name();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<meta name="theme-color" content="#0a0d11">
<title>账号管理 · 小Jn</title>
<?php echo jn_ui_css(); ?>
</head>
<body>
<div class="jn-wrap">
  <div class="jn-h1">账号管理</div>
  <div class="jn-sub">批量登录 · 一键切换 · 密码加密只存本机 · <b>只对当前浏览器可见</b></div>

  <?php if ($msg !== ''): ?><?php echo jn_alert($msg, $msgType); ?><?php endif; ?>

  <?php if ($logs): ?>
    <div class="jn-card tight">
      <div class="jn-card-t"><?php echo jn_icon('clock', 16); ?>本次批量结果</div>
      <ul class="jn-list">
        <?php foreach ($logs as $l): ?>
          <li class="jn-item">
            <span class="jn-badge <?php echo $l[1] ? 'g' : 'r'; ?>"><?php echo $l[1] ? '成功' : '失败'; ?></span>
            <div class="main"><div class="t"><?php echo htmlspecialchars($l[0], ENT_QUOTES, 'UTF-8'); ?></div>
              <div class="s"><?php echo htmlspecialchars($l[2], ENT_QUOTES, 'UTF-8'); ?></div></div>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('users', 17); ?>已存账号<span class="jn-tag"><?php echo count($accs); ?> 个</span></div>
    <?php if (!$accs): ?>
      <div class="jn-empty">还没有保存任何账号，用下面的入口添加</div>
    <?php else: ?>
      <ul class="jn-list">
        <?php foreach ($accs as $it): $isCur = ((string)$it['uid'] === (string)$curId && $curId !== ''); ?>
          <li class="jn-item">
            <div class="main">
              <div class="t"><?php echo htmlspecialchars($it['nick'] !== '' ? $it['nick'] : $it['account'], ENT_QUOTES, 'UTF-8'); ?>
                <?php if ($isCur): ?><span class="jn-badge g">当前</span><?php endif; ?></div>
              <div class="s"><?php echo htmlspecialchars($it['account'], ENT_QUOTES, 'UTF-8'); ?>
                <?php if (!empty($it['uid'])): ?> · UID <?php echo $it['uid']; ?><?php endif; ?>
                <?php if (!empty($it['level'])): ?> · Lv.<?php echo $it['level']; ?><?php endif; ?></div>
            </div>
            <?php if (!$isCur): ?>
              <a class="jn-btn sm" href="./accounts.php?act=switch&acc=<?php echo urlencode($it['account']); ?>"
                 onclick="return confirm('切换到该账号？当前登录会退出。')">切换</a>
            <?php endif; ?>
            <a class="jn-btn sm ghost" href="./accounts.php?act=del&acc=<?php echo urlencode($it['account']); ?>"
               onclick="return confirm('从本机删除这个账号？不影响官方账号本身。')"><?php echo jn_icon('trash', 14); ?></a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <div class="jn-note" style="margin-top:11px">当前登录：<?php echo $curName !== '' ? htmlspecialchars($curName, ENT_QUOTES, 'UTF-8') : '未登录'; ?></div>
  </div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('plus', 17); ?>添加单个账号</div>
    <form method="post">
      <input type="hidden" name="action" value="add">
      <div class="jn-field"><label>手机号</label>
        <input type="tel" name="account" inputmode="numeric" placeholder="17800000000" autocomplete="username"></div>
      <div class="jn-field"><label>密码</label>
        <input type="password" name="password" placeholder="葫芦侠登录密码" autocomplete="current-password"></div>
      <div class="jn-row" style="margin-top:13px"><button class="jn-btn block" type="submit">登录并保存</button></div>
    </form>
  </div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('spark', 17); ?>批量登录<span class="jn-tag">一行一个</span></div>
    <form method="post">
      <input type="hidden" name="action" value="batch">
      <div class="jn-field">
        <label>每行一个账号，格式：手机号 密码</label>
        <textarea name="bulk" placeholder="13800138000 your_password&#10;13900139000 password2&#10;# 以 # 开头的行会跳过"></textarea>
      </div>
      <div class="jn-row" style="margin-top:13px"><button class="jn-btn block ok" type="submit">开始批量登录</button></div>
    </form>
    <div class="jn-note" style="margin-top:10px">
      官方同账号只允许一个登录态，逐个登录会互相顶掉：批量登录是把凭据校验后存进本机账号池，想用哪个再点「切换」（等于重新登录该账号）。
      密码用 AES 加密后写入本机 data/acc.php，不上传任何服务器。
    </div>
  </div>

  <div class="jn-row" style="margin-top:16px">
    <a class="jn-btn ghost sm" href="./tool.php"><?php echo jn_icon('home', 15); ?>返回面板</a>
  </div>
</div>
</body>
</html>
