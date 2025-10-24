<?php
/**
 * Synlang URL Debug (MU plugin) — 仅管理员可见
 */
if (!defined('ABSPATH')) exit;

add_action('wp_footer', function () {
    if ( ! current_user_can('manage_options') ) return;

    $core = class_exists('Synlang_Lite') ? \Synlang_Lite::instance() : null;
    $opts = $core ? (array)$core->opts : [];
    $raw  = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');

    // 计算 tail（剥掉可能已有的语言前缀）
    $tail = ltrim($raw, '/');
    $langs = isset($opts['languages']) ? (array)$opts['languages'] : [];
    foreach ($langs as $c) {
        $c = strtolower(trim($c));
        if ($c && (stripos($tail, $c.'/') === 0 || $tail === $c)) {
            $tail = ltrim(substr($tail, strlen($c)), '/');
            break;
        }
    }

    // 构造每个语言的目标链接（与修正版一致的算法）
    $def  = isset($opts['default_lang']) ? strtolower($opts['default_lang']) : '';
    $map  = function_exists('synlang_lite_enabled_langs') ? (array)synlang_lite_enabled_langs() : [];
    $base = home_url('/', is_ssl() ? 'https' : 'http');
    $links = [];
    foreach ($langs as $code) {
        $code = strtolower(trim($code));
        if (!$code) continue;
        $is_def = ($def && $code === $def);
        if ($is_def) {
            $href = rtrim($base, '/') . '/';
        } else {
            $prefix = !empty($map[$code]['prefix']) ? rtrim($map[$code]['prefix'], '/') . '/' : '/'.$code.'/';
            $href = rtrim($base, '/') . $prefix;
        }
        if ($tail !== '' && $tail !== '/') $href .= ltrim($tail, '/');
        $links[$code] = trailingslashit($href);
    }

    echo '<div style="background:#111;color:#fff;padding:10px;margin:20px 0;font:12px/1.5 monospace;z-index:99999">';
    echo '<strong>Synlang URL Debug</strong><br>';
    echo 'REQUEST_URI: <code>'.esc_html($raw).'</code><br>';
    echo 'Tail(after strip): <code>'.esc_html($tail).'</code><br>';
    echo 'Default Lang: <code>'.esc_html($def).'</code><br>';
    echo 'Languages: <code>'.esc_html(implode(",", $langs)).'</code><br>';
    echo 'Generated Links:<br><ul style="margin:6px 0 0 18px">';
    foreach ($links as $k=>$v){
        echo '<li><code>'.esc_html($k).'</code> =&gt; <a style="color:#9cf" href="'.esc_url($v).'" target="_blank">'.esc_html($v).'</a></li>';
    }
    echo '</ul></div>';
});
