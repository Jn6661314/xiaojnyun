<?php
/* 验证码：PHP 内置的 GD 扩展不一定存在，这里用 SVG 直接输出，
   浏览器 <img src="verifycode.php"> 同样可用，且不依赖任何扩展 */
require_once __DIR__ . '/jn_core.php';
if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }

$code = '';
for ($i = 0; $i < 4; $i++) { $code .= (string)mt_rand(1, 9); }
$_SESSION['verifycode'] = $code;

header('Content-type: image/svg+xml');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

$w = 62; $h = 24;
echo '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '">';
echo '<rect width="100%" height="100%" fill="#ffffff"/>';
for ($i = 0; $i < 22; $i++) {
    $cx = mt_rand(0, $w); $cy = mt_rand(0, $h);
    $c = array('#00be00', '#be0000', '#b4c8c8', '#6a8cff');
    echo '<circle cx="' . $cx . '" cy="' . $cy . '" r="1" fill="' . $c[array_rand($c)] . '"/>';
}
for ($i = 0; $i < 4; $i++) {
    $x = 5 + $i * 14 + mt_rand(-2, 2);
    $y = 17 + mt_rand(-2, 2);
    $rot = mt_rand(-16, 16);
    echo '<text x="' . $x . '" y="' . $y . '" font-family="monospace" font-size="17" font-weight="700" fill="#222"'
        . ' transform="rotate(' . $rot . ' ' . $x . ' ' . $y . ')">' . $code[$i] . '</text>';
}
echo '</svg>';
