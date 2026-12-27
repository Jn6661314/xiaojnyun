<?php header('Content-Type: text/html; charset=utf-8'); ?>
<!DOCTYPE html><html><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>滑块测试</title></head>
<body style="background:#111;color:#eee;font:14px sans-serif">
<h3 id="s">loading</h3>
<script src="https://turing.captcha.qcloud.com/TCaptcha.js"></script>
<script>
window.__log = [];
try {
  window.cap = new TencentCaptcha('2054854677', function(res){
    window.__log.push(JSON.stringify(res));
    document.getElementById('s').textContent = 'callback ' + JSON.stringify(res).slice(0,200);
  });
  window.cap.show();
  document.getElementById('s').textContent = 'sdk ok, shown';
} catch(e) {
  document.getElementById('s').textContent = 'ERR ' + e.message;
}
</script>
</body></html>
