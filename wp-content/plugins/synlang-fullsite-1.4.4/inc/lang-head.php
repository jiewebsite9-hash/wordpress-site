<?php
if (!defined('ABSPATH')) exit;

/**
 * Synlang Fullsite: Head & SEO integration
 * - <html lang/dir>
 * - og:locale (Yoast/Rank Math)
 * - Translate title/description/keywords/OG
 * - hreflang alternates
 */

if (!function_exists('synlang_lite_current_lang_key')) {
    function synlang_lite_current_lang_key() {
        if (class_exists('Synlang_Lite')) {
            try {
                $core = \Synlang_Lite::instance();
                if (method_exists($core, 'current_lang')) {
                    $k = strtolower((string)$core->current_lang());
                    if ($k) return $k;
                }
                // fallback to opts default
                if (!empty($core->opts['default_lang'])) {
                    return strtolower((string)$core->opts['default_lang']);
                }
            } catch (\Throwable $e) {}
        }
        // URL prefix fallback
        $uri = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
        if ($uri) {
            $first = strtolower(explode('/', $uri)[0] ?? '');
            if ($first) return $first;
        }
        // query var
        if (!empty($_GET['lang'])) return strtolower(sanitize_text_field($_GET['lang']));
        // cookie
        if (!empty($_COOKIE['synlang_lang'])) return strtolower(sanitize_text_field($_COOKIE['synlang_lang']));
        return 'en';
    }
}

if (!function_exists('synlang_lite_supported_langs')) {
    function synlang_lite_supported_langs() {
        $list = [
            'en'    => ['bcp47'=>'en-US','og'=>'en_US','dir'=>'ltr','prefix'=>'/en/'],
            'fr'    => ['bcp47'=>'fr-FR','og'=>'fr_FR','dir'=>'ltr','prefix'=>'/fr/'],
            'ja'    => ['bcp47'=>'ja-JP','og'=>'ja_JP','dir'=>'ltr','prefix'=>'/ja/'],
            'zh-cn' => ['bcp47'=>'zh-CN','og'=>'zh_CN','dir'=>'ltr','prefix'=>'/zh-cn/'],
            'zh-tw' => ['bcp47'=>'zh-TW','og'=>'zh_TW','dir'=>'ltr','prefix'=>'/zh-tw/'],
            'de'    => ['bcp47'=>'de-DE','og'=>'de_DE','dir'=>'ltr','prefix'=>'/de/'],
            'es'    => ['bcp47'=>'es-ES','og'=>'es_ES','dir'=>'ltr','prefix'=>'/es/'],
            'sl'    => ['bcp47'=>'sl-SI','og'=>'sl_SI','dir'=>'ltr','prefix'=>'/sl/','name'=>'Slovenian','native'=>'Slovenščina'],
            'ar'    => ['bcp47'=>'ar','og'=>'ar_AR','dir'=>'rtl','prefix'=>'/ar/'],
        ];
        // Try to augment from plugin options if present
        if (class_exists('Synlang_Lite')) {
            try {
                $core = \Synlang_Lite::instance();
                if (!empty($core->opts['languages'])) {
                    $raw_opt = $core->opts['languages'];
                    if (is_string($raw_opt)) { $raw = array_map('trim', explode(',', $raw_opt)); }
                    elseif (is_array($raw_opt)) { $raw = array_map('trim', $raw_opt); }
                    else { $raw = []; }
                    foreach ($raw as $code) {
                        $code = strtolower($code);
                        if (!$code) continue;
                        if (!isset($list[$code])) {
                            // heuristic mapping
                            $bcp = (strpos($code,'-')!==false) ? implode('-', array_map(function($p){ return strlen($p)==2? strtolower($p): strtoupper($p);}, explode('-', $code))) : ($code=='en'?'en-US':$code);
                            $og  = str_replace('-', '_', $bcp);
                            if (strlen($og)==2) $og = $og.'_'.strtoupper($og);
                            $list[$code] = ['bcp47'=>$bcp,'og'=>$og,'dir'=>'ltr','prefix'=>"/$code/"];
                        }
                    }
                }
            } catch (\Throwable $e) {}
        }
        return $list;
    }
}

if (!function_exists('synlang_lite_lang_meta')) {
    function synlang_lite_lang_meta() {
        $langs = synlang_lite_enabled_langs();
        $key   = synlang_lite_current_lang_key();
        if (isset($langs[$key])) return $langs[$key];
        $base = strtok($key, '-');
        if ($base && isset($langs[$base])) return $langs[$base];
        return $langs['en'];
    }
}

