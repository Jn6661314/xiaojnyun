<?php
/* ===================================================================
 * ui.php —— 小Jn 统一设计系统（v2.6.4 · 签到改官方原生签名参数（cat_id+time+sign））
 *  设计语言：深空灰底 + 蓝绿强调 + 大圆角卡片 + 手绘线性 SVG 图标
 * =================================================================== */

if (!function_exists('jn_icon')) {

function jn_icon($name, $size = 20)
{
    $p = array(
        'signin'   => '<path d="M4 12.5l4.6 4.4L20 6.5"/><path d="M3.5 5.2h8.8"/>',
        'community'=> '<circle cx="12" cy="12" r="8.6"/><path d="M15.4 8.6l-2 4.8-4.8 2 2-4.8z"/>',
        'search'   => '<circle cx="10.8" cy="10.8" r="6.2"/><path d="M15.4 15.4L21 21"/>',
        'chart'    => '<path d="M4 20V4"/><path d="M4 20h16"/><path d="M8 17v-5"/><path d="M12.5 17V8.5"/><path d="M17 17v-3"/>',
        'message'  => '<path d="M4.2 5.4h15.6v10.2H9.6L4.2 19z"/><path d="M8 9h8"/><path d="M8 12h5"/>',
        'star'     => '<path d="M12 4.2l2.4 5.1 5.6.7-4.1 3.9 1.1 5.5L12 16.7 6.9 19.4l1.1-5.5L3.9 10l5.6-.7z"/>',
        'users'    => '<circle cx="9" cy="8.6" r="3.4"/><path d="M3.4 19.4c.6-3.2 2.8-5 5.6-5s5 1.8 5.6 5"/><path d="M16.2 6.4a3 3 0 010 5.6"/><path d="M17.6 14.8c1.7.6 2.8 2 3.1 4.2"/>',
        'doc'      => '<path d="M6 3.6h8l4 4v12.8H6z"/><path d="M14 3.6v4h4"/><path d="M9 12h6"/><path d="M9 16h4"/>',
        'account'  => '<circle cx="12" cy="8.4" r="3.6"/><path d="M4.8 20.2c.8-3.6 3.6-5.6 7.2-5.6s6.4 2 7.2 5.6"/>',
        'exit'     => '<path d="M14 4.4H6v15.2h8"/><path d="M16.4 8.6L20.4 12l-4 3.4"/><path d="M10 12h10"/>',
        'plus'     => '<path d="M12 5v14"/><path d="M5 12h14"/>',
        'trash'    => '<path d="M5.4 7h13.2"/><path d="M9.4 7V4.6h5.2V7"/><path d="M7 7l.9 12.2h8.2L17 7"/>',
        'switch'   => '<path d="M4.6 9.2A7.6 7.6 0 0119 8.4"/><path d="M19.4 14.8A7.6 7.6 0 015 15.6"/><path d="M17.6 4.4v4h-4"/><path d="M6.4 19.6v-4h4"/>',
        'home'     => '<path d="M4.4 11.4L12 4.6l7.6 6.8"/><path d="M6.6 10.6V19.4h10.8v-8.8"/><path d="M10.2 19.4v-4.6h3.6v4.6"/>',
        'shield'   => '<path d="M12 3.8l7.2 2.6v6c0 4-3 6.6-7.2 8.2-4.2-1.6-7.2-4.2-7.2-8.2v-6z"/><path d="M9 12l2.2 2.2L15.4 10"/>',
        'link'     => '<path d="M10.4 13.6a4 4 0 005.6 0l2.4-2.4a4 4 0 10-5.6-5.6l-1 1"/><path d="M13.6 10.4a4 4 0 00-5.6 0L5.6 12.8a4 4 0 105.6 5.6l1-1"/>',
        'clock'    => '<circle cx="12" cy="12" r="8.4"/><path d="M12 7.4V12l3.4 2"/>',
        'spark'    => '<path d="M12 4v5"/><path d="M12 15v5"/><path d="M4 12h5"/><path d="M15 12h5"/><path d="M7 7l2.6 2.6"/><path d="M14.4 14.4L17 17"/>',
        'gift'     => '<path d="M4.7 10.2h14.6v9.4H4.7z"/><path d="M3.5 10.2V6.9h17v3.3"/><path d="M12 6.9v12.7"/><path d="M12 6.9S10.5 3.4 8 3.4A2.2 2.2 0 008 6.9z"/><path d="M12 6.9s1.5-3.5 4-3.5a2.2 2.2 0 010 3.5z"/>',
        'code'     => '<path d="M9 8l-4 4 4 4"/><path d="M15 8l4 4-4 4"/>',
        'grid'     => '<path d="M4.6 4.6h6v6h-6z"/><path d="M13.4 4.6h6v6h-6z"/><path d="M4.6 13.4h6v6h-6z"/><path d="M13.4 13.4h6v6h-6z"/>',
        'image'    => '<path d="M4.2 5.4h15.6v13.2H4.2z"/><circle cx="9" cy="10" r="1.7"/><path d="M5 17.1l4.8-4.8 3.2 3.2 2.4-2.2 3.4 3.8"/>',
        'robot'    => '<path d="M6.4 8.4h11.2v9.3H6.4z"/><path d="M12 4.4v4"/><circle cx="12" cy="3.6" r="1.2"/><path d="M9.7 12.4v1.6"/><path d="M14.3 12.4v1.6"/><path d="M3.5 11.6v2.8"/><path d="M20.5 11.6v2.8"/>',
        'quote'    => '<path d="M9.6 7.6C7.2 8.3 5.8 10 5.8 12.4c0 1.9 1.1 3.2 2.8 3.2 1.5 0 2.6-1 2.6-2.5 0-1.4-.9-2.4-2.2-2.4h-.4c.3-1 1-1.7 2.1-2.1z"/><path d="M18.1 7.6c-2.4.7-3.8 2.4-3.8 4.8 0 1.9 1.1 3.2 2.8 3.2 1.5 0 2.6-1 2.6-2.5 0-1.4-.9-2.4-2.2-2.4h-.4c.3-1 1-1.7 2.1-2.1z"/>',
        'sliders'  => '<path d="M4.6 7.4h9"/><path d="M17.2 7.4h2.2"/><circle cx="15.4" cy="7.4" r="2.1"/><path d="M4.6 16.6h4"/><path d="M12.4 16.6h7"/><circle cx="10.4" cy="16.6" r="2.1"/>',
    );
    $d = isset($p[$name]) ? $p[$name] : $p['spark'];
    return '<svg viewBox="0 0 24 24" width="' . $size . '" height="' . $size . '" fill="none" '
         . 'stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">' . $d . '</svg>';
}

function jn_ui_css()
{
    return '<style>
:root{
  --bg:#0a0d11; --bg2:#0f141a; --card:#151b23; --card2:#1a222c;
  --line:#232d39; --line2:#2c3948;
  --tx:#e7edf5; --tx2:#93a1b3; --tx3:#64717f;
  --acc:#3f8cff; --acc2:#20c7a8; --warn:#ffb45c; --bad:#ff6f6f;
  --r-lg:20px; --r-md:14px; --r-sm:10px;
  --shadow:0 8px 26px rgba(0,0,0,.38);
}
*{box-sizing:border-box;-webkit-tap-highlight-color:transparent}
html,body{margin:0;padding:0}
html{background:#06090d}
body{color:var(--tx);font:15px/1.6 -apple-system,BlinkMacSystemFont,"PingFang SC","Microsoft YaHei",sans-serif;
  -webkit-font-smoothing:antialiased;min-height:100%;
  background:
    radial-gradient(760px 380px at 8% -10%,rgba(63,140,255,.20),transparent 68%),
    radial-gradient(620px 320px at 96% 2%,rgba(32,199,168,.15),transparent 66%),
    linear-gradient(180deg,rgba(6,9,13,.72) 0%,rgba(6,9,13,.86) 42%,rgba(5,8,11,.93) 100%),
    url(./img/bg-main.jpg) center top / cover no-repeat,
    #06090d;
  background-attachment:fixed,fixed,fixed,fixed;
  background-color:#06090d}
body:before{content:"";position:fixed;inset:0;z-index:0;pointer-events:none;opacity:.5;
  background-image:radial-gradient(rgba(140,180,230,.10) 1px,transparent 1px);
  background-size:22px 22px}
body:after{content:"";position:fixed;inset:auto 0 0 0;height:180px;pointer-events:none;z-index:0;
  background:linear-gradient(180deg,transparent,rgba(4,7,10,.75))}
.jn-wrap{position:relative;z-index:1}
.jn-wrap:before{content:"";position:absolute;left:-70px;top:-64px;width:250px;height:250px;border-radius:50%;
  background:radial-gradient(circle,rgba(63,140,255,.20),transparent 68%);pointer-events:none;z-index:-1}
.jn-wrap{max-width:720px;margin:0 auto;padding:64px 14px 48px}
a{color:var(--acc);text-decoration:none}
.jn-h1{font-size:22px;font-weight:700;letter-spacing:.2px;margin:6px 0 4px}
.jn-sub{color:var(--tx2);font-size:13px;margin-bottom:4px}
.jn-card{background:linear-gradient(180deg,rgba(26,35,46,.80),rgba(16,22,29,.86));border:1px solid rgba(120,160,210,.14);
  border-radius:var(--r-lg);padding:16px;margin-top:14px;box-shadow:var(--shadow),inset 0 1px 0 rgba(255,255,255,.05);
  backdrop-filter:blur(16px) saturate(1.1);-webkit-backdrop-filter:blur(16px) saturate(1.1)}
.jn-card.tight{padding:13px}
.jn-card h2,.jn-card-t{font-size:15px;font-weight:650;margin:0 0 12px;display:flex;align-items:center;gap:8px}
.jn-card h2 svg,.jn-card-t svg{color:var(--acc)}
.jn-tag{font-size:11px;color:var(--tx3);font-weight:400;border:1px solid var(--line);padding:1px 7px;border-radius:20px}
.jn-hero{background:linear-gradient(150deg,rgba(22,40,63,.86),rgba(12,18,26,.92) 62%);
  border:1px solid rgba(96,150,220,.22);border-radius:var(--r-lg);padding:16px;margin-top:14px;position:relative;
  overflow:hidden;box-shadow:var(--shadow),inset 0 1px 0 rgba(255,255,255,.06);
  backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px)}
.jn-hero:before{content:"";position:absolute;inset:0;background:url(./img/bg-hero.jpg) center/cover no-repeat;
  opacity:.30;mix-blend-mode:screen;pointer-events:none}
.jn-hero>*{position:relative;z-index:1}
.jn-hero:after{content:"";position:absolute;right:-46px;top:-46px;width:150px;height:150px;border-radius:50%;
  background:radial-gradient(circle,rgba(32,199,168,.28),transparent 70%)}
.jn-avatar{width:52px;height:52px;border-radius:50%;background:#0e1a2a;border:1px solid #2b4055;display:flex;
  align-items:center;justify-content:center;font-weight:700;font-size:18px;color:#8fc0ff;overflow:hidden;flex:0 0 auto}
.jn-avatar img{width:100%;height:100%;object-fit:cover}
.jn-idline{display:flex;align-items:center;gap:12px;position:relative;z-index:1}
.jn-name{font-size:17px;font-weight:700}
.jn-meta{color:var(--tx2);font-size:12.5px;margin-top:3px}
.jn-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:14px;position:relative;z-index:1}
.jn-stat{background:linear-gradient(180deg,rgba(255,255,255,.06),rgba(255,255,255,.02));
  border:1px solid rgba(130,175,230,.16);border-radius:var(--r-md);padding:9px 10px;
  backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px)}
.jn-stat b{display:block;font-size:16px;font-weight:700}
.jn-stat i{font-style:normal;font-size:11px;color:var(--tx3)}
.jn-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:11px 16px;border-radius:var(--r-md);
  border:1px solid rgba(120,180,255,.28);color:#fff;font-size:14px;font-weight:650;cursor:pointer;
  text-decoration:none;line-height:1.2;font-family:inherit;
  background:linear-gradient(180deg,#579cff,#2a6fd6 82%,#235db4);
  box-shadow:0 6px 18px rgba(42,111,214,.30),inset 0 1px 0 rgba(255,255,255,.22)}
.jn-btn:active{transform:translateY(1px);opacity:.92}
.jn-btn.ghost{background:var(--card2);border-color:var(--line2);color:#cfd9e6;font-weight:550}
.jn-btn.danger{background:linear-gradient(180deg,#e0554f,#b23530)}
.jn-btn.ok{background:linear-gradient(180deg,#1fc9a5,#149c80)}
.jn-btn.sm{padding:7px 12px;font-size:12.5px;border-radius:10px}
.jn-btn.block{width:100%}
.jn-row{display:flex;gap:9px;flex-wrap:wrap;align-items:center}
.jn-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(104px,1fr));gap:10px}
.jn-tile{background:linear-gradient(170deg,rgba(30,41,54,.78),rgba(17,23,30,.84));border:1px solid rgba(120,160,210,.14);
  border-radius:var(--r-md);padding:14px 10px 12px;display:flex;flex-direction:column;align-items:center;gap:7px;
  color:var(--tx);text-align:center;box-shadow:inset 0 1px 0 rgba(255,255,255,.045);
  backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);position:relative;overflow:hidden}
.jn-tile:before{content:"";position:absolute;left:0;right:0;top:0;height:52%;pointer-events:none;border-radius:inherit;
  background:linear-gradient(180deg,rgba(255,255,255,.05),transparent)}
.jn-tile:active{background:#212b37;border-color:#38506c}
.jn-tile .ico{width:38px;height:38px;border-radius:13px;
  background:linear-gradient(160deg,rgba(63,140,255,.26),rgba(32,199,168,.13));
  border:1px solid rgba(110,160,225,.30);display:flex;align-items:center;justify-content:center;color:#a9cdff;
  box-shadow:0 4px 14px rgba(40,90,160,.22),inset 0 1px 0 rgba(255,255,255,.10)}
.jn-tile:nth-child(3n+1) .ico{background:linear-gradient(160deg,rgba(63,140,255,.28),rgba(63,140,255,.08));color:#a9cdff}
.jn-tile:nth-child(3n+2) .ico{background:linear-gradient(160deg,rgba(32,199,168,.26),rgba(32,199,168,.07));color:#8fe6d3}
.jn-tile:nth-child(3n) .ico{background:linear-gradient(160deg,rgba(190,120,255,.24),rgba(120,90,255,.08));color:#d3b7ff}
.jn-tile:hover{border-color:rgba(120,180,255,.34)}
.jn-tile b{font-size:13.5px;font-weight:600}
.jn-tile i{font-style:normal;font-size:11px;color:var(--tx3);line-height:1.35}
.jn-field{margin-top:11px}
.jn-field label{display:block;font-size:12.5px;color:var(--tx2);margin-bottom:6px}
input[type=text],input[type=password],input[type=tel],textarea,select{width:100%;padding:12px 13px;
  border-radius:var(--r-md);border:1px solid rgba(130,170,220,.18);background:rgba(9,13,18,.72);color:var(--tx);
  font-size:15px;outline:none;font-family:inherit;backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px)}
input:focus,textarea:focus{border-color:#3f74c8;box-shadow:0 0 0 3px rgba(63,140,255,.14)}
textarea{min-height:96px;resize:vertical;line-height:1.5}
.jn-kv{display:flex;justify-content:space-between;gap:10px;padding:9px 0;font-size:13.5px;border-bottom:1px solid #1c242e}
.jn-kv:last-child{border-bottom:0}
.jn-kv span:first-child{color:var(--tx2)}
.jn-note{color:var(--tx3);font-size:12px;line-height:1.55}
.jn-alert{padding:11px 13px;border-radius:var(--r-md);font-size:13px;line-height:1.5;margin-top:11px;border:1px solid}
.jn-alert.err{background:rgba(255,111,111,.08);border-color:rgba(255,111,111,.34);color:#ffb3b3}
.jn-alert.ok{background:rgba(32,199,168,.08);border-color:rgba(32,199,168,.32);color:#8fe6d3}
.jn-alert.info{background:rgba(63,140,255,.08);border-color:rgba(63,140,255,.3);color:#a8cbff}
.jn-list{margin:0;padding:0;list-style:none}
.jn-item{display:flex;align-items:center;gap:11px;padding:11px 0;border-bottom:1px solid #1c242e}
.jn-item:last-child{border-bottom:0}
.jn-item .main{flex:1;min-width:0}
.jn-item .t{font-size:14px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.jn-item .s{font-size:11.5px;color:var(--tx3);margin-top:2px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.jn-badge{font-size:11px;padding:2px 8px;border-radius:20px;background:rgba(63,140,255,.16);color:#9ec7ff;
  border:1px solid rgba(63,140,255,.3);white-space:nowrap}
.jn-badge.g{background:rgba(32,199,168,.14);color:#8fe6d3;border-color:rgba(32,199,168,.3)}
.jn-badge.r{background:rgba(255,111,111,.13);color:#ffb3b3;border-color:rgba(255,111,111,.3)}
table.jn-table{width:100%;border-collapse:collapse;font-size:13px}
.jn-table th{color:var(--tx3);font-weight:500;font-size:11.5px;text-align:left;padding:7px 6px;border-bottom:1px solid var(--line)}
.jn-table td{padding:9px 6px;border-bottom:1px solid #1c242e}
.jn-table tr:last-child td{border-bottom:0}
.jn-table td.num{font-variant-numeric:tabular-nums;color:var(--tx2)}
.jn-empty{text-align:center;color:var(--tx3);font-size:13px;padding:26px 0}
.jn-sep{height:1px;background:var(--line);margin:14px 0}
.jn-split{display:grid;grid-template-columns:1fr 1fr;gap:10px}
@media(max-width:400px){.jn-split{grid-template-columns:1fr}.jn-grid{grid-template-columns:repeat(3,1fr)}}
.jn-details{border:1px solid var(--line);border-radius:var(--r-md);padding:11px 13px;margin-top:12px;background:rgba(255,255,255,.015)}
.jn-details summary{font-size:13px;color:var(--tx2);cursor:pointer;outline:none}
.jn-details[open] summary{color:var(--tx);margin-bottom:8px}
.spin{display:inline-block;width:14px;height:14px;border:2px solid rgba(255,255,255,.35);border-top-color:#fff;border-radius:50%;animation:sp .8s linear infinite}
@keyframes sp{to{transform:rotate(360deg)}}
/* 旧类名兼容（早期页面仍用 wrap/card/btn/tile） */
.wrap{max-width:720px;margin:0 auto;padding:16px 14px 48px}
.dim{color:var(--tx2);font-size:12.5px}
.card{background:linear-gradient(180deg,rgba(26,35,46,.80),rgba(16,22,29,.86));border:1px solid rgba(120,160,210,.14);
  border-radius:var(--r-lg);padding:16px;margin-top:14px;backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px)}
.card h2{font-size:15px;margin:0 0 10px;display:flex;align-items:center;gap:8px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:11px 16px;border-radius:var(--r-md);
  border:1px solid transparent;background:linear-gradient(180deg,#4b93ff,#2a6fd6);color:#fff;font-size:14px;
  font-weight:650;text-decoration:none;cursor:pointer;font-family:inherit}
.btn.ghost{background:var(--card2);border-color:var(--line2);color:#cfd9e6;font-weight:550}
.btn.danger{background:linear-gradient(180deg,#e0554f,#b23530)}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(104px,1fr));gap:10px}
.tile{background:var(--card2);border:1px solid var(--line);border-radius:var(--r-md);padding:13px 10px;color:var(--tx);text-align:center}
.tile b{display:block;font-size:13.5px}
.tile i{font-style:normal;font-size:11px;color:var(--tx3)}
.kv{display:flex;justify-content:space-between;gap:10px;padding:9px 0;font-size:13.5px;border-bottom:1px solid #1c242e}
.kv span:first-child{color:var(--tx2)}
.ok{color:#38d39f}.bad{color:#ff8a8a}
h1{font-size:22px;margin:6px 0 4px}
</style>';
}

function jn_alert($text, $type = 'info')
{
    return '<div class="jn-alert ' . $type . '">' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</div>';
}

}
