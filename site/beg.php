<?php
/* 葫芦乞讨：发一条讨葫芦的帖 + 捞热帖挑地方讨
   评论接口只认官方客户端签名，网页/壳里发不出去，所以这里用发帖这条能走通的路 */
require_once __DIR__ . '/jn_core.php';
require_once __DIR__ . '/ui.php';

$conf = jn_beg_conf();
$uidLog = jn_uid();

/* ---------- 接口 ---------- */
if (isset($_GET['do'])) {
    header('Content-Type: application/json; charset=utf-8');
    if (!jn_logged()) { echo json_encode(array('status' => 0, 'msg' => '先登录')); exit; }
    $do = (string) $_GET['do'];

    if ($do === 'lines') {
        $raw = isset($_POST['lines']) ? (string) $_POST['lines'] : '';
        $lines = array();
        foreach (preg_split('/\r?\n/', $raw) as $l) {
            $l = trim($l);
            if ($l !== '') $lines[] = $l;
        }
        if ($lines) { $conf['lines'] = array_slice($lines, 0, 30); jn_beg_save($conf); }
        echo json_encode(array('status' => 1, 'lines' => $conf['lines']), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($do === 'list') {
        $cat = isset($_GET['cat_id']) ? (int) $_GET['cat_id'] : 2;
        $want = isset($_GET['count']) ? max(1, min(20, (int) $_GET['count'])) : 6;
        $r = jn_api('post/list', array('cat_id' => $cat, 'start' => 0, 'count' => 24, 'sort_by' => 1));
        $out = array();
        if (isset($r['posts']) && is_array($r['posts'])) {
            foreach ($r['posts'] as $p) {
                $pid = isset($p['postID']) ? (string) $p['postID'] : '';
                if ($pid === '') continue;
                $au = isset($p['user']) && is_array($p['user']) ? $p['user'] : array();
                if (isset($au['userID']) && (string) $au['userID'] === $uidLog) continue;
                $out[] = array(
                    'post_id' => $pid,
                    'title'   => isset($p['title']) ? (string) $p['title'] : '',
                    'nick'    => isset($au['nick']) ? (string) $au['nick'] : '',
                    'comments'=> isset($p['commentCount']) ? (int) $p['commentCount'] : 0,
                    'hits'    => isset($p['hit']) ? (int) $p['hit'] : 0,
                );
                if (count($out) >= $want) break;
            }
        }
        echo json_encode(array('status' => 1, 'posts' => $out), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($do === 'ask') {
        $cat = isset($_POST['cat_id']) ? (int) $_POST['cat_id'] : 2;
        $txt = isset($_POST['text']) ? trim((string) $_POST['text']) : '';
        if ($txt === '') { echo json_encode(array('status' => 0, 'msg' => '先说一句想讨的话')); exit; }
        $title = isset($_POST['title']) ? trim((string) $_POST['title']) : '';
        if ($title === '') $title = mb_substr($txt, 0, 18, 'UTF-8');
        if (mb_strlen($title, 'UTF-8') > 30) $title = mb_substr($title, 0, 30, 'UTF-8');
        $r = jn_post_create($title, $txt, '', $cat, 0);
        $ok = isset($r['status']) && $r['status'] == 1;
        $pid = $ok && !empty($r['_post_id']) ? (string) $r['_post_id'] : '';
        echo json_encode(array(
            'status' => $ok ? 1 : 0,
            'msg'    => $ok ? '发出去了' : (isset($r['msg']) ? (string) $r['msg'] : '没发出去'),
            'title'  => $title,
            'post_id'=> $pid,
            'link'   => $pid !== '' ? ('post.php?post_id=' . $pid) : '',
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($do === 'send') {
        $pid = isset($_POST['post_id']) ? preg_replace('/\D/', '', (string) $_POST['post_id']) : '';
        $txt = isset($_POST['text']) ? trim((string) $_POST['text']) : '';
        if ($pid === '') { echo json_encode(array('status' => 0, 'msg' => '帖子 ID 空了')); exit; }
        if ($txt === '') {
            $ls = (array) $conf['lines'];
            $txt = $ls ? $ls[array_rand($ls)] : '路过讨颗葫芦喝喝[滑稽]';
        }
        $r = jn_comment_create($pid, $txt, 0);
        $ok = isset($r['status']) && $r['status'] == 1;
        echo json_encode(array(
            'status' => $ok ? 1 : 0,
            'msg'    => isset($r['msg']) && (string) $r['msg'] !== '' ? (string) $r['msg'] : ($ok ? '发出去了' : '没发出去'),
            'text'   => $txt,
            'code'   => isset($r['code']) ? (int) $r['code'] : 0,
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(array('status' => 0, 'msg' => '不认识的指令'));
    exit;
}

/* ---------- 页面 ---------- */
$cats = jn_cats_all();
$native = jn_native_ready();
$lines = (array) $conf['lines'];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<meta name="theme-color" content="#0a0d11">
<title>葫芦乞讨 · 小Jn</title>
<?php echo jn_ui_css(); ?>
<style>
.bg-ta{width:100%;min-height:92px;line-height:1.55;resize:vertical}
.bg-seg{display:flex;gap:6px;flex-wrap:wrap;margin-top:2px}
.bg-seg b{font-size:12.5px;font-weight:500;color:#93a1b3;padding:6px 11px;border:1px solid var(--line2);
  border-radius:20px;cursor:pointer;background:#141b24}
.bg-seg b.on{color:#fff;border-color:#3f74c8;background:rgba(63,140,255,.22)}
.bg-line{font-size:12.5px;color:#93a1b3;padding:2px 0}
.bg-tip{font-size:11.5px;color:#64717f;margin-top:6px}
</style>
</head>
<body>
<div class="jn-wrap">
  <div class="jn-h1">葫芦乞讨</div>
  <div class="jn-sub">发一条讨葫芦的帖，顺手挑几个热帖去讨</div>

  <?php if (!$native): ?>
  <div class="jn-alert err">现在跑在网页版里，发帖要用官方原生签名，这里发不出去。用 APK 打开这一页才行。</div>
  <?php endif; ?>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('gift', 16); ?>发一条乞讨帖<span class="jn-tag">真能发</span></div>

    <div class="jn-field">
      <label>投到哪个板块</label>
      <select id="cat">
        <?php $i = 0; foreach ($cats as $cid => $cname): ?>
          <option value="<?php echo (int)$cid; ?>"<?php echo $i === 0 ? ' selected' : ''; ?>><?php echo htmlspecialchars($cname, ENT_QUOTES, 'UTF-8'); ?></option>
        <?php $i++; endforeach; ?>
      </select>
    </div>

    <div class="jn-field">
      <label>话术（一行一条，发的时候随机挑一句，标题取前 18 字）</label>
      <textarea class="bg-ta" id="lines"><?php echo htmlspecialchars(implode("\n", $lines), ENT_QUOTES, 'UTF-8'); ?></textarea>
    </div>

    <div class="jn-row" style="margin-top:12px">
      <button class="jn-btn sm" id="ask">发出去</button>
      <button class="jn-btn sm ghost" id="roll">换一句</button>
    </div>
    <div id="asklog" class="bg-line" style="margin-top:8px"></div>
    <div class="bg-tip">发出去的是你自己的帖子，标题就是那句话；太频繁容易被当成刷屏，一天一两条就够。</div>
  </div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('star', 16); ?>挑热帖去讨</div>
    <div class="jn-row">
      <select id="cat2" style="flex:1 1 150px">
        <?php $i = 0; foreach ($cats as $cid => $cname): ?>
          <option value="<?php echo (int)$cid; ?>"<?php echo $i === 0 ? ' selected' : ''; ?>><?php echo htmlspecialchars($cname, ENT_QUOTES, 'UTF-8'); ?></option>
        <?php $i++; endforeach; ?>
      </select>
      <button class="jn-btn sm ghost" id="pull">捞一批</button>
    </div>
    <div class="bg-line" id="curline" style="margin:8px 0 2px">发送用：<b id="curtxt" style="color:#cfe2ff">—</b>
      <a href="javascript:void(0)" id="reshuffle" style="margin-left:8px;color:#7fa8dd;text-decoration:none">换一句</a></div>
    <ul class="jn-list" id="plist" style="margin-top:6px"></ul>
    <div class="bg-tip">点「直接发」就在那条热门帖下面回一句，不用自己进帖子粘贴；连着发太快官方会回「评论太快了!喝杯茶休息休息」，按了会自己锁 25 秒。</div>
  </div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('spark', 16); ?>说两句</div>
    <div class="jn-note">葫芦是别人自愿送你的，回帖/发帖本身不产出葫芦。把话说得客气点、别连着刷，才有人愿意给。</div>
  </div>

  <div class="jn-row" style="margin-top:16px">
    <a class="jn-btn ghost sm" href="./community.php"><?php echo jn_icon('community', 15); ?>社区</a>
    <a class="jn-btn ghost sm" href="./water.php"><?php echo jn_icon('doc', 15); ?>水帖</a>
  </div>
</div>
<script>
(function(){
  var linesEl=document.getElementById('lines'), cat=document.getElementById('cat'), cat2=document.getElementById('cat2');
  var asklog=document.getElementById('asklog'), plist=document.getElementById('plist');
  function lines(){ return linesEl.value.split(/\r?\n/).map(function(s){return s.trim();}).filter(Boolean); }
  function pick(){ var ls=lines(); return ls.length?ls[Math.floor(Math.random()*ls.length)]:'路过讨颗葫芦喝喝[滑稽]'; }
  function say(h){ asklog.innerHTML=h; }
  var cur='', curtxt=document.getElementById('curtxt');
  function showCur(){ if(!cur) cur=pick(); curtxt.textContent=cur; return cur; }
  function copy(t){
    try{
      var ta=document.createElement('textarea'); ta.value=t; ta.style.position='fixed'; ta.style.opacity='0';
      document.body.appendChild(ta); ta.select(); document.execCommand('copy'); document.body.removeChild(ta); return true;
    }catch(e){ return false; }
  }
  function post(url, body){
    return fetch(url,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:body}).then(function(r){return r.json();});
  }

  document.getElementById('roll').addEventListener('click', function(){ say('这次用：'+pick()); });
  document.getElementById('reshuffle').addEventListener('click', function(){ cur=pick(); showCur(); });

  document.getElementById('ask').addEventListener('click', function(){
    var t=pick();
    post('beg.php?do=lines','lines='+encodeURIComponent(linesEl.value)).catch(function(){});
    post('beg.php?do=ask','cat_id='+cat.value+'&text='+encodeURIComponent(t)).then(function(r){
      if(r && r.status==1){ say('发出去了：'+(r.title||t)+' · <a href="'+(r.link||'#')+'">看看帖子</a>'); }
      else { say('没发出去：'+((r&&r.msg)||'没响应')); }
    }).catch(function(){ say('网络断了'); });
  });

  document.getElementById('pull').addEventListener('click', function(){
    plist.innerHTML='<li class="jn-item"><div class="main"><div class="s">捞帖中…</div></div></li>';
    fetch('beg.php?do=list&cat_id='+cat2.value+'&count=6').then(function(r){return r.json();}).then(function(d){
      if(!d || d.status!==1){ plist.innerHTML='<li class="jn-item"><div class="main"><div class="s">'+((d&&d.msg)||'没捞到')+'</div></div></li>'; return; }
      if(!d.posts.length){ plist.innerHTML='<div class="jn-empty">这个板块这会儿没捞到</div>'; return; }
      plist.innerHTML='';
      showCur();
      d.posts.forEach(function(it){
        var li=document.createElement('li'); li.className='jn-item';
        li.innerHTML='<div class="main"><div class="t">'+it.title.replace(/</g,'&lt;')+'</div>'
          +'<div class="s">'+it.nick.replace(/</g,'&lt;')+' · '+it.comments+' 回复 · '+it.hits+' 看</div></div>';
        var box=document.createElement('div'); box.style.cssText='display:flex;gap:6px;flex:0 0 auto;align-items:center';
        var b0=document.createElement('button'); b0.className='jn-btn sm'; b0.textContent='直接发';
        b0.onclick=function(){
          if(b0.disabled) return;
          var t=showCur();
          b0.disabled=true; b0.textContent='发…';
          post('beg.php?do=send','post_id='+encodeURIComponent(it.post_id)+'&text='+encodeURIComponent(t)).then(function(r){
            if(r && r.status==1){ b0.textContent='已发'; b0.className='jn-btn sm ghost'; say(it.title.replace(/</g,'&lt;')+' → '+((r.msg)||'发出去了')); }
            else if(r && (r.code==104 || /太快|休息|喝/.test(r.msg||''))) {
              b0.textContent='等会再发';
              say('官方回：'+((r&&r.msg)||'太频繁了')+'（25 秒后可再点，或者换条热帖）');
              setTimeout(function(){ b0.disabled=false; b0.textContent='直接发'; }, 25000);
            }
            else { b0.disabled=false; b0.textContent='直接发'; say('没发出去：'+((r&&r.msg)||'没响应')); }
          }).catch(function(){ b0.disabled=false; b0.textContent='直接发'; say('网络断了'); });
        };
        var b1=document.createElement('button'); b1.className='jn-btn sm ghost'; b1.textContent='复制';
        b1.onclick=function(){
          if(copy(showCur())) b1.textContent='已复制';
          setTimeout(function(){b1.textContent='复制';}, 1400);
        };
        var b2=document.createElement('a'); b2.className='jn-btn sm ghost'; b2.textContent='开帖';
        b2.href='post.php?post_id='+encodeURIComponent(it.post_id);
        box.appendChild(b0); box.appendChild(b1); box.appendChild(b2);
        li.appendChild(box);
        plist.appendChild(li);
      });
    }).catch(function(){ plist.innerHTML='<div class="jn-empty">网络断了</div>'; });
  });
})();
</script>
</body>
</html>