// Provide a global translate helper using plugin's translator
if (!function_exists('synlang_translate_text')) {
    function synlang_translate_text($text, $targetLang) {
        $text = (string)$text;
        if ($text === '') return $text;
        $proxy = '';
        $source = 'auto';
        try {
            if (class_exists('Synlang_Lite')) {
                $core = \Synlang_Lite::instance();
                $opts = is_array($core->opts) ? $core->opts : [];
                if (!empty($opts['proxy'])) $proxy = $opts['proxy'];
                if (!empty($opts['source_lang'])) $source = $opts['source_lang'];
            }
            if (class_exists('Synlang_Lite_Translator')) {
                $translator = new \Synlang_Lite_Translator($proxy);
                $res = $translator->translate_chunks([$text], $source ?: 'auto', $targetLang);
                return $res[0] ?? $text;
            }
        } catch (\Throwable $e) {}
        return $text;
    }
}

// 1) html lang & dir
add_filter('language_attributes', function($output, $doctype){
    $meta = synlang_lite_lang_meta();
    if ($doctype === 'html') {
        return sprintf('lang="%s" dir="%s"', esc_attr($meta['bcp47']), esc_attr($meta['dir']));
    }
    return $output;
}, 10, 2);

// 2) og:locale
add_filter('wpseo_locale', function($locale){ return synlang_lite_lang_meta()['og']; }, 1);
add_filter('rank_math/opengraph/facebook/locale', function($locale){ return synlang_lite_lang_meta()['og']; }, 1);
// 3) document title parts
add_filter('document_title_parts', function($parts){
    $lang = synlang_lite_current_lang_key();
    foreach ($parts as $k => $v) { $parts[$k] = synlang_translate_text($v, $lang); }
    return $parts;
});

// 4) Yoast & Rank Math SEO title/desc
add_filter('wpseo_title', function($title){ return synlang_translate_text($title, synlang_lite_current_lang_key()); });
add_filter('wpseo_metadesc', function($desc){ return synlang_translate_text($desc, synlang_lite_current_lang_key()); });
add_filter('rank_math/frontend/title', function($title){ return synlang_translate_text($title, synlang_lite_current_lang_key()); });
add_filter('rank_math/frontend/description', function($desc){ return synlang_translate_text($desc, synlang_lite_current_lang_key()); });


// Rank Math: ensure og:locale & og:url are corrected even if earlier filters missed
add_action('rank_math/head', function(){
    $meta = synlang_lite_lang_meta();
    $scheme_host = (is_ssl() ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '');
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $langs = synlang_lite_enabled_langs();
    $first = strtolower(explode('/', trim($path, '/'))[0] ?? '');
    if (isset($langs[$first])) {
        $path = preg_replace('~^/'.preg_quote($first, '~').'/~i', '/', $path);
    }
    $cur = apply_filters('synlang_lite/current_lang', synlang_lite_current_lang_key());
    $prefix = $langs[$cur]['prefix'] ?? '/';
    $og_url = rtrim($scheme_host, '/') . rtrim($prefix, '/') . $path;

    // Output after Rank Math to override values if needed
    echo "\n<meta property=\"og:locale\" content=\"".esc_attr($meta['og'])."\" />\n";
    echo "<meta property=\"og:url\" content=\"".esc_url($og_url)."\" />\n";
}, 999);

// 5) Fallback meta (keywords + OG)
add_action('wp_head', function(){
    if (is_admin()) return;
    $lang = synlang_lite_current_lang_key();

    $title = wp_get_document_title();
    $desc  = get_bloginfo('description') ?: '';
    $keys  = '';

    if (is_singular()) {
        $post_id = get_queried_object_id();
        $keys = get_post_meta($post_id, 'keywords', true) ?: '';
        if (!$desc) {
            $excerpt = get_post_field('post_excerpt', $post_id) ?: wp_strip_all_tags(get_post_field('post_content', $post_id));
            $desc = mb_substr(trim(preg_replace('/\s+/', ' ', $excerpt)), 0, 160);
        }
    }

    $t = synlang_translate_text($title, $lang);
    $d = synlang_translate_text($desc,  $lang);
    $k = $keys ? synlang_translate_text($keys,  $lang) : '';

    echo "\n<!-- synlang seo begin -->\n";
    printf("<meta name=\"title\" content=\"%s\" />\n", esc_attr($t));
    printf("<meta name=\"description\" content=\"%s\" />\n", esc_attr($d));
    if ($k) printf("<meta name=\"keywords\" content=\"%s\" />\n", esc_attr($k));
    printf("<meta property=\"og:title\" content=\"%s\" />\n", esc_attr($t));
    printf("<meta property=\"og:description\" content=\"%s\" />\n", esc_attr($d));
    echo "<!-- synlang seo end -->\n";
}, 99);

