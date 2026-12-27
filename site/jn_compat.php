<?php
/* 老代码兼容层：PHP 7/8 已移除的正则函数 */
if (!function_exists('eregi')) {
    function eregi($pattern, $string, &$regs = null)
    { return preg_match('/' . str_replace('/', '\/', $pattern) . '/i', $string, $regs); }
}
if (!function_exists('ereg')) {
    function ereg($pattern, $string, &$regs = null)
    { return preg_match('/' . str_replace('/', '\/', $pattern) . '/', $string, $regs); }
}
if (!function_exists('eregi_replace')) {
    function eregi_replace($pattern, $replacement, $string)
    { return preg_replace('/' . str_replace('/', '\/', $pattern) . '/i', $replacement, $string); }
}
if (!function_exists('ereg_replace')) {
    function ereg_replace($pattern, $replacement, $string)
    { return preg_replace('/' . str_replace('/', '\/', $pattern) . '/', $replacement, $string); }
}
if (!function_exists('split')) {
    function split($pattern, $string, $limit = -1)
    { return preg_split('/' . str_replace('/', '\/', $pattern) . '/', $string, $limit); }
}
