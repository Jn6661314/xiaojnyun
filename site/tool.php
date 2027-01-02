<?php
require_once __DIR__ . '/jn_core.php';
require_once __DIR__ . '/ui.php';

$nick = jn_name(); $uid = jn_uid(); $lv = '-'; $crd = 0; $intg = 0; $ava = ''; $exp = 0; $sign = 0;
if (jn_logged()) {
    $r = jn_api('user/info', array('user_id' => jn_uid()));
    if (isset($r['status']) && $r['status'] == 1) {
        $f = jn_user_fields($r);
        if ($f['nick'] !== '') $nick = $f['nick'];
        if ($f['uid'] !== '')  $uid  = $f['uid'];
        if ($f['level'] !== '') $lv  = $f['level'];
        $crd  = $f['credits'];
        $intg = $f['integral'];
        $exp  = $f['experience'];
        $ava  = $f['avatar'];
        /* user/info 没有 isSign 字段，签到状态以官方 signin/detail 为准 */
        $sign = jn_signed_today(jn_uid()) ? 1 : 0;
        if ($sign) { $signDays = jn_sign_official(); }
    }
}
$cats = jn_cats_all();
$accs = jn_acc_all();
/* 只是面板上的小红点：读缓存，不在这页发网络请求 */
$updCache = jn_update_cache();
$updBadge = jn_update_has_new($updCache) ? ' · 有新版本 ' . htmlspecialchars($updCache['tag'], ENT_QUOTES, 'UTF-8') : '';
$tiles = array(
    array('signin.php',   'signin',    '一键签到', '全部板块逐个签'),
    array('multisign.php', 'signin',   '多账号签到', count($accs) . ' 个账号逐个签'),
    array('accounts.php', 'account',   '账号管理', count($accs) . ' 个已存账号'),
    array('community.php','community', '社区',     '板块 · 热帖'),
    array('idquery.php',  'search',    'ID 查询',  '链接转 ID'),
    array('stats.php',    'chart',     '板块统计', '按热度排序'),
    array('message2.php', 'message',   '消息',     '回复 · 通知'),
    array('favorites.php','star',      '我的收藏', '收藏的帖子'),
    array('friendship.php','users',    '关注粉丝', '关系列表'),
    array('mpost.php',    'doc',       '我的帖子', '发帖记录'),
    array('audit.php',    'shield',    '审核帖',   '审核中 · 未通过'),
    array('newpost.php',  'plus',      '发帖',     '原生签名 · 直发'),
    array('signsvc.php',  'shield',    '签名诊断', '检查原生桥'),
    array('water.php',    'spark',     '批量水帖', '生成文案 · 图文编辑'),
    array('upload.php',   'image',     '图片上传', '选图拿直链'),
    array('ai.php',       'robot',     'AI 写内容', '接自己的 AI'),
    array('beg.php',      'message',   '葫芦乞讨', '发帖讨 + 捞热帖'),
    array('hulu.php',     'gift',      '送葫芦',   '给帖子送葫芦'),
    array('auto.php?tab=bump',  'clock',     '自动顶帖', '发一条再删'),
    array('auto.php?tab=reply', 'message',   '自动回复', '回帖里的新评论'),
    array('oldtools.php', 'grid',      '旧工具目录', '云端版 68 项'),
    array('tool_old.php', 'sliders',   '旧控制面板', '原样保留'),
    array('src.php',      'code',      '源码',     '本仓库'),
);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<meta name="theme-color" content="#0a0d11">
<title>小Jn · 面板</title>
<?php echo jn_ui_css(); ?>
</head>
<body>
<div class="jn-wrap">

  <div class="jn-hero">
    <?php if (jn_logged()): ?>
      <div class="jn-idline">
        <div class="jn-avatar">
          <?php if ($ava !== ''): ?><img src="<?php echo htmlspecialchars($ava, ENT_QUOTES, 'UTF-8'); ?>" referrerpolicy="no-referrer" alt=""><?php else: echo htmlspecialchars(mb_substr($nick, 0, 1, 'UTF-8'), ENT_QUOTES, 'UTF-8'); endif; ?>
        </div>
        <div style="min-width:0">
          <div class="jn-name"><?php echo htmlspecialchars($nick, ENT_QUOTES, 'UTF-8'); ?></div>
          <div class="jn-meta">UID <?php echo $uid; ?> · Lv.<?php echo $lv; ?> · <?php echo $sign ? ('今日已签到' . (isset($signDays['days']) && $signDays['days'] ? ' · 连续 ' . (int)$signDays['days'] . ' 天' : '')) : '今日未签到'; ?></div>
        </div>
      </div>
      <div class="jn-stats">
        <div class="jn-stat"><b><?php echo number_format((int)$crd); ?></b><i>葫芦</i></div>
        <div class="jn-stat"><b><?php echo number_format((int)$intg); ?></b><i>贡献</i></div>
        <div class="jn-stat"><b><?php echo number_format((int)$exp); ?></b><i>经验</i></div>
      </div>
      <div class="jn-row" style="margin-top:13px;position:relative;z-index:1">
        <a class="jn-btn sm" href="./signin.php"><?php echo jn_icon('signin', 15); ?>一键签到</a>
        <a class="jn-btn sm ghost" href="./user.php?uid=<?php echo $uid; ?>">我的主页</a>
        <a class="jn-btn sm" href="./multisign.php"><?php echo jn_icon('signin', 15); ?>多账号签到</a>
        <a class="jn-btn sm ghost" href="./accounts.php">切换账号</a>
        <a class="jn-btn sm ghost" href="./login.php?logout=1" onclick="return confirm('确定退出当前账号？退出后需要重新登录。')">退出</a>
      </div>
    <?php else: ?>
      <div class="jn-idline">
        <div class="jn-avatar"><?php echo jn_icon('account', 24); ?></div>
        <div>
          <div class="jn-name">未登录</div>
          <div class="jn-meta">登录后可签到、收藏、点赞、看消息</div>
        </div>
      </div>
      <div class="jn-row" style="margin-top:14px;position:relative;z-index:1">
        <a class="jn-btn" href="./login.php" style="flex:1">手机号 + 密码登录</a>
      </div>
    <?php endif; ?>
  </div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('spark', 17); ?>功能<span class="jn-tag"><?php echo count($cats); ?> 板块已接入</span></div>
    <div class="jn-grid">
      <?php foreach ($tiles as $t): ?>
        <a class="jn-tile" href="./<?php echo $t[0]; ?>">
          <span class="ico"><?php echo jn_icon($t[1], 20); ?></span>
          <b><?php echo $t[2]; ?></b>
          <i><?php echo $t[3]; ?></i>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('spark', 17); ?>版本与更新<span class="jn-tag">v<?php echo JN_APP_VER; ?><?php echo $updBadge; ?></span></div>
    <div class="jn-note">网页部分支持免安装热更新：下完直接换文件，账号和登录态在 www 外面，不会被清。</div>
    <div class="jn-row" style="margin-top:12px">
      <a class="jn-btn sm" href="./update.php?check=1">检查更新</a>
      <a class="jn-btn sm ghost" href="./multisign.php">多账号一键签</a>
    </div>
  </div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('shield', 17); ?>云端版旧工具<span class="jn-tag">原样保留</span></div>
    <div class="jn-note">云端版 171 个页面全部保留，已逐页探活：能跑的直接进，跑不通的会给出原因说明，不会再静默跳走。</div>
    <div class="jn-row" style="margin-top:12px">
      <a class="jn-btn sm ghost" href="./oldtools.php">旧工具目录</a>
      <a class="jn-btn sm ghost" href="./tool_old.php">旧控制面板</a>
      <a class="jn-btn sm ghost" href="./src.php">源码</a>
    </div>
  </div>

  <div class="jn-card">
    <div class="jn-card-t"><?php echo jn_icon('shield', 17); ?>界面出处</div>
    <div class="jn-note">
      本工具的界面（配色、图标、页面结构）沿用 <b>滑稽MC</b> 的「小Jn云端版」，是它的融合版延续，跟《击钹大作战》原作者 <b>奇妙な美術館</b> 没有任何关系，也不是照着那边做的。葫芦侠社区数据接口归葫芦侠官方所有。
    </div>
  </div>

  <div style="text-align:center;margin-top:18px" class="jn-note">小Jn 融合版 v<?php echo JN_APP_VER; ?> · 界面设计：滑稽MC · 本地运行 · 账号信息只存在本机</div>
</div>
</body>
</html>