// 6) hreflang alternates (optional)
add_action('wp_head', function () {
    if (is_admin() || is_404()) return;
    $langs = synlang_lite_enabled_langs();
    $scheme_host = (is_ssl() ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '');
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);

    $first = strtolower(explode('/', trim($path, '/'))[0] ?? '');
    if (isset($langs[$first])) {
        $path = preg_replace('~^/'.preg_quote($first, '~').'/~i', '/', $path);
    }
    foreach ($langs as $key => $meta) {
        $href = rtrim($scheme_host, '/') . rtrim($meta['prefix'], '/') . $path;
        printf('<link rel="alternate" hreflang="%s" href="%s" />' . "\n", esc_attr($meta['bcp47']), esc_url($href));
    }
    $def = 'en';
    if (class_exists('Synlang_Lite')) {
        try { $def = strtolower(\Synlang_Lite::instance()->opts['default_lang'] ?? 'en'); } catch (\Throwable $e) {}
    }
    $href = rtrim($scheme_host, '/') . rtrim(($langs[$def]['prefix'] ?? '/'), '/') . $path;
    printf('<link rel="alternate" hreflang="x-default" href="%s" />' . "\n", esc_url($href));
}, 100);

// Rank Math: canonical should follow current language prefix
add_filter('rank_math/frontend/canonical', function($url){
    $scheme_host = (is_ssl() ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '');
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $langs = synlang_lite_enabled_langs();
    $first = strtolower(explode('/', trim($path, '/'))[0] ?? '');
    if (isset($langs[$first])) {
        $path = preg_replace('~^/'.preg_quote($first, '~').'/~i', '/', $path);
    }
    $cur = apply_filters('synlang_lite/current_lang', synlang_lite_current_lang_key());
    $prefix = $langs[$cur]['prefix'] ?? '/';
    $new = rtrim($scheme_host, '/') . rtrim($prefix, '/') . $path;
    return $new;
}, 1);


if (!function_exists('synlang_lite_is_reserved_path')) {
    function synlang_lite_is_reserved_path($path) {
        $trimmed = ltrim((string) $path, '/');
        if ($trimmed === '') return false;
        $first_segment = strtolower(strtok($trimmed, '/?#'));
        if (!$first_segment) return false;
        $reserved = [
            'wp-admin',
            'wp-login.php',
            'wp-signup.php',
            'wp-register.php',
            'wp-json',
            'wp-cron.php',
            'wp-comments-post.php',
            'xmlrpc.php',
            'robots.txt',
            'favicon.ico',
        ];
        if (in_array($first_segment, $reserved, true)) return true;
        return strpos($trimmed, 'wp-admin/') === 0;
    }
}

