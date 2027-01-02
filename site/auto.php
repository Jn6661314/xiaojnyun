<?php
/* 自动化：自动顶帖（发一条再删）、自动回复（回帖里别人的新评论） */
require_once __DIR__ . '/jn_core.php';
require_once __DIR__ . '/ui.php';

$tab = isset($_GET['tab']) ? (string)$_GET['tab'] : 'bump';
if ($tab !== 'reply') $tab = 'bump';
$isBump = $tab === 'bump';
$conf = jn_beg_conf();
$defLines = implode("\n", (array)$conf['lines']);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<meta name="theme-color" content="#0a0d11">
<title><?php echo $isBump ? '自动顶帖' : '自动回复'; ?> · 小Jn</title>
<?php echo jn_ui_css(); ?>
<style>
.auto-ta{width:100%;min-height:84px;line-height:1.55;resize:vertical}
.auto-log{max-height:230px;overflow:auto;font-size:12.5px;line-height:1.7;color:#9fb0c2}
.auto-log div{border-bottom:1px dashed #1b242e;padding:3px 0}
.auto-log b{color:#5f7286;font-weight:400;margin-right:6px}
.auto-run{display:flex;align-items:center;gap:8px;font-size:13px;color:#9fb0c2}
.auto-dot{width:8px;height:8px;border-radius:50%;background:#4a5563;flex:0 0 auto}
.auto-dot.on{background:#3fbf7f;box-shadow:0 0 0 4px rgba(63,191,127,.16)}
</style>
</head>
<body>
<div class="jn-wrap">
  <div class="jn-h1"><?php echo $isBump ? '自动顶帖' : '自动回复'; ?></div>
  <div class="jn-sub"><?php echo $isBump
      ? '按间隔往一个帖子里发一条评论，几秒后自己删掉——帖子被顶上去，楼层还干净'
      : '盯着一个帖子，别人有新评论就回一句，回过的不会再回第二遍'; ?></div>

  <div class="jn-row" style="margin:0 0 12px">
    <a class="jn-btn sm <?php echo $isBump ? '' : 'ghost'; ?>" href="./auto.php?tab=bump">顶帖</a>
    <a class="jn-btn sm <?php echo $isBump ? 'ghost' : ''; ?>" href="./auto.php?tab=reply">回复</a>
  </div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('spark', 16); ?>设置<span class="jn-tag">跑起来前先存一次</span></div>

    <div class="jn-field">
      <label>帖子 ID</label>
      <input id="pid" inputmode="numeric" placeholder="比如 56240110，从「我的帖子」里点进帖子后地址栏那串数字">
    </div>

    <?php
    /* 第一次打开时先随机给一段间隔，别让每台机器都用同一个默认节奏 */
    $baseGap = $isBump ? 300 : 60;
    $defMin = max(20, (int)round($baseGap * (mt_rand(70, 100) / 100)));
    $defMax = $defMin + mt_rand($isBump ? 90 : 30, $isBump ? 300 : 120);
    ?>
    <div class="jn-row" style="gap:8px">
      <div class="jn-field" style="flex:1">
        <label>最小间隔（秒）</label>
        <input id="gap_min" inputmode="numeric" value="<?php echo $defMin; ?>">
      </div>
      <div class="jn-field" style="flex:1">
        <label>最大间隔（秒）</label>
        <input id="gap_max" inputmode="numeric" value="<?php echo $defMax; ?>">
      </div>
    </div>
    <div class="jn-row" style="gap:8px;margin-top:-4px">
      <div class="jn-field" style="flex:1">
        <label>次数上限</label>
        <input id="cap" inputmode="numeric" value="<?php echo $isBump ? 200 : 50; ?>">
      </div>
      <button class="jn-btn sm ghost" id="rollgap" type="button" style="align-self:flex-end;margin-bottom:10px">随机一段</button>
    </div>
    <div class="jn-note" style="margin-top:-2px">每轮在最小～最大之间随机取一个秒数，不按固定节奏发。</div>

    <div class="jn-field">
      <label><?php echo $isBump ? '顶帖话术（一行一条，随机用）' : '回复话术（一行一条，随机用）'; ?></label>
      <textarea class="auto-ta" id="lines"><?php echo htmlspecialchars($isBump ? $defLines : "谢谢捧场[玫瑰]\n收到，我也去看看\n哈哈是的\n这个我回头补一句", ENT_QUOTES, 'UTF-8'); ?></textarea>
    </div>

    <div class="jn-field" style="margin-top:6px">
      <label style="display:flex;align-items:center;gap:8px">
        <input type="checkbox" id="aiUse" style="width:auto;margin:0">
        <span><?php echo $isBump ? '这一条让 AI 现写（顶帖不必囤话术）' : '回复让 AI 现写（按对方说的话接）'; ?></span>
      </label>
    </div>
    <div class="jn-row" style="gap:8px;margin-top:-2px">
      <div class="jn-field" style="flex:1">
        <label>AI 风格</label>
        <input id="aiStyle" placeholder="<?php echo $isBump ? '短句顶帖' : '自然接话'; ?>" value="<?php echo $isBump ? '短句顶帖' : '自然接话'; ?>">
      </div>
      <button class="jn-btn sm ghost" id="tryai" type="button" style="align-self:flex-end;margin-bottom:10px">试写一条</button>
    </div>
    <div class="jn-note" style="margin-top:-2px">开了 AI 就用下面「AI 线路」现写，写不出来自动退回话术框里的句子，不会停摆；风格可试：短句顶帖 / 真诚夸奖 / 提问互动 / 自然接话。</div>
    <div id="aitry" class="jn-note" style="margin-top:6px"></div>

    <div class="jn-row" style="margin-top:10px">
      <button class="jn-btn sm" id="save" type="button">保存设置</button>
      <button class="jn-btn sm ghost" id="zero" type="button">次数清零</button>
    </div>
    <div id="savelog" class="jn-note" style="margin-top:8px"></div>
  </div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('clock', 16); ?>跑起来<span class="jn-tag" id="counter">—</span></div>
    <div class="auto-run" style="margin:0 0 10px"><span class="auto-dot" id="dot"></span><span id="stat">没在跑</span></div>
    <div class="jn-row">
      <button class="jn-btn sm" id="start" type="button">开始</button>
      <button class="jn-btn sm ghost" id="stop" type="button">停</button>
      <button class="jn-btn sm ghost" id="clear" type="button">清日志</button>
    </div>
    <div class="auto-log" id="log" style="margin-top:10px"></div>
    <div class="jn-note" style="margin-top:10px">这一页开着才跑，退出去就停；状态存在本地，重新进来还能接着跑。官方对评论有限速，太密会回「评论太快了!喝杯茶休息休息」，遇到会自动多等一会儿；每轮间隔在最小～最大之间随机，节奏不固定。</div>
  </div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('shield', 16); ?>丑话说前面</div>
    <div class="jn-note"><?php echo $isBump
      ? '顶帖本质是刷活跃，平台规则上不鼓励，被判定刷屏会限流甚至封号。间隔给到 5 分钟以上、一天别超过几十次，比一时猛刷安全得多。'
      : '自动回复只回别人在帖子里留的评论，回复内容请写人话，别拿它当广告机。回太快也会被限速，间隔别低于 60 秒。'; ?></div>
  </div>

  <div class="jn-row" style="margin-top:16px">
    <a class="jn-btn ghost sm" href="./tool.php"><?php echo jn_icon('home', 15); ?>面板</a>
    <a class="jn-btn ghost sm" href="./community.php"><?php echo jn_icon('community', 15); ?>社区</a>
  </div>
</div>
<script>
(function(){
  var MODE = <?php echo json_encode($tab); ?>;
  var pidEl=document.getElementById('pid'), gminEl=document.getElementById('gap_min'), gmaxEl=document.getElementById('gap_max'), capEl=document.getElementById('cap');
  var linesEl=document.getElementById('lines'), logEl=document.getElementById('log'), statEl=document.getElementById('stat');
  var aiUseEl=document.getElementById('aiUse'), aiStyleEl=document.getElementById('aiStyle'), aitryEl=document.getElementById('aitry');
  var dot=document.getElementById('dot'), counter=document.getElementById('counter'), savelog=document.getElementById('savelog');
  var timer=null, state=null, nextAt=0;

  function api(url, body){
    return fetch(url, body?{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:body}:undefined)
      .then(function(r){return r.json();});
  }
  function esc(s){ return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

  function render(st){
    if(!st) return;
    state=st;
    var c=st[MODE]||{};
    counter.textContent = (c.used||0) + ' / ' + (c.cap||0) + ' 次';
    var parts = ['已跑 ' + (c.used||0) + ' 次'];
    if(MODE==='bump') parts.push('删干净 ' + (c.del||0));
    if(c.fail) parts.push('失败 ' + c.fail);
    statEl.textContent = (timer?'在跑 · ':'没在跑 · ') + parts.join(' · ');
    dot.className = 'auto-dot' + (timer?' on':'');
    logEl.innerHTML = (st.log||[]).map(function(x){
      return '<div><b>'+esc(x.t)+'</b>'+esc(x.m)+'</div>';
    }).join('') || '<div style="color:#5f7286">还没有记录</div>';
    if(!timer){
      if(c.pid) pidEl.value = c.pid;
      if(c.gap_min) gminEl.value = c.gap_min;
      if(c.gap_max) gmaxEl.value = c.gap_max;
      if(c.cap) capEl.value = c.cap;
      aiUseEl.checked = !!c.ai;
      if(c.ai_style) aiStyleEl.value = c.ai_style;
    }
  }

  function save(reset){
    var b='mode='+MODE+'&pid='+encodeURIComponent(pidEl.value)
      +'&gap_min='+encodeURIComponent(gminEl.value)+'&gap_max='+encodeURIComponent(gmaxEl.value)
      +'&cap='+encodeURIComponent(capEl.value)+'&lines='+encodeURIComponent(linesEl.value)
      +'&ai='+(aiUseEl.checked?'1':'0')+'&ai_style='+encodeURIComponent(aiStyleEl.value)
      +(reset?'&reset=1':'');
    api('autojob.php?do=conf', b).then(function(j){
      if(j && j.ok){ savelog.textContent = reset ? '已保存，次数清零了' : '存好了'; render(j.state); }
      else savelog.textContent = (j&&j.msg)||'没存上';
    }).catch(function(){ savelog.textContent='网络断了'; });
  }

  var lastWait=0;

  function tick(){
    if(!timer) return;
    api('autojob.php?do=cycle&mode='+MODE, '').then(function(j){
      render(j.state);
      if(j && j.wait) lastWait = parseInt(j.wait,10)||0;
      if(j && j.stop){ stopRun('到上限了，停了'); return; }
      if(j && j.ok) statEl.textContent = '在跑 · 下一轮约 ' + (lastWait||0) + ' 秒后';
    }).catch(function(){});
  }

  function randGap(){
    var lo=parseInt(gminEl.value,10)||30, hi=parseInt(gmaxEl.value,10)||lo+60;
    if(hi<=lo) hi=lo+10;
    return (lo + Math.floor(Math.random()*(hi-lo+1)))*1000;
  }

  function schedule(){
    if(!timer) return;
    var gap = lastWait>0 ? lastWait*1000 : randGap();
    lastWait=0;
    clearTimeout(timer._t);
    timer._t=setTimeout(function(){ tick(); schedule(); }, Math.max(5000, gap));
  }

  function startRun(){
    if(timer) return;
    var pid=(pidEl.value||'').replace(/\D/g,'');
    if(!pid){ savelog.textContent='先填帖子 ID'; return; }
    save(false);
    timer={};
    dot.className='auto-dot on';
    statEl.textContent='在跑 · 已跑 ' + ((state&&state[MODE]&&state[MODE].used)||0) + ' 次';
    tick();
    schedule();
  }
  function stopRun(msg){
    if(timer && timer._t) clearTimeout(timer._t);
    timer=null;
    dot.className='auto-dot';
    statEl.textContent = (msg||'停了') + (state?(' · 已跑 '+(state[MODE]&&state[MODE].used||0)+' 次'):'');
  }

  function rollGap(){
    var base = <?php echo $isBump ? 300 : 60; ?>;
    var lo = Math.max(20, Math.round(base * (0.6 + Math.random()*0.5)));
    var hi = lo + Math.round(base * (0.3 + Math.random()*0.8)) + 10;
    gminEl.value = lo; gmaxEl.value = hi;
  }
  document.getElementById('rollgap').addEventListener('click', rollGap);

  document.getElementById('tryai').addEventListener('click', function(){
    aitryEl.textContent = '正在让 AI 写…';
    var u = 'autojob.php?do=try&mode=' + MODE + '&style=' + encodeURIComponent(aiStyleEl.value);
    if(MODE==='reply' && linesEl.value.trim()) u += '&ctx=' + encodeURIComponent(linesEl.value.split(/\r?\n/)[0]);
    api(u, '').then(function(j){
      if(j && j.ok){ aitryEl.textContent = 'AI 写的是：' + j.text + (j.via ? '（' + j.via + '）' : ''); }
      else { aitryEl.textContent = ((j&&j.msg)||'没写出来') + '，跑起来会用话术：' + ((j&&j.fallback)||''); }
    }).catch(function(){ aitryEl.textContent = '网络断了'; });
  });

  document.getElementById('save').addEventListener('click', function(){ save(false); });
  document.getElementById('zero').addEventListener('click', function(){ save(true); });
  document.getElementById('start').addEventListener('click', startRun);
  document.getElementById('stop').addEventListener('click', function(){ stopRun('手动停了'); });
  document.getElementById('clear').addEventListener('click', function(){
    api('autojob.php?do=clear','').then(function(j){ render(j.state); }).catch(function(){});
  });

  api('autojob.php?do=state').then(render).catch(function(){});
})();
</script>
</body>
</html>
