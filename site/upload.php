<?php require_once __DIR__ . '/jn_core.php'; ?>
<?php require_once __DIR__ . '/ui.php'; ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<meta name="theme-color" content="#0a0d11">
<title>图片上传 · 小Jn</title>
<?php echo jn_ui_css(); ?>
<style>
.up-in{width:100%;box-sizing:border-box;color:#9fb0c4;font-size:12.5px}
.up-grid{display:flex;gap:8px;overflow-x:auto;margin-top:10px}
.up-cell{position:relative;flex:0 0 auto}
.up-cell img{width:84px;height:84px;object-fit:cover;border-radius:10px;border:1px solid #24303c}
.up-cell .st{font-size:10px;text-align:center;margin-top:3px}
.up-ok{color:#5fbf7f}.up-bad{color:#e0534f}
</style>
</head>
<body>
<div class="jn-wrap">

  <h1 class="jn-h1">图片上传</h1>
  <div class="jn-sub">选图 → 上传 → 拿到直链，可贴进帖子正文</div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('doc', 17); ?>选图上传<span class="jn-tag">≤ 8MB / 张</span></div>
    <div class="jn-row" style="gap:8px;align-items:center">
      <input id="files" class="up-in" type="file" accept="image/*" multiple>
      <span class="jn-badge" id="cnt">0 / 9</span>
    </div>
    <div id="prev" class="up-grid"></div>
    <div class="jn-row" style="gap:8px;margin-top:12px">
      <button class="jn-btn" type="button" onclick="upAll(this)">开始上传</button>
      <button class="jn-btn ghost" type="button" onclick="copyAll()">复制全部链接</button>
    </div>
    <div class="jn-sub" style="margin-top:8px;font-size:12px">部署在公网时链接可直接外链；APK 内是本机地址，只供自己查看。</div>
  </div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('shield', 17); ?>官方图床通道<span class="jn-tag">可选</span></div>
    <div class="jn-sub">走官方 <code>upload/token</code> 取七牛签名直传，能拿到文件 key；该桶为私有视频桶，帖子图 CDN 未必放行。</div>
    <label style="display:flex;align-items:center;gap:8px;margin-top:12px;font-size:13px;color:var(--tx2)">
      <input type="checkbox" id="useHlx" style="width:17px;height:17px;accent-color:#3f8cff"> 使用官方通道上传
    </label>
  </div>

  <div class="jn-card">
    <div class="jn-row"><a class="jn-btn ghost sm block" href="./water.php">去写图文帖</a><a class="jn-btn ghost sm block" href="./tool.php">返回面板</a></div>
  </div>
</div>
<script>
var files = [], MAX = 9, links = [];
function toast(t){
  var d = document.createElement('div');
  d.textContent = t;
  d.style.cssText = 'position:fixed;left:50%;bottom:9%;transform:translateX(-50%);background:rgba(28,32,40,.95);color:#fff;padding:11px 18px;border-radius:12px;font-size:13.5px;z-index:9999';
  document.body.appendChild(d);
  setTimeout(function(){ d.remove(); }, 2000);
}
function render(){
  var box = document.getElementById('prev');
  box.innerHTML = files.map(function(f, i){
    return '<div class="up-cell">' +
      '<img src="' + f.thumb + '">' +
      (f.link ? '<div class="st up-ok">已上传</div>' : (f.err ? '<div class="st up-bad">失败</div>' : '')) +
      '<button type="button" onclick="del(' + i + ')" style="position:absolute;top:-6px;right:-6px;width:22px;height:22px;border-radius:50%;border:0;background:#e0534f;color:#fff;font-size:13px;line-height:1">×</button>' +
      '</div>';
  }).join('');
  document.getElementById('cnt').textContent = files.length + ' / ' + MAX;
}
function del(i){ files.splice(i, 1); render(); }
document.getElementById('files').addEventListener('change', function(e){
  Array.prototype.slice.call(e.target.files || []).forEach(function(f){
    if (files.length >= MAX) return;
    var rd = new FileReader();
    rd.onload = function(){ files.push({ thumb: rd.result, name: f.name }); render(); };
    rd.readAsDataURL(f);
  });
  e.target.value = '';
});
function b64ToBlob(d){
  var p = d.split(','), mime = p[0].match(/:(.*?);/)[1];
  var bin = atob(p[1]), arr = new Uint8Array(bin.length);
  for (var i = 0; i < bin.length; i++) arr[i] = bin.charCodeAt(i);
  return new Blob([arr], { type: mime });
}
function upAll(btn){
  if (!files.length) { toast('先选图片'); return; }
  var mode = document.getElementById('useHlx').checked ? 'hlx' : 'site';
  var i = 0, ok = 0, bad = 0;
  btn.disabled = true; links = [];
  (function next(){
    if (i >= files.length) {
      btn.disabled = false; btn.textContent = '开始上传';
      toast('完成：成功 ' + ok + (bad ? '，失败 ' + bad : ''));
      return;
    }
    var f = files[i], fd = new FormData();
    fd.append('file', b64ToBlob(f.thumb), f.name || ('img' + i + '.png'));
    fd.append('mode', mode);
    fetch('upl.php', { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function(r){ return r.json(); })
      .then(function(j){
        if (j && j.ok) { f.link = j.url; links.push(j.url); ok++; }
        else { f.err = (j && j.msg) || '失败'; bad++; }
      })
      .catch(function(){ f.err = '网络错误'; bad++; })
      .then(function(){ i++; btn.textContent = '上传中 ' + i + '/' + files.length; render(); setTimeout(next, 120); });
  })();
}
function copyAll(){
  if (!links.length) { toast('还没有上传成功的图片'); return; }
  var txt = links.join('\n');
  if (navigator.clipboard) navigator.clipboard.writeText(txt).then(function(){ toast('已复制 ' + links.length + ' 条链接'); });
  else { var t = document.createElement('textarea'); t.value = txt; document.body.appendChild(t); t.select(); document.execCommand('copy'); t.remove(); toast('已复制'); }
}
</script>
</body>
</html>