// === 7) Internal link prefixing to current language ===
if (!function_exists('synlang_lite_prefix_url_for_lang')) {
    function synlang_lite_prefix_url_for_lang($url, $target, $default) {
        if (!$url) return $url;
        // Ignore mailto:, tel:, javascript:, hashes
        $u = ltrim($url);
        $lh = strtolower($u);
        if (strpos($lh, 'mailto:') === 0 || strpos($lh, 'tel:') === 0 || strpos($lh, 'javascript:') === 0 || (isset($u[0]) && $u[0] === '#')) return $url;

        $host = $_SERVER['HTTP_HOST'] ?? '';
        $scheme = is_ssl() ? 'https' : 'http';

        // absolute to relative for same-host
        $parsed = wp_parse_url($url);
        if (!empty($parsed['host']) && strtolower($parsed['host']) !== strtolower($host)) {
            // external link
            return $url;
        }

        // Reconstruct path+query+fragment
        $path = $parsed['path'] ?? '';
        $query = isset($parsed['query']) ? '?'.$parsed['query'] : '';
        $frag  = isset($parsed['fragment']) ? '#'.$parsed['fragment'] : '';

        // Normalize leading slash
        if ($path === '') $path = '/';

        // Remove existing language prefix if有
        $langs = synlang_lite_enabled_langs();
        $first = strtolower(explode('/', trim($path,'/'))[0] ?? '');
        if (isset($langs[$first])) {
            $path = preg_replace('~^/'.preg_quote($first,'~').'/~i', '/', $path);
        }

        $is_relative = empty($parsed['scheme']) && empty($parsed['host']);

        // Skip reserved WordPress endpoints (admin, login, APIs)
        if (synlang_lite_is_reserved_path($path)) {
            // Restore original style (relative vs absolute)
            $prefixed = ($path === '') ? '/' : $path;
            $result = $prefixed . $query . $frag;
            return $is_relative ? $result : ($scheme.'://'.$host.$result);
        }

        // If target is default language -> no prefix
        if ($target && strtolower($target) !== strtolower($default)) {
            $prefix = $langs[$target]['prefix'] ?? ('/'.$target.'/');
            $path = rtrim($prefix, '/') . $path;
            if ($path[-1] != '/' and substr($path, -1) != '/') {
                // keep as is; WordPress will handle trailingslash
            }
        }

        $new = $scheme.'://'.$host.$path.$query.$frag;
        return $new;
    }
}

add_action('wp', function(){
    if (is_admin()) return;
    if (!class_exists('Synlang_Lite')) return;

    $core = \Synlang_Lite::instance();
    $target  = apply_filters('synlang_lite/current_lang', $core->current_lang());
    $default = $core->opts['default_lang'] ?? 'en';

    // 7.1 transform links in post content
    
    add_filter('the_content', function($content) use ($target, $default){
        if (!$content) return $content;
        // Protect blocks with .synlang-no-translate
        $parts = preg_split('~(<[^>]*class=[\'"][^\'"]*synlang-no-translate[^\'"]*[\'"][^>]*>.*?</[^>]+>)~is', $content, -1, PREG_SPLIT_DELIM_CAPTURE);
        foreach ($parts as $i => $chunk) {
            if ($i % 2 == 1) continue; // skip protected
            $parts[$i] = preg_replace_callback('#(<a\b[^>]*\bhref\s*=\s*[\'"])([^\'"]+)([\'"])#i', function($m) use ($target, $default){
                $new = synlang_lite_prefix_url_for_lang($m[2], $target, $default);
                return $m[1] . esc_url($new) . $m[3];
            }, $chunk);
        }
        return implode('', $parts);
    }, 999);

    // 7.2 nav menu items
    add_filter('nav_menu_link_attributes', function($atts) use ($target, $default){
        if (!empty($atts['href'])) {
            $atts['href'] = esc_url(synlang_lite_prefix_url_for_lang($atts['href'], $target, $default));
        }
        return $atts;
    }, 999);

    // 7.3 text widgets / custom html widgets
    add_filter('widget_text', function($content) use ($target,$default){
        if (!$content) return $content;
        $content = preg_replace_callback('#(<a\b[^>]*\bhref\s*=\s*[\'"])([^\'"]+)([\'"])#i', function($m) use ($target, $default){
            $new = synlang_lite_prefix_url_for_lang($m[2], $target, $default);
            return $m[1] . esc_url($new) . $m[3];
        }, $content);
        return $content;
    }, 999);
});


// === 8) Full-name language switcher & helpers ===
if (!function_exists('synlang_lite_language_labels')) {
    function synlang_lite_language_labels(){
        return [
            'en'    => 'English',
            'fr'    => 'Français',
            'de'    => 'Deutsch',
            'es'    => 'Español',
            'ru'    => 'Русский',
            'ar'    => 'العربية',
            'ja'    => '日本語',
            'ko'    => '한국어',
            'zh-cn' => '简体中文',
            'zh-tw' => '繁體中文',
        ];
    }
}

