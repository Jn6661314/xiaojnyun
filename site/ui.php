<?php
/* ===================================================================
 * ui.php —— 小Jn 统一设计系统（v2.4）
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
body{background:radial-gradient(1200px 400px at 50% -160px,rgba(63,140,255,.16),transparent 70%),var(--bg);
  color:var(--tx);font:15px/1.6 -apple-system,BlinkMacSystemFont,"PingFang SC","Microsoft YaHei",sans-serif;
  -webkit-font-smoothing:antialiased}
.jn-wrap{max-width:720px;margin:0 auto;padding:64px 14px 48px}
a{color:var(--acc);text-decoration:none}
.jn-h1{font-size:22px;font-weight:700;letter-spacing:.2px;margin:6px 0 4px}
.jn-sub{color:var(--tx2);font-size:13px;margin-bottom:4px}
.jn-card{background:var(--card);border:1px solid var(--line);border-radius:var(--r-lg);padding:16px;margin-top:14px;box-shadow:var(--shadow)}
.jn-card.tight{padding:13px}
.jn-card h2,.jn-card-t{font-size:15px;font-weight:650;margin:0 0 12px;display:flex;align-items:center;gap:8px}
.jn-card h2 svg,.jn-card-t svg{color:var(--acc)}
.jn-tag{font-size:11px;color:var(--tx3);font-weight:400;border:1px solid var(--line);padding:1px 7px;border-radius:20px}
.jn-hero{background:linear-gradient(150deg,#16283f,#141b24 62%);border:1px solid #24354a;border-radius:var(--r-lg);
  padding:16px;margin-top:14px;position:relative;overflow:hidden;box-shadow:var(--shadow)}
.jn-hero:after{content:"";position:absolute;right:-46px;top:-46px;width:150px;height:150px;border-radius:50%;
  background:radial-gradient(circle,rgba(32,199,168,.28),transparent 70%)}
.jn-avatar{width:52px;height:52px;border-radius:50%;background:#0e1a2a;border:1px solid #2b4055;display:flex;
  align-items:center;justify-content:center;font-weight:700;font-size:18px;color:#8fc0ff;overflow:hidden;flex:0 0 auto}
.jn-avatar img{width:100%;height:100%;object-fit:cover}
.jn-idline{display:flex;align-items:center;gap:12px;position:relative;z-index:1}
.jn-name{font-size:17px;font-weight:700}
.jn-meta{color:var(--tx2);font-size:12.5px;margin-top:3px}
.jn-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:14px;position:relative;z-index:1}
.jn-stat{background:rgba(255,255,255,.03);border:1px solid var(--line);border-radius:var(--r-md);padding:9px 10px}
.jn-stat b{display:block;font-size:16px;font-weight:700}
.jn-stat i{font-style:normal;font-size:11px;color:var(--tx3)}
.jn-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:11px 16px;border-radius:var(--r-md);
  border:1px solid transparent;background:linear-gradient(180deg,#4b93ff,#2a6fd6);color:#fff;font-size:14px;
  font-weight:650;cursor:pointer;text-decoration:none;line-height:1.2;font-family:inherit}
.jn-btn:active{transform:translateY(1px);opacity:.92}
.jn-btn.ghost{background:var(--card2);border-color:var(--line2);color:#cfd9e6;font-weight:550}
.jn-btn.danger{background:linear-gradient(180deg,#e0554f,#b23530)}
.jn-btn.ok{background:linear-gradient(180deg,#1fc9a5,#149c80)}
.jn-btn.sm{padding:7px 12px;font-size:12.5px;border-radius:10px}
.jn-btn.block{width:100%}
.jn-row{display:flex;gap:9px;flex-wrap:wrap;align-items:center}
.jn-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(104px,1fr));gap:10px}
.jn-tile{background:var(--card2);border:1px solid var(--line);border-radius:var(--r-md);padding:14px 10px 12px;
  display:flex;flex-direction:column;align-items:center;gap:7px;color:var(--tx);text-align:center}
.jn-tile:active{background:#212b37;border-color:#38506c}
.jn-tile .ico{width:38px;height:38px;border-radius:12px;
  background:linear-gradient(160deg,rgba(63,140,255,.22),rgba(32,199,168,.12));
  border:1px solid #2c4257;display:flex;align-items:center;justify-content:center;color:#9ec7ff}
.jn-tile b{font-size:13.5px;font-weight:600}
.jn-tile i{font-style:normal;font-size:11px;color:var(--tx3);line-height:1.35}
.jn-field{margin-top:11px}
.jn-field label{display:block;font-size:12.5px;color:var(--tx2);margin-bottom:6px}
input[type=text],input[type=password],input[type=tel],textarea,select{width:100%;padding:12px 13px;
  border-radius:var(--r-md);border:1px solid var(--line2);background:#0c1116;color:var(--tx);font-size:15px;
  outline:none;font-family:inherit}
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
.card{background:var(--card);border:1px solid var(--line);border-radius:var(--r-lg);padding:16px;margin-top:14px}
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
