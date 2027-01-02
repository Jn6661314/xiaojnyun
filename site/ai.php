<?php require_once __DIR__ . '/jn_core.php'; ?>
<?php require_once __DIR__ . '/ui.php'; ?>
<?php require_once __DIR__ . '/pubjs.php'; ?>
<?php
$msg = ''; $err = ''; $lines = array(); $ai_err = ''; $genDone = false;
$genStyle = '日常'; $genN = 5;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = isset($_POST['act']) ? $_POST['act'] : '';
    if ($act === 'save') {
        $ok = jn_ai_save(
            isset($_POST['base']) ? $_POST['base'] : '',
            isset($_POST['key']) ? $_POST['key'] : '',
            isset($_POST['model']) ? $_POST['model'] : '',
            isset($_POST['style']) ? $_POST['style'] : '',
            isset($_POST['provider']) ? $_POST['provider'] : '',
            isset($_POST['pkey']) ? $_POST['pkey'] : null
        );
        if ($ok) $msg = '已保存到本机（data/ai.json，权限 600）';
        else $err = '保存失败：data 目录不可写';
    } elseif ($act === 'gen') {
        $genDone = true;
        $genN = isset($_POST['n']) ? (int)$_POST['n'] : 5;
        $genStyle = isset($_POST['style']) ? trim((string)$_POST['style']) : '日常';
        if ($genStyle === '') $genStyle = '日常';
        $r = jn_gen_lines($genN, $genStyle);
        $lines = $r['lines'];
        $ai_err = $r['ai_err'];
    } elseif ($act === 'clear') {
        $f = jn_content_dir() . '/ai.json';
        if (is_file($f)) @unlink($f);
        $msg = '已清除本机 AI 配置';
    }
}
$conf = jn_ai_conf();
$hasAI = jn_ai_ready();
$prov = isset($conf['provider']) ? (string)$conf['provider'] : 'auto';
$provOpts = array(
    'auto'   => array('自动（有 Key 就先用自己的，失败走免费线路）', '推荐。填了自定义 Key 就用你的，接口挂了自动退回免费线路，不会一条都发不出去。'),
    'free'   => array('免费线路（不用 Key，可能有 45 秒限流）', '不花一分钱，直接能用；缺点是同一网络约 45 秒才能回一条，被限了就隔一会儿再点。'),
    'custom' => array('只用自定义 OpenAI 兼容接口', '有自己的 Key 最稳，DeepSeek、通义、Kimi、硅基流动、one-api 都行；配错了不会退回免费线路。'),
);
$styles = array('日常', '游戏吐槽', '校园', '吃饭', '通勤', '熬夜', '宿舍', '求问求助', '一句话');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<meta name="theme-color" content="#0a0d11">
<title>AI 写内容 · 小Jn</title>
<?php echo jn_ui_css(); ?>
<style>
.ai-in{width:100%;box-sizing:border-box;background:#0d141c;border:1px solid #24303c;border-radius:10px;color:#e7edf5;font:14px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;padding:11px 12px;outline:none}
.ai-in:focus{border-color:#3f8cff}
.ai-lab{display:block;font-size:12.5px;color:#8896a6;margin:12px 0 6px}
.ai-tip{font-size:12px;line-height:1.7;color:#7d8b9b;margin-top:10px}
.ai-out{list-style:none;padding:0;margin:0}
.ai-out li{display:flex;gap:10px;align-items:flex-start;padding:11px 0;border-bottom:1px solid #1b2530}
.ai-out li:last-child{border-bottom:0}
.ai-out .tt{flex:1;font-size:14px;line-height:1.65;color:#e2e9f2}
.ai-out .cp{flex:0 0 auto}
</style>
</head>
<body>
<div class="jn-wrap">

  <h1 class="jn-h1">AI 写内容</h1>
  <div class="jn-sub">水帖文案生成器：能用你自己的 AI，也能离线用内置语料</div>

  <?php if ($msg !== ''): ?><div class="jn-alert ok"><?php echo htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
  <?php if ($err !== ''): ?><div class="jn-alert err"><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('spark', 17); ?>AI 线路<span class="jn-tag"><?php echo $hasAI ? '可用' : '还没配好'; ?></span></div>
    <form method="post">
      <input type="hidden" name="act" value="save">
      <label class="ai-lab">用哪条线路</label>
      <select class="ai-in" name="provider">
        <?php foreach ($provOpts as $pk => $pv): ?>
          <option value="<?php echo $pk; ?>"<?php echo $pk === $prov ? ' selected' : ''; ?>><?php echo htmlspecialchars($pv[0], ENT_QUOTES, 'UTF-8'); ?></option>
        <?php endforeach; ?>
      </select>
      <div class="ai-tip" style="margin-top:6px"><?php echo htmlspecialchars($provOpts[$prov][1], ENT_QUOTES, 'UTF-8'); ?></div>
      <label class="ai-lab">接口地址（OpenAI 兼容，填到 /v1 就行；用免费线路可留空）</label>
      <input class="ai-in" name="base" placeholder="https://api.openai.com/v1　或　https://api.deepseek.com/v1" value="<?php echo htmlspecialchars($conf['base'], ENT_QUOTES, 'UTF-8'); ?>">
      <label class="ai-lab">API Key</label>
      <input class="ai-in" name="key" type="password" placeholder="sk-..." value="<?php echo htmlspecialchars($conf['key'], ENT_QUOTES, 'UTF-8'); ?>">
      <label class="ai-lab">模型名</label>
      <input class="ai-in" name="model" placeholder="gpt-4o-mini / deepseek-chat / qwen-plus" value="<?php echo htmlspecialchars($conf['model'], ENT_QUOTES, 'UTF-8'); ?>">
      <label class="ai-lab">免费线路 Key（可选，注册 Pollinations 后填这里就没有 45 秒限制）</label>
      <input class="ai-in" name="pkey" type="password" placeholder="留空就用匿名免费额度" value="<?php echo htmlspecialchars(isset($conf['pkey']) ? $conf['pkey'] : '', ENT_QUOTES, 'UTF-8'); ?>">
      <label class="ai-lab">默认风格</label>
      <input class="ai-in" name="style" placeholder="日常" value="<?php echo htmlspecialchars($conf['style'], ENT_QUOTES, 'UTF-8'); ?>">
      <div class="jn-row" style="margin-top:14px">
        <button class="jn-btn" type="submit" style="flex:1">保存配置</button>
      </div>
    </form>
    <form method="post" style="margin-top:10px">
      <input type="hidden" name="act" value="clear">
      <button class="jn-btn ghost sm" type="submit" onclick="return jnConfirmSubmit(event,this,'清除本机保存的 AI 地址与 Key？')">清除本机配置</button>
    </form>
    <div class="ai-tip">
      Key 只保存在本机 <code>data/ai.json</code>（权限 600），不上传、不外发；公共网站上部署时建议不用，或改用只读的临时 Key。<br>
      <b>不填 Key 也能用</b>：选「免费线路」走 Pollinations（匿名额度约每 45 秒一条），被限流时页面会直说，等一会儿再点就行。<br>
      免费线路也不通时，会自动退回内置的 60 条日常语料 + 公共一句接口，不会让你空着手。
    </div>
  </div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('doc', 17); ?>生成帖子内容<span class="jn-tag">像真人随手发的</span></div>
    <form method="post">
      <input type="hidden" name="act" value="gen">
      <label class="ai-lab">要几条</label>
      <select class="ai-in" name="n">
        <?php foreach (array(3, 5, 8, 10, 15, 20) as $n): ?>
          <option value="<?php echo $n; ?>"<?php echo $n === $genN ? ' selected' : ''; ?>><?php echo $n; ?> 条</option>
        <?php endforeach; ?>
      </select>
      <label class="ai-lab">风格</label>
      <select class="ai-in" name="style">
        <?php foreach ($styles as $st): ?>
          <option value="<?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $st === $genStyle ? ' selected' : ''; ?>><?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?></option>
        <?php endforeach; ?>
      </select>
      <div class="jn-row" style="margin-top:14px">
        <button class="jn-btn block" type="submit"><?php echo jn_icon('spark', 15); ?>生成</button>
      </div>
    </form>
    <?php if ($genDone): ?>
      <?php if ($ai_err !== ''): ?>
        <div class="jn-alert err">AI 调用失败：<?php echo htmlspecialchars($ai_err, ENT_QUOTES, 'UTF-8'); ?>（下面用的是内置语料）</div>
      <?php elseif ($hasAI): ?>
        <div class="jn-alert ok">已用 AI 生成<?php echo $prov === 'free' ? '（免费线路）' : ''; ?></div>
      <?php endif; ?>
      <?php if (empty($lines)): ?>
        <div class="jn-empty">没生成出内容，检查一下接口地址和模型名</div>
      <?php else: ?>
        <ul class="ai-out">
          <?php foreach ($lines as $i => $ln): ?>
            <li>
              <div class="tt" data-t="<?php echo htmlspecialchars($ln, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($ln, ENT_QUOTES, 'UTF-8'); ?></div>
              <div class="jn-row" style="gap:7px;flex-wrap:wrap">
                <button class="jn-btn sm" type="button" data-pub="1"
                  data-title="<?php echo htmlspecialchars(jn_title_from($ln), ENT_QUOTES, 'UTF-8'); ?>"
                  data-body="<?php echo htmlspecialchars($ln, ENT_QUOTES, 'UTF-8'); ?>"
                  onclick="publishAi(this)"><?php echo jn_icon('plus', 14); ?>一键发布</button>
                <button class="jn-btn sm ghost cp" type="button" onclick="cpText(this)">复制</button>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
        <label class="ai-lab" style="margin-top:14px">发到哪个板块</label>
        <select class="ai-in" id="aiCat">
          <?php
          $aiCatOpts = array();
          $poolId = 2;
          foreach (jn_cats_all() as $cid => $nm) { if (trim((string)$nm) === '泳池') { $poolId = (int)$cid; break; } }
          foreach (jn_cats_all() as $cid => $nm) {
              if ((int)$cid === $poolId) array_unshift($aiCatOpts, array((int)$cid, (string)$nm));
              else $aiCatOpts[] = array((int)$cid, (string)$nm);
          }
          foreach (array_slice($aiCatOpts, 0, 24) as $co) {
              echo '<option value="' . $co[0] . '"' . ($co[0] === $poolId ? ' selected' : '') . '>' . htmlspecialchars($co[1], ENT_QUOTES, 'UTF-8') . '</option>';
          }
          ?>
        </select>
        <div id="aiPubTip" style="margin-top:8px"></div>
        <div class="jn-row" style="margin-top:12px">
          <a class="jn-btn sm ghost" href="./water.php">去水帖面板</a>
          <a class="jn-btn sm ghost" href="./community.php">去社区看看</a>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('shield', 17); ?>说明</div>
    <div class="ai-tip">
      装 APK 后可以在这里直接「一键发布」（走官方原生签名）；纯网页版没有原生库，点发布会提示去 APK 里发，仍可一键复制文案。<br>
      支持 OpenAI、DeepSeek、通义千问、Kimi、硅基流动、one-api 等所有 OpenAI 兼容接口；不想配 Key 就选免费线路。<br>
      选好线路后，自动顶帖 / 自动回复页也能勾「这一条让 AI 现写」，不用再自己囤话术。
    </div>
  </div>

  <div class="jn-row" style="margin:14px 0 28px">
    <a class="jn-btn ghost" href="./tool.php" style="flex:1">返回面板</a>
  </div>
</div>
<script>
function cpText(btn){
  var t = btn.parentNode.querySelector('.tt').getAttribute('data-t') || '';
  function done(ok){ btn.textContent = ok ? '已复制' : '复制失败'; setTimeout(function(){ btn.textContent='复制'; }, 1200); }
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(t).then(function(){ done(true); }, function(){ fallback(); });
  } else { fallback(); }
  function fallback(){
    try {
      var ta = document.createElement('textarea');
      ta.value = t; ta.style.position='fixed'; ta.style.opacity='0';
      document.body.appendChild(ta); ta.select();
      var ok = document.execCommand('copy'); document.body.removeChild(ta); done(ok);
    } catch(e){ done(false); }
  }
}
</script>
<script>
function publishAi(btn){
  var sel = document.getElementById('aiCat');
  window.jnPublish({
    title: btn.getAttribute('data-title'),
    body: btn.getAttribute('data-body'),
    btn: btn,
    cat: sel ? sel.value : '',
    catName: (sel && sel.options[sel.selectedIndex]) ? sel.options[sel.selectedIndex].text : '泳池',
    tipKey: 'ai',
    tipBox: document.getElementById('aiPubTip')
  });
}
</script>
<?php echo jn_publish_js(); ?>
</body>
</html>