if (!function_exists('synlang_lite_lang_url')) {
    function synlang_lite_lang_url($lang_key){
    $langs = synlang_lite_enabled_langs();
    $default = 'en';
    if (class_exists('Synlang_Lite')) {
        try { $default = strtolower(\Synlang_Lite::instance()->opts['default_lang'] ?? 'en'); } catch (\Throwable $e) {}
    }
    $base = home_url('/');
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $first = strtolower(explode('/', trim($path,'/'))[0] ?? '');
    if (isset($langs[$first])) {
        $path = preg_replace('~^/'.preg_quote($first,'~').'/~i', '/', $path);
    }
    if ($path === '' || $path === false) {
        $path = '/';
    } elseif ($path[0] !== '/') {
        $path = '/' . $path;
    }

    if (synlang_lite_is_reserved_path($path)) {
        $url = rtrim($base, '/') . $path;
    } elseif (strtolower($lang_key) === strtolower($default)) {
        $url = rtrim($base, '/') . $path;
    } else {
        $prefix = $langs[strtolower($lang_key)]['prefix'] ?? ('/'.strtolower($lang_key).'/');
        $url = rtrim($base, '/') . rtrim($prefix,'/') . $path;
    }
    // normalize slashes
    $url = preg_replace('~(?<!:)//+~', '/', $url);
    // ensure scheme//host
    $scheme_host = (is_ssl() ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '');
    $url = preg_replace('~^https?://[^/]+~', $scheme_host, $url);
    return $url;
}

add_shortcode('synlang_switcher_full', function($atts){
    $langs = synlang_lite_enabled_langs();
    $labels = function_exists('synlang_lite_language_labels') ? (array)synlang_lite_language_labels() : [];
    $cur = apply_filters('synlang_lite/current_lang', synlang_lite_current_lang_key());
    $html = '<ul class="synlang-switcher synlang-no-translate">';
    foreach ($langs as $key => $meta) {
        $label = $labels[$key] ?? ($meta['native'] ?? ($meta['name'] ?? strtoupper($key)));
        $url = esc_url(synlang_lite_lang_url($key));
        $active = (strtolower($key)===strtolower($cur)) ? ' aria-current="true"' : '';
        $html .= '<li><a'.$active.' href="'.$url.'" data-synurl="'.$url.'">'.$label.'</a></li>';
    }
    $html .= '</ul>';
    return $html;
});

// Enabled languages based on admin option 'languages'
if (!function_exists('synlang_lite_enabled_langs')) {
    function synlang_lite_enabled_langs(){
        $supported = synlang_lite_supported_langs();
        $enabled = [];
        $raw = [];
        if (class_exists('Synlang_Lite')) {
            try {
                $core = \Synlang_Lite::instance();
                $opt = $core->opts['languages'] ?? [];
                if (is_string($opt)) { $raw = array_map('trim', explode(',', $opt)); }
                elseif (is_array($opt)) { $raw = array_map('trim', $opt); }
            } catch (\Throwable $e) {}
        }
        foreach ($raw as $code) {
            $k = strtolower($code);
            if (isset($supported[$k])) $enabled[$k] = $supported[$k];
        }
        // fallback: if empty, use default only
        if (empty($enabled)) {
            $def = 'en';
            if (class_exists('Synlang_Lite')) {
                try { $def = strtolower(\Synlang_Lite::instance()->opts['default_lang'] ?? 'en'); } catch (\Throwable $e) {}
            }
            if (isset($supported[$def])) $enabled[$def] = $supported[$def];
        }
        return $enabled;
    }
}

// Ensure current lang is an enabled language
add_filter('synlang_lite/current_lang', function($lang){
    $enabled = synlang_lite_enabled_langs();
    if (!isset($enabled[strtolower($lang)])) {
        // fallback to default
        $def = 'en';
        if (class_exists('Synlang_Lite')) {
            try { $def = strtolower(\Synlang_Lite::instance()->opts['default_lang'] ?? 'en'); } catch (\Throwable $e) {}
        }
        return $def;
    }
    return $lang;
});

// auto-balance
}

// Alias: make [synlang_switcher] behave exactly like [synlang_switcher_full]
add_action('init', function () {
    remove_shortcode('synlang_switcher');
    add_shortcode('synlang_switcher', function($atts){
        return do_shortcode('[synlang_switcher_full]');
    });
}, 1);

// DOM guard: ensure .synlang-switcher links keep their computed URLs (avoid builder/cache rewrites)
add_action('wp_footer', function () {
    ?>
    <script>
    (function(){
      try{
        var list = document.querySelectorAll('.synlang-switcher a[data-synurl]');
        for (var i=0;i<list.length;i++){
          var a = list[i];
          var want = a.getAttribute('data-synurl');
          if (want && a.getAttribute('href') !== want) {
            a.setAttribute('href', want);
          }
        }
      }catch(e){}
    })();
    </script>
    <?php
}, 100);

require_once SYNLANG_LITE_DIR . 'inc/memory-api.php';
