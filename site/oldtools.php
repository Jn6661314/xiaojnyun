<?php
require_once __DIR__ . '/jn_core.php';
require_once __DIR__ . '/ui.php';
/* 只保留“能直接打开、有完整界面”的页面；纯接口页（只被其它页面内部调用，直接打开是空白/JSON/报错）已从导航移除 */
$groups = array(
  array('title' => '批量与账号', 'note' => '批量加号、登录态、多账号相关的老页面', 'items' => array(
    array('Jn面板', 'addapi2.php'),
    array('小Jn——QQ登录', 'qqdl.php'),
    array('小Jn——一言词库创建/编辑', 'qtck.php'),
    array('小Jn——一言词库创建/编辑', 'yyck.php'),
    array('小Jn——专属词库创建/编辑', 'yourck.php'),
    array('小Jn——专属词库设置', 'yourckd.php'),
    array('小Jn——大佬梦幻联动-批量关注', 'plgzgj.php'),
    array('小Jn——大佬梦幻联动-批量取关', 'plqggj.php'),
    array('小Jn——大佬梦幻联动-批量换头像', 'plhtxgj.php'),
    array('小Jn——大佬梦幻联动-批量点赞', 'pldzgj.php'),
    array('小Jn——大佬梦幻联动-批量转移葫芦', 'plshlgj.php'),
    array('小Jn——大佬梦幻联动-批量顶帖', 'pldtgj.php'),
    array('小Jn——批量管理前端', 'jqrqd.php'),
    array('小Jn——批量管理添加', 'addapi.php'),
    array('小Jn——批量管理添加', 'add.php'),
    array('小Jn——批量管理监控key设置', 'key2.php'),
    array('小Jn——批量管理监控key设置', 'key.php'),
    array('小Jn——批量管理监控地址key设置', 'keyapi.php'),
    array('小Jn——批量管理管理', 'jqrcz.php'),
    array('小Jn——活动添加', 'addhdapi.php'),
    array('小Jn——活动添加', 'addhd.php'),
    array('小Jn——监控添加', 'addjkapi.php'),
    array('小Jn——监控添加', 'addjk.php'),
    array('小Jn——自定义面板', 'ckdiy.php'),
    array('小Jn——词库添加', 'ckbj.php'),
    array('小Jn——词库编辑', 'ckdt.php'),
    array('小Jn——词库编辑', 'ckqt.php'),
    array('小Jn——词库编辑', 'ckyy.php'),
    array('小Jn——账号批量添加', 'add2.php'),
    array('小Jn——顶帖词库创建/编辑', 'dtck.php'),
    array('小Jn批量删帖', 'plstz.php'),
    array('小Jn批量管理使用条款', 'shouldread.php'),
    array('小Jn批量管理功能介绍', 'jc.php'),
    array('帖子列表-JnAPI', 'tzck.php'),
  )),
  array('title' => '签到与领取', 'note' => '各版本签到、葫芦领取类页面', 'items' => array(
    array('autoqd', 'autoqd.php'),
    array('jnqthlqd', 'jnqthlqd.php'),
    array('yyqd', 'yyqd.php'),
    array('小Jn——活动管理', 'hdjqrcz.php'),
    array('小Jn转移葫芦', 'hulu.php'),
  )),
  array('title' => '评论与盖楼', 'note' => '评论、盖楼类页面（写接口受限，部分只能看）', 'items' => array(
    array('lll', 'lll.php'),
    array('plczrj', 'plczrj.php'),
    array('小Jn——大佬梦幻联动-免费关注', 'plgz14839325.php'),
    array('小Jn——水帖面板', 'water.php'),
    array('小Jn消息中心', 'hqpl.php'),
  )),
  array('title' => '查询与数据', 'note' => '查询与数据统计页面', 'items' => array(
    array('小Jn帖子id获取工具', 'tzidhq.php'),
    array('小Jn消息中心', 'hqid.php'),
  )),
  array('title' => '站点与设置', 'note' => '站点信息与设置页面', 'items' => array(
    array('个性装扮', 'gxzb.php'),
    array('小Jn——网站管理', 'site.php'),
  )),
  array('title' => '其他工具', 'note' => '其余云端版遗留页面', 'items' => array(
    array('Jn——刷取任务创建', 'slll.php'),
    array('dlyl', 'dlyl.php'),
    array('gx', 'gx.php'),
    array('jnjqr', 'jnjqr.php'),
    array('jnqthl', 'jnqthl.php'),
    array('st1', 'st1.php'),
    array('st2', 'st2.php'),
    array('st3', 'st3.php'),
    array('st4', 'st4.php'),
    array('xiaojn666', 'xiaojn666.php'),
    array('亿梦云互联404错误', '404.php'),
    array('小Jn——DIY标签', 'xiaojndiybq.php'),
    array('小Jn——工具箱', 'box2.php'),
    array('小Jn——工具箱', 'box.php'),
    array('小Jn——监控管理', 'jkcz.php'),
    array('小Jn——管理', 'cz.php'),
    array('小Jn发展史', 'fz.php'),
    array('小Jn自动一言', 'yy.php'),
    array('帖子列表-JnAPI', 's.php'),
    array('错误信息反馈', 'dl.php'),
  )),
);
$hiddenN = 69;
$total = 0; foreach ($groups as $g) $total += count($g['items']);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<meta name="theme-color" content="#0a0d11">
<title>旧工具目录 · 小Jn</title>
<?php echo jn_ui_css(); ?>
</head>
<body>
<div class="jn-wrap">
  <div class="jn-h1">云端版旧工具</div>
  <div class="jn-sub">共 <?php echo $total; ?> 个入口，都是能直接打开、有完整界面的页面</div>
  <div class="jn-card"><?php echo jn_alert('纯接口页（' . $hiddenN . ' 个，只被其它页面内部调用，直接打开是空白、JSON 或报错）已从导航移除，功能不受影响：它们照旧在后台被调用。', 'info'); ?></div>
<?php foreach ($groups as $g): ?>
  <div class="jn-card"><div class="jn-card-t"><?php echo htmlspecialchars($g['title'], ENT_QUOTES, 'UTF-8'); ?><span class="jn-tag"><?php echo count($g['items']); ?> 个</span></div><div class="jn-note"><?php echo htmlspecialchars($g['note'], ENT_QUOTES, 'UTF-8'); ?></div><ul class="jn-list" style="margin-top:10px">
<?php foreach ($g['items'] as $it): ?>
    <li class="jn-item"><div class="main"><div class="t"><?php echo htmlspecialchars($it[0], ENT_QUOTES, 'UTF-8'); ?></div><div class="s"><?php echo htmlspecialchars($it[1], ENT_QUOTES, 'UTF-8'); ?></div></div><a class="jn-btn sm ghost" href="./<?php echo htmlspecialchars($it[1], ENT_QUOTES, 'UTF-8'); ?>">打开</a></li>
<?php endforeach; ?>
  </ul></div>
<?php endforeach; ?>
  <div class="jn-row" style="margin-top:16px">
    <a class="jn-btn ghost sm" href="./tool.php"><?php echo jn_icon('home', 15); ?>返回面板</a>
    <a class="jn-btn ghost sm" href="./tool_old.php">旧控制面板</a>
  </div>
</div>
</body>
</html>
