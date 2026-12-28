<?php
/* gate.php —— 站点访问口令（可选）
 * 启用方式：在 data/gate.php 里写  <?php $JN_GATE = '你的口令';
 * 未配置时本页与守卫都不生效，站点行为与以前一致。
 */
require_once __DIR__ . '/jn_core.php';

$pass = jn_gate_pass();
$err = '';
$r = isset($_REQUEST['r']) ? (string) $_REQUEST['r'] : (isset($_GET['r']) ? (string) $_GET['r'] : '');
if ($r === '' || preg_match('#^https?://#i', $r)) $r = 'tool.php';

if ($pass === '') {
    header('Location: tool.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = isset($_POST['pass']) ? (string) $_POST['pass'] : '';
    if (hash_equals($pass, $in)) {
        @setcookie('jn_gate', hash_hmac('sha256', $pass, JN_SALT), array(
            'expires' => time() + 86400 * 30,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ));
        header('Location: ' . $r);
        exit;
    }
    $err = '口令不对';
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<title>访问验证 · 小Jn</title>
<style>
  :root { color-scheme: dark; }
  * { box-sizing: border-box; }
  body { margin:0; min-height:100vh; display:flex; align-items:center; justify-content:center;
         font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",system-ui,"PingFang SC","Microsoft YaHei",sans-serif;
         background:#0a0d11; color:#e8eef7; padding:24px; }
  body:before { content:""; position:fixed; inset:0; pointer-events:none;
         background:radial-gradient(720px 420px at 18% -10%, rgba(63,140,255,.25), transparent 70%),
                    radial-gradient(620px 380px at 92% 108%, rgba(45,212,191,.18), transparent 70%); }
  .card { position:relative; width:100%; max-width:360px; padding:26px 22px 22px; border-radius:20px;
          background:rgba(20,26,34,.78); border:1px solid rgba(120,150,190,.18);
          box-shadow:0 24px 60px rgba(0,0,0,.45); backdrop-filter:blur(18px); }
  .dot { display:inline-block; width:9px; height:9px; border-radius:50%; background:#2dd4bf; margin-right:8px;
         box-shadow:0 0 12px rgba(45,212,191,.9); }
  h1 { font-size:17px; margin:0 0 6px; font-weight:600; letter-spacing:.2px; }
  p { margin:0 0 18px; font-size:12.5px; line-height:1.65; color:#93a2b8; }
  input[type=password] { width:100%; padding:13px 14px; border-radius:12px; font-size:15px;
         background:rgba(10,14,20,.85); border:1px solid rgba(120,150,190,.22); color:#e8eef7; outline:none; }
  input[type=password]:focus { border-color:rgba(63,140,255,.75); box-shadow:0 0 0 3px rgba(63,140,255,.16); }
  button { width:100%; margin-top:14px; padding:13px; border:0; border-radius:12px; cursor:pointer;
           font-size:15px; font-weight:600; color:#fff; background:linear-gradient(135deg,#3f8cff,#5b7cff); }
  button:active { transform:translateY(1px); }
  .err { margin-top:12px; font-size:12.5px; color:#ff8a8a; }
</style>
</head>
<body>
<form class="card" method="post" action="gate.php">
  <h1><span class="dot"></span>需要访问口令</h1>
  <p>这个部署设了口令，验证一次后本浏览器 30 天内免输入。</p>
  <input type="password" name="pass" placeholder="输入访问口令" autofocus autocomplete="current-password">
  <input type="hidden" name="r" value="<?php echo htmlspecialchars($r, ENT_QUOTES); ?>">
  <button type="submit">进入</button>
  <?php if ($err !== '') echo '<div class="err">' . htmlspecialchars($err, ENT_QUOTES) . '</div>'; ?>
</form>
</body>
</html>
