<?php require_once __DIR__ . '/jn_core.php'; ?>
<?php require_once __DIR__ . '/ui.php'; ?>
<?php require_once __DIR__ . '/pubjs.php'; ?>
<?php
$posts = array(); $ai_err = ''; $genDone = false; $style = '日常'; $n = 5;
$poolsCid = 2;
foreach (jn_cats_all() as $__cid => $__nm) { if (trim((string)$__nm) === '泳池') { $poolsCid = (int)$__cid; break; } }

/* 一键发布：标题 + 正文直接发到泳池（APK 内走官方原生签名，网页版会回“签名桥未启动”） */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['act']) && $_POST['act'] === 'publish') {
    header('Content-Type: application/json; charset=utf-8');
    if (!jn_logged()) { echo json_encode(array('ok' => false, 'msg' => '未登录'), JSON_UNESCAPED_UNICODE); exit; }
    $title = trim((string)(isset($_POST['title']) ? $_POST['title'] : ''));
    $body = trim((string)(isset($_POST['body']) ? $_POST['body'] : ''));
    if ($title === '' || $body === '') { echo json_encode(array('ok' => false, 'msg' => '标题和正文都要有'), JSON_UNESCAPED_UNICODE); exit; }
    if (mb_strlen($title, 'UTF-8') < 2) { echo json_encode(array('ok' => false, 'msg' => '标题太短了'), JSON_UNESCAPED_UNICODE); exit; }
    if (mb_strlen($body, 'UTF-8') < 2) { echo json_encode(array('ok' => false, 'msg' => '正文太短了'), JSON_UNESCAPED_UNICODE); exit; }
    $r = jn_post_create($title, $body, '', $poolsCid, 0);
    if (isset($r['status']) && $r['status'] == 1) {
        $pid = '';
        foreach (array('postID', 'postId', 'id') as $k) { if (!empty($r[$k])) { $pid = (string)$r[$k]; break; } }
        echo json_encode(array(
            'ok' => true,
            'msg' => '已发到泳池',
            /* 页内跳转用 App 自己的帖子页，别把人丢到网页版去 */
            'url' => $pid !== '' ? ('./post.php?post_id=' . $pid) : '',
            'web' => $pid !== '' ? ('https://floor.huluxia.com/post/detail?post_id=' . $pid) : '',
            'pid' => $pid,
        ), JSON_UNESCAPED_UNICODE);
    } else {
        $msg = isset($r['msg']) ? trim((string)$r['msg']) : '';
        if ($msg === '') $msg = '发布失败';
        echo json_encode(array('ok' => false, 'msg' => $msg), JSON_UNESCAPED_UNICODE);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['act']) && $_POST['act'] === 'gen') {
    $genDone = true;
    $n = isset($_POST['n']) ? (int)$_POST['n'] : 5;
    $style = isset($_POST['style']) ? trim((string)$_POST['style']) : '日常';
    if ($style === '') $style = '日常';
    $r = jn_gen_posts($n, $style);
    $posts = $r['posts'];
    $ai_err = $r['ai_err'];
}
$conf = jn_ai_conf();
$hasAI = ($conf['base'] !== '' && $conf['key'] !== '');
$styles = array('日常', '游戏吐槽', '校园', '吃饭', '通勤', '熬夜', '宿舍', '求问求助');
$fmts = array(
    array('st1.php', '格式 1', '短句水帖', '一句话，最像随手发的'),
    array('st2.php', '格式 2', '带表情', '加表情和换行'),
    array('st3.php', '格式 3', '长段落', '多行描述，像日记'),
    array('st4.php', '格式 4', '问答体', '抛问题引回复'),
);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<meta name="theme-color" content="#0a0d11">
<title>批量水帖 · 小Jn</title>
<?php echo jn_ui_css(); ?>
<style>
.wt-in{width:100%;box-sizing:border-box;background:#0d141c;border:1px solid #24303c;border-radius:10px;color:#e7edf5;font:14px/1.5 -apple-system,sans-serif;padding:11px 12px;outline:none}
.wt-lab{display:block;font-size:12.5px;color:#8896a6;margin:12px 0 6px}
.wt-out{list-style:none;padding:0;margin:0}
.wt-out li{display:flex;gap:10px;align-items:flex-start;padding:11px 0;border-bottom:1px solid #1b2530}
.wt-out li:last-child{border-bottom:0}
.wt-out .tt{flex:1;font-size:14px;line-height:1.65;color:#e2e9f2;white-space:pre-wrap}
</style>
</head>
<body>
<div class="jn-wrap">

  <h1 class="jn-h1">批量水帖</h1>
  <div class="jn-sub">一次生成「标题 + 正文」，点一键发布就直接发到泳池</div>

  <div class="jn-card" style="padding:12px 14px">
    <?php if (jn_logged()): ?>
      <div class="jn-alert ok" style="margin:0">已登录：<b><?php echo htmlspecialchars(jn_name() !== '' ? jn_name() : '小Jn', ENT_QUOTES, 'UTF-8'); ?></b>（UID <?php echo htmlspecialchars(jn_uid(), ENT_QUOTES, 'UTF-8'); ?>）· 令牌失效时会自动重登</div>
    <?php else: ?>
      <div class="jn-alert err" style="margin:0">还没登录，先 <a href="./login.php?force=1">去登录</a>，登录后回这里</div>
    <?php endif; ?>
  </div>

  <div class="jn-card">
    <div class="jn-alert info">装了这个 APK 之后就能直接发帖了：APK 里带了官方原生签名库（<code>libhuluxia-lib.so</code>），<a href="./newpost.php"><b>去「发帖」页</b></a> 填好标题正文 + 图片 key 点发布就行。<br>纯网页版（没装 APK）没有原生库，只能在这里生成文案 → 一键复制 → 到 APP 里粘贴发帖。</div>
  </div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('doc', 17); ?>图文帖编辑<span class="jn-tag">可带图</span></div>
    <label class="wt-lab">标题（5~32 字）</label>
    <input class="wt-in" id="edTitle" maxlength="32" placeholder="给帖子起个标题">
    <label class="wt-lab">正文（5~2000 字）</label>
    <textarea class="wt-in" id="edBody" rows="5" maxlength="2000" placeholder="想说的话，或先把上面生成的文案粘进来"></textarea>
    <label class="wt-lab">图片（最多 9 张，选好后点「上传图片」拿到链接）</label>
    <div class="jn-row" style="gap:8px;align-items:center">
      <input id="edImgs" type="file" accept="image/*" multiple style="flex:1;font-size:12.5px;color:#9fb0c4">
      <span class="jn-badge" id="edCnt">0 / 9</span>
    </div>
    <div id="edPrev" style="display:flex;gap:8px;overflow-x:auto;margin-top:10px"></div>
    <div class="jn-row" style="gap:8px;margin-top:10px">
      <button class="jn-btn sm" type="button" onclick="uploadAll(this)">上传图片</button>
      <button class="jn-btn sm ghost" type="button" onclick="copyImgTags(this)">复制图片标签</button>
    </div>
    <div class="jn-sub" style="margin-top:7px;font-size:12px">上传后拿到的是本站直链（云端版可外链）；官方图床需要葫芦侠 CDN 权限，本站通道更适合自己看图。</div>
    <label class="wt-lab" style="margin-top:12px">发到哪个板块</label>
    <select class="wt-in" id="edCat">
      <?php
      $catOpts = array();
      foreach (jn_cats_all() as $cid => $nm) {
          if ((int)$cid === $poolsCid) { array_unshift($catOpts, array((int)$cid, (string)$nm)); }
          else { $catOpts[] = array((int)$cid, (string)$nm); }
      }
      $catOpts = array_slice($catOpts, 0, 24);
      foreach ($catOpts as $co) {
          echo '<option value="' . $co[0] . '"' . ($co[0] === (int)$poolsCid ? ' selected' : '') . '>' . htmlspecialchars($co[1], ENT_QUOTES, 'UTF-8') . '</option>';
      }
      ?>
    </select>
    <div class="jn-row" style="margin-top:12px">
      <button class="jn-btn" type="button" data-pub="1" onclick="publishEditor(this)"><?php echo jn_icon('plus', 15); ?>一键发布</button>
      <button class="jn-btn ghost" type="button" onclick="copyPost(this)">复制标题+正文</button>
    </div>
    <div class="jn-row" style="margin-top:9px">
      <button class="jn-btn ghost sm" type="button" onclick="fromGen()">把生成的第 1 条填进来</button>
    </div>
  </div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('spark', 17); ?>生成文案<span class="jn-tag"><?php echo $hasAI ? '我的 AI' : '内置语料'; ?></span></div>
    <form method="post" id="genForm">
      <input type="hidden" name="act" value="gen">
      <label class="wt-lab">几条</label>
      <select class="wt-in" name="n">
        <?php foreach (array(3, 5, 8, 10, 15, 20) as $v): ?>
          <option value="<?php echo $v; ?>"<?php echo $v === $n ? ' selected' : ''; ?>><?php echo $v; ?> 条</option>
        <?php endforeach; ?>
      </select>
      <label class="wt-lab">风格</label>
      <select class="wt-in" name="style">
        <?php foreach ($styles as $st): ?>
          <option value="<?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $st === $style ? ' selected' : ''; ?>><?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?></option>
        <?php endforeach; ?>
      </select>
      <div class="jn-row" style="margin-top:14px">
        <button class="jn-btn block" type="submit"><?php echo jn_icon('spark', 15); ?>生成标题+正文</button>
      </div>
    </form>
    <?php if ($genDone): ?>
      <?php if ($ai_err !== ''): ?>
        <div class="jn-alert err">AI 调用失败：<?php echo htmlspecialchars($ai_err, ENT_QUOTES, 'UTF-8'); ?>（下面用的是内置语料）</div>
      <?php endif; ?>
      <?php if (empty($posts)): ?>
        <div class="jn-empty">没生成出内容</div>
      <?php else: ?>
        <ul class="wt-out">
          <?php foreach ($posts as $po): ?>
            <li style="flex-direction:column;align-items:stretch;gap:7px">
              <div class="tt" style="font-weight:600;color:#fff"><?php echo htmlspecialchars($po['title'], ENT_QUOTES, 'UTF-8'); ?></div>
              <div class="tt" data-t="<?php echo htmlspecialchars($po['body'], ENT_QUOTES, 'UTF-8'); ?>" style="padding-top:0"><?php echo htmlspecialchars($po['body'], ENT_QUOTES, 'UTF-8'); ?></div>
              <div class="jn-row" style="gap:7px">
                <button class="jn-btn sm" type="button"
                  data-title="<?php echo htmlspecialchars($po['title'], ENT_QUOTES, 'UTF-8'); ?>"
                  data-body="<?php echo htmlspecialchars($po['body'], ENT_QUOTES, 'UTF-8'); ?>"
                  data-pub="1" onclick="publishOne(this)"><?php echo jn_icon('plus', 14); ?>一键发布</button>
                <button class="jn-btn sm ghost" type="button" onclick="fillEditor(this)">填入编辑器</button>
                <button class="jn-btn sm ghost" type="button" onclick="cpText(this)">复制</button>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
        <div class="jn-row" style="margin-top:12px">
          <a class="jn-btn sm ghost" href="./ai.php">改 AI 设置</a>
          <a class="jn-btn sm ghost" href="./community.php">去社区发帖</a>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('doc', 17); ?>四种水帖格式<span class="jn-tag">老页面</span></div>
    <div class="jn-sub" style="margin:0 0 10px">四个格式页：按格式生成文案，复制后到「发帖」页（APK 内）粘贴即可直接发布</div>
    <div class="jn-grid">
      <?php foreach ($fmts as $f): ?>
        <a class="jn-tile" href="./<?php echo $f[0]; ?>">
          <div class="jn-tile-t"><?php echo $f[1]; ?> · <?php echo $f[2]; ?></div>
          <div class="jn-tile-s"><?php echo $f[3]; ?></div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="jn-row" style="margin:14px 0 28px">
    <a class="jn-btn ghost" href="./tool.php" style="flex:1">返回面板</a>
  </div>
</div>
<script>
var edImgs = [], MAXIMG = 9;
function fmtSize(n){ return n > 1024*1024 ? (n/1024/1024).toFixed(1)+'MB' : Math.round(n/1024)+'KB'; }
function renderPrev(){
  var box = document.getElementById('edPrev');
  box.innerHTML = edImgs.map(function(it, i){
    return '<div style="position:relative;flex:0 0 auto">' +
      '<img src="' + it.url + '" style="width:84px;height:84px;object-fit:cover;border-radius:10px;border:1px solid #24303c">' +
      '<div style="position:absolute;left:0;right:0;bottom:0;background:rgba(0,0,0,.62);color:#cfe0f5;font-size:10px;text-align:center;border-radius:0 0 10px 10px">' + it.w + '×' + it.h + '</div>' +
      '<button type="button" onclick="delImg(' + i + ')" style="position:absolute;top:-6px;right:-6px;width:22px;height:22px;border-radius:50%;border:0;background:#e0534f;color:#fff;font-size:13px;line-height:1">×</button>' +
      '</div>' + (it.link ? '<div style="font-size:10px;color:#5fbf7f;margin-top:3px;text-align:center">已上传</div>' : (it.err ? '<div style="font-size:10px;color:#e0534f;margin-top:3px;text-align:center">失败</div>' : ''));
  }).join('');
  document.getElementById('edCnt').textContent = edImgs.length + ' / ' + MAXIMG;
}
function delImg(i){ edImgs.splice(i,1); renderPrev(); }
document.getElementById('edImgs').addEventListener('change', function(e){
  var files = Array.prototype.slice.call(e.target.files || []);
  files.forEach(function(f){
    if (edImgs.length >= MAXIMG) return;
    var rd = new FileReader();
    rd.onload = function(){
      var im = new Image();
      im.onload = function(){ edImgs.push({ url: rd.result, w: im.naturalWidth, h: im.naturalHeight, name: f.name, size: f.size }); renderPrev(); };
      im.src = rd.result;
    };
    rd.readAsDataURL(f);
  });
  e.target.value = '';
});
var edUrls = [];
function uploadAll(btn){
  if (!edImgs.length) { btn.textContent = '先选图片'; setTimeout(function(){btn.textContent='上传图片';},1200); return; }
  btn.disabled = true; btn.textContent = '上传中 0/' + edImgs.length;
  var i = 0, okN = 0, failN = 0;
  edUrls = [];
  function next(){
    if (i >= edImgs.length) {
      btn.disabled = false; btn.textContent = '上传图片';
      renderPrev();
      alert('上传完成：成功 ' + okN + ' 张' + (failN ? '，失败 ' + failN + ' 张' : '') + (okN ? '\n已生成直链，可点「复制图片标签」' : ''));
      return;
    }
    var it = edImgs[i], fd = new FormData();
    var blob = dataUrlToBlob(it.url);
    fd.append('file', blob, 'img' + i + '.' + (blob.type.split('/')[1] || 'png'));
    fd.append('mode', 'site');
    fetch('upl.php', { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function(r){ return r.json(); })
      .then(function(j){
        if (j && j.ok) { it.link = j.url; edUrls.push(j.url); okN++; } else { failN++; it.err = (j && j.msg) || '失败'; }
      })
      .catch(function(e){ failN++; it.err = '网络错误'; })
      .then(function(){ i++; btn.textContent = '上传中 ' + i + '/' + edImgs.length; renderPrev(); setTimeout(next, 120); });
  }
  next();
}
function dataUrlToBlob(d){
  var parts = d.split(','), mime = parts[0].match(/:(.*?);/)[1];
  var bin = atob(parts[1]), arr = new Uint8Array(bin.length);
  for (var k = 0; k < bin.length; k++) arr[k] = bin.charCodeAt(k);
  return new Blob([arr], { type: mime });
}
function copyImgTags(btn){
  if (!edUrls.length) { btn.textContent = '先上传'; setTimeout(function(){btn.textContent='复制图片标签';},1200); return; }
  var html = edUrls.map(function(u){ return '<img src="' + u + '">'; }).join('\n');
  copyRaw(html, btn, '复制图片标签');
}
function copyPost(btn){
  var t = (document.getElementById('edTitle').value || '').trim();
  var b = (document.getElementById('edBody').value || '').trim();
  var pic = edImgs.length ? ('\n\n[图片 ' + edImgs.length + ' 张：' + edImgs.map(function(x){return x.name+' '+x.w+'×'+x.h;}).join('、') + ']') : '';
  if (!t && !b) { btn.textContent = '先写点东西'; setTimeout(function(){btn.textContent='复制标题+正文';},1200); return; }
  var all = (t ? t + '\n\n' : '') + b + pic;
  copyRaw(all, btn, '复制标题+正文');
}
function fromGen(){
  var first = document.querySelector('.wt-out .tt[data-t]');
  if (!first) { alert('上面还没有生成内容，先点一次生成'); return; }
  var li = first.closest('li');
  var tEl = li ? li.querySelector('.tt') : null;
  if (tEl) document.getElementById('edTitle').value = tEl.innerText.trim();
  document.getElementById('edBody').value = first.getAttribute('data-t') || first.innerText;
}
function fillEditor(btn){
  var li = btn.closest('li');
  var tEl = li.querySelector('.tt');
  var bEl = li.querySelector('.tt[data-t]');
  document.getElementById('edTitle').value = (tEl ? tEl.innerText : '').trim();
  document.getElementById('edBody').value = bEl ? (bEl.getAttribute('data-t') || bEl.innerText || '') : '';
  document.getElementById('edTitle').scrollIntoView({behavior:'smooth', block:'center'});
}
/* 生成文案是整页 POST，刷新后编辑器内容会丢：提交前存一份草稿，回来再填回去 */
(function () {
  var KEY = 'jn_water_draft';
  function save() {
    try {
      sessionStorage.setItem(KEY, JSON.stringify({
        t: document.getElementById('edTitle').value,
        b: document.getElementById('edBody').value
      }));
    } catch (e) {}
  }
  function load() {
    try {
      var d = sessionStorage.getItem(KEY);
      if (!d) return;
      d = JSON.parse(d);
      var t = document.getElementById('edTitle'), b = document.getElementById('edBody');
      if (t && !t.value && d.t) t.value = d.t;
      if (b && !b.value && d.b) b.value = d.b;
    } catch (e) {}
  }
  load();
  var f = document.getElementById('genForm');
  if (f) {
    f.addEventListener('submit', function () {
      save();
      var btn = f.querySelector('button[type=submit]');
      if (btn) { btn.disabled = true; btn.textContent = '生成中…'; }
    });
  }
  var out = document.querySelector('.wt-out');
  if (out) setTimeout(function () { out.scrollIntoView({ behavior: 'smooth', block: 'center' }); }, 220);
})();

function jnPost(title, body, btn, label){
  var sel = document.getElementById('edCat');
  var o = { title: title, body: body, btn: btn };
  if (sel) { o.cat = sel.value; o.catName = sel.options[sel.selectedIndex] ? sel.options[sel.selectedIndex].text : '泳池'; }
  else { o.catName = '泳池'; }
  window.jnPublish(o);
}
function publishOne(btn){
  jnPost(btn.getAttribute('data-title'), btn.getAttribute('data-body'), btn, '一键发布');
}
function publishEditor(btn){
  jnPost(document.getElementById('edTitle').value, document.getElementById('edBody').value, btn, '一键发布');
}
function copyRaw(t, btn, label){
  function done(ok){ btn.textContent = ok ? '已复制' : '复制失败'; setTimeout(function(){ btn.textContent = label; }, 1200); }
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(t).then(function(){ done(true); }, function(){ fb(); });
  } else { fb(); }
  function fb(){ try { var ta=document.createElement('textarea'); ta.value=t; ta.style.position='fixed'; ta.style.opacity='0';
    document.body.appendChild(ta); ta.select(); var ok=document.execCommand('copy'); document.body.removeChild(ta); done(ok); } catch(e){ done(false); } }
}
function cpText(btn){
  var t = btn.parentNode.querySelector('.tt').getAttribute('data-t') || '';
  function done(ok){ btn.textContent = ok ? '已复制' : '复制失败'; setTimeout(function(){ btn.textContent='复制'; }, 1200); }
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(t).then(function(){ done(true); }, function(){ fb(); });
  } else { fb(); }
  function fb(){ try { var ta=document.createElement('textarea'); ta.value=t; ta.style.position='fixed'; ta.style.opacity='0';
    document.body.appendChild(ta); ta.select(); var ok=document.execCommand('copy'); document.body.removeChild(ta); done(ok); } catch(e){ done(false); } }
}
</script>
<?php echo jn_publish_js(); ?>
</body>
</html>
