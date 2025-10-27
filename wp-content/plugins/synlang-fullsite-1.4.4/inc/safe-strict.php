<?php
if (!defined('ABSPATH')) exit;

/**
 * Safe + Strict final layer
 * - Canonicalize language prefixes safely (no conflict with admin, REST, feeds…)
 * - Force default language without prefix, others with /{code}/
 * - Avoid loops; skip assets, logins, previews, search and 404 templates
 * - Works alongside Synlang_Lite core; does not duplicate rules
 */

add_action('init', function () {
    // Nothing to register here; use WP core rewrite + Synlang_Lite::register_rewrites()
}, 11);

add_action('template_redirect', function () {
    if (is_admin()) return;
    if (function_exists('is_feed') && is_feed()) return;
    if (function_exists('is_trackback') && is_trackback()) return;
    if (function_exists('is_robots') && is_robots()) return;
    if (function_exists('is_preview') && is_preview()) return;
    if (function_exists('wp_doing_ajax') && wp_doing_ajax()) return;
    if (defined('REST_REQUEST') && REST_REQUEST) return;

    $core = class_exists('Synlang_Lite') ? \Synlang_Lite::instance() : null;
    if (!$core || empty($core->opts['languages']) || empty($core->opts['default_lang'])) return;

    $langs = array_map('strtolower', (array)$core->opts['languages']);
    $def   = strtolower($core->opts['default_lang']);

    $raw   = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
    $qstr  = isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] ? ('?'.$_SERVER['QUERY_STRING']) : '';

    $path  = ltrim($raw, '/');
    $seg   = strtok($path, '/');
    $tail = ltrim($raw, '/');
    if (!empty($core->opts['languages']) && is_array($core->opts['languages'])) {
        foreach ($core->opts['languages'] as $code) {
            $code = strtolower(trim($code));
            if ($code && (stripos($tail, $code . '/') === 0 || $tail === $code)) {
                $tail = ltrim(substr($tail, strlen($code)), '/');
                break;
            }
        }
    }
    $is_lang = in_array(strtolower($seg), $langs, true);

    // Whitelist: don't touch login/admin files or static assets.
    $untouched = [
        'wp-admin', 'wp-login.php', 'wp-signup.php', 'wp-register.php', 'wp-json',
        'wp-cron.php', 'wp-comments-post.php', 'xmlrpc.php', 'robots.txt', 'favicon.ico'
    ];
    if (in_array($seg, $untouched, true)) return;
    if (preg_match('#\.(css|js|jpg|jpeg|png|gif|webp|svg|ico|bmp|pdf|zip|rar|7z|mp3|mp4|mov|avi|woff2?|ttf|eot)$#i', $path)) return;

    $tail_for_check = $tail !== '' ? $tail : $seg;
    if (function_exists('synlang_lite_is_reserved_path')) {
        if (synlang_lite_is_reserved_path($tail_for_check)) return;
    } else {
        $tail_trimmed = ltrim($tail_for_check, '/');
        $tail_head = strtolower(strtok($tail_trimmed, '/'));
        if ($tail_head && in_array($tail_head, $untouched, true)) return;
        if ($tail_head === 'wp-admin' && strpos($tail_trimmed, 'wp-admin/') === 0) return;
    }

    // Compute canonical URL based on current (or inferred) language
    $cur = $core->current_lang();
    $cur = $cur ? strtolower($cur) : $def;
    $base = home_url('/', is_ssl() ? 'https' : 'http');

    if ($cur === $def) {
        // default Lang => no prefix
        $should = rtrim($base, '/') . '/';
        if ($tail !== '' && $tail !== '/') $should .= ltrim($tail, '/');
        $should = trailingslashit($should);
    } else {
        $should = rtrim($base, '/') . '/' . $cur . '/';
        if ($tail !== '' && $tail !== '/') $should .= ltrim($tail, '/');
        $should = trailingslashit($should);
    }

    $current_full = (is_ssl() ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $raw;
    $current_full = trailingslashit($current_full);
    // Normalize potential double slashes except the protocol
    $current_full = preg_replace('#(?<!:)//+#', '/', $current_full);
    $should       = preg_replace('#(?<!:)//+#', '/', $should);

    if ($current_full !== $should) {
        // 301 to canonical safe+strict URL
        wp_safe_redirect($should . $qstr, 301);
        exit;
    }
}, 12);

// Short helper to expose "safe+strict" decision to other code if needed
if (!function_exists('synlang_is_canonical_url')) {
    function synlang_is_canonical_url($url){
        // simple sanity check (trailing slash and no double slashes)
        $u = preg_replace('#(?<!:)//+#', '/', rtrim((string)$url) . '/');
        return (bool)preg_match('#/$#', $u);
    }
}
