<?php
if (!defined('ABSPATH')) exit;

class Synlang_Lite {
    private static $inst;
    private $opt_key = 'synlang_lite_options';
    public  $opts = [];

    public static function instance(){
        if (!self::$inst) self::$inst = new self();
        return self::$inst;
    }

    private function __construct(){
        $defaults = [
            'enabled'        => 1,
            'auto_translate' => 1,
            'content_only'   => 0,
            'default_lang'   => 'en',
            'languages'      => ['en','fr','de','es','ar','ru','ja','ko','zh-CN','zh-TW'],
            'google_proxy'   => '',
            'exclude_paths'  => "/wp-admin\n/wp-login.php\n/wp-json",
            'word_corrections'=> [],
            'cache_ttl'      => 3600,
            'auto_detect'    => 0,
            'hreflang_enable'=> 1,
            'hreflang_xdefault'=> 1,
            'advanced_early_buffer' => 1,
        ];
        $this->opts = wp_parse_args(get_option($this->opt_key, []), $defaults);
        $this->opts['languages'] = $this->parse_langs($this->opts['languages']);

        add_action('init', [$this, 'register_query_var']);
        add_shortcode('synlang_switcher', [$this,'shortcode_switcher']);

        // Pretty /{lang}/ support
        add_action('init', [$this, 'register_rewrites']);
        add_filter('request', [$this, 'parse_lang_from_request']);

        if (!is_admin() && (int)$this->opts['enabled'] === 1) {
            add_action('template_redirect', [$this,'redirect_default_prefix'], 1);
            add_action('wp', [$this,'maybe_buffer_output'], 0);
            if ((int)$this->opts['advanced_early_buffer'] === 1){ add_action('init', [$this,'maybe_buffer_output'], 0); }
            add_action('wp_enqueue_scripts', [$this,'enqueue_fullsite_translator'], 20);
            add_action('wp_ajax_synlang_lite_translate', [$this,'ajax_translate']);
            add_action('wp_ajax_nopriv_synlang_lite_translate', [$this,'ajax_translate']);
            add_action('wp_head', [$this,'output_hreflang'], 2);
            add_filter('wp_nav_menu_items', function($items){ return Synlang_Lite::instance()->translate_html_fragment($items); }, 999);
            // FSE block theme support
            if (file_exists(get_stylesheet_directory() . '/theme.json')){
                add_filter('render_block', [$this,'filter_render_block'], 999, 2);
            }
        }
    }

    private function parse_langs($val){
        if (is_string($val)) {
            $arr = array_filter(array_map('trim', explode(',', $val)));
        } elseif (is_array($val)) {
            if (count($val)===1 && strpos(reset($val), ',')!==false){
                $arr = array_filter(array_map('trim', explode(',', reset($val))));
            } else {
                $arr = array_values(array_filter(array_map('trim',$val)));
            }
        } else { $arr = []; }
        return array_values(array_unique($arr));
    }
    private function starts_with($haystack,$needle){
        if ($needle==='') return false;
        return strpos($haystack, $needle)===0;
    }

    public function register_query_var(){
        add_filter('query_vars', function($vars){ $vars[] = 'lang'; return $vars; });
    }

    public function register_rewrites(){
        $langs = $this->opts['languages'];
        foreach ($langs as $code) {
            if (!$code) continue;
            add_rewrite_rule("^{$code}/?$", 'index.php?lang=' . $code, 'top');
            add_rewrite_rule("^{$code}/feed/?$", 'index.php?lang=' . $code . '&feed=feed', 'top');
            add_rewrite_rule("^{$code}/(.*)$", 'index.php?lang=' . $code . '&pagename=$matches[1]', 'top');
        }
    }

    public function parse_lang_from_request($query_vars){
        if (isset($query_vars['pagename'])){
            $p = $query_vars['pagename'];
            $langs = $this->opts['languages'];
            $segments = explode('/', $p);
            $prefix = isset($segments[0]) ? $segments[0] : '';
            if ($prefix && in_array($prefix, $langs, true)){
                $query_vars['lang'] = $prefix;
                $query_vars['pagename'] = ltrim(substr($p, strlen($prefix)), '/');
            }
        }
        return $query_vars;
    }

    // Force default language on URLs without a /{lang}/ prefix
    public function current_lang(){
        $langs = $this->opts['languages'];
        $def   = isset($this->opts['default_lang']) ? $this->opts['default_lang'] : 'en';

        // ?lang=xx wins
        if (isset($_GET['lang'])){
            $g = sanitize_text_field($_GET['lang']);
            if (in_array($g, $langs, true)) return $g;
        }

        // If path has no valid language prefix -> force default
        $raw  = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
        $path = strtok($raw, '?');
        $seg  = ltrim($path, '/');
        $first = ($seg === '') ? '' : strtok($seg, '/');
        if ($first === '' || !in_array($first, $langs, true)){
            return $def;
        }

        // Under a language prefix: use query var/cookie/autodetect
        $lang = get_query_var('lang');
        if ($lang && !in_array($lang, $langs, true)) $lang = '';

        if (!$lang && isset($_COOKIE['synlang_lang'])){
            $cookie = sanitize_text_field($_COOKIE['synlang_lang']);
            if (in_array($cookie, $langs, true)) $lang = $cookie;
        }

        if (!$lang && !empty($this->opts['auto_detect'])){
            $accept = isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) ? strtolower($_SERVER['HTTP_ACCEPT_LANGUAGE']) : '';
            if ($accept){
                foreach ($langs as $code){
                    if ($code && strpos($accept, strtolower(substr($code,0,2)))!==false){ $lang = $code; break; }
                }
            }
        }

        if (!$lang) $lang = $def;
        if (!in_array($lang, $langs, true)) $lang = $def;
        return $lang;
    }

    private function strip_lang_from_path($path){
        $path = ltrim($path, '/');
        foreach ($this->opts['languages'] as $code){
            if ($this->starts_with($path, $code.'/') || $path===$code){
                return ltrim(substr($path, strlen($code)), '/');
            }
        }
        return $path;
    }

    public function build_lang_url($code){
        $raw = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
        $tail = $this->strip_lang_from_path($raw);
        $base = home_url('/', is_ssl() ? 'https' : 'http');
        $url  = rtrim($base, '/') . '/' . $code . '/';
        if ($tail !== '') $url .= ltrim($tail, '/');
        $url = trailingslashit($url);
        return $url;
    }

    // hreflang helper: default has no prefix
    private function build_url_for_lang($code){
        $raw  = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
        $tail = $this->strip_lang_from_path($raw);
        $base = home_url('/', is_ssl() ? 'https' : 'http');
        $is_default = ($code === $this->opts['default_lang']);
        if ($is_default){
            $url = rtrim($base, '/') . '/';
            if ($tail !== '') $url .= ltrim($tail, '/');
            return trailingslashit($url);
        } else {
            $url  = rtrim($base, '/') . '/' . $code . '/';
            if ($tail !== '') $url .= ltrim($tail, '/');
            return trailingslashit($url);
        }
    }

    public function output_hreflang(){
        if (empty($this->opts['hreflang_enable'])) return;
        if (is_feed() || is_robots() || is_trackback()) return;
        if (function_exists('is_rest') && is_rest()) return;

        $langs = $this->opts['languages'];
        if (!is_array($langs) || count($langs)<1) return;

        foreach ($langs as $code){
            $href = esc_url($this->build_url_for_lang($code));
            $code_attr = esc_attr(strtolower($code));
            echo '<link rel="alternate" hreflang="'.$code_attr.'" href="'.$href.'" />'."\n";
        }
        if (!empty($this->opts['hreflang_xdefault'])){
            $href = esc_url($this->build_url_for_lang($this->opts['default_lang']));
            echo '<link rel="alternate" hreflang="x-default" href="'.$href.'" />'."\n";
        }
    }

    // Default-lang prefix redirect (/en/ -> /)
    public function redirect_default_prefix(){
        if (is_admin()) return;
        if (defined('DOING_AJAX') && DOING_AJAX) return;
        if (defined('REST_REQUEST') && REST_REQUEST) return;

        $default = isset($this->opts['default_lang']) ? trim($this->opts['default_lang']) : 'en';
        if ($default === '') return;

        $req_uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
        $path = strtok($req_uri, '?');
        $qs   = strstr($req_uri, '?'); // includes leading '?' or false
        if ($path === '') $path = '/';
        if ($path[0] !== '/') $path = '/'.$path;

        $pattern = '#^/'.preg_quote($default, '#').'(?:/|$)#i';
        if (preg_match($pattern, $path)) {
            $new = preg_replace($pattern, '/', $path, 1);
            $new = preg_replace('#/+#', '/', $new);
            if ($new == '') $new = '/';

            $scheme = is_ssl() ? 'https://' : 'http://';
            $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : (isset($_SERVER['SERVER_NAME']) ? $_SERVER['SERVER_NAME'] : 'localhost');
            $redir = $scheme . $host . $new . ($qs ? $qs : '');
            wp_redirect($redir, 301);
            exit;
        }
    }

    public function maybe_buffer_output(){
        if (is_admin() || (defined('DOING_AJAX') && DOING_AJAX) || (defined('REST_REQUEST') && REST_REQUEST)) return;
        if (is_feed() || is_robots() || is_trackback()) return;

                if (headers_sent()) return;
if (!(int)$this->opts['auto_translate']) return;

        $target = $this->current_lang();
        $source = 'auto';
        if ($target === $this->opts['default_lang']) return;

        if ((int)$this->opts['content_only'] === 1){
            add_filter('the_content', function($content) use ($source,$target){
                $key = 'synlang_cache_c_' . md5(get_permalink() . '|' . $target . '|' . substr(md5($content),0,12));
                $cached = get_transient($key); if ($cached) return $cached;

                $htmlTool = new Synlang_Lite_Html($this->opts['word_corrections']);
                list($chunks, $phHtml) = $htmlTool->extract_text($content);
                $translator = new Synlang_Lite_Translator($this->opts['google_proxy']);
                $translated = method_exists($translator,'translate_chunks_with_memory') ? $translator->translate_chunks_with_memory($chunks, $source, $target) : $translator->translate_chunks($chunks, $source, $target);
                $final = $htmlTool->rebuild_html($translated, $phHtml);

                setcookie('synlang_lang', $target, time()+30*DAY_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN ?: '', is_ssl(), false);
                set_transient($key, $final, (int)$this->opts['cache_ttl']);
                return $final;
            }, 999);
            return;
        }

        // Whole-page mode (kept for compatibility)
        $path = $_SERVER['REQUEST_URI'] ?? '';
        foreach (preg_split('/\r?\n/', trim((string)$this->opts['exclude_paths'])) as $ex){
            $ex = trim($ex);
            if ($ex !== '' && $this->starts_with($path, $ex)) return;
        }

        ob_start(function($html) use ($source,$target){
            $key = 'synlang_cache_' . md5(home_url(add_query_arg([], null)) . '|' . $target . '|' . substr(md5($html),0,12));
            $cached = get_transient($key);
            if ($cached) return $cached;

            $htmlTool = new Synlang_Lite_Html($this->opts['word_corrections']);
            list($chunks, $phHtml) = $htmlTool->extract_text($html);
            $translator = new Synlang_Lite_Translator($this->opts['google_proxy']);
            $translated = method_exists($translator,'translate_chunks_with_memory') ? $translator->translate_chunks_with_memory($chunks, $source, $target) : $translator->translate_chunks($chunks, $source, $target);
            $final = $htmlTool->rebuild_html($translated, $phHtml);

            setcookie('synlang_lang', $target, time()+30*DAY_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN ?: '', is_ssl(), false);
            set_transient($key, $final, (int)$this->opts['cache_ttl']);
            return $final;
        });
    }

    // Enqueue full-site front-end translator (TDK + header/footer/menu)
    public function enqueue_fullsite_translator(){
        $target = $this->current_lang();
        if ($target === $this->opts['default_lang']) return;

        wp_enqueue_script('synlang-lite', SYNLANG_LITE_URL.'assets/synlang-lite.js', [], '1.3.9', true);
        wp_add_inline_script('synlang-lite', 'window.SynlangLite=' . wp_json_encode([
            'enabled'   => !!$this->opts['auto_translate'],
            'lang'      => $target,
            'default_lang' => $this->opts['default_lang'],
            'source'    => 'auto',
            'ajax_url'  => admin_url('admin-ajax.php'),
            'nonce'     => wp_create_nonce('synlang_lite_translate'),
        ]) . ';', 'before');
    }

    

public function filter_render_block($block_content, $block){
    // Only on frontend and when auto translate is enabled and language != default
    if (is_admin()) return $block_content;
    if (!(int)$this->opts['auto_translate']) return $block_content;
    $target = $this->current_lang();
    if ($target === $this->opts['default_lang']) return $block_content;

    // Skip empty/whitespace
    if (!is_string($block_content) || trim($block_content) === '') return $block_content;

    // Skip known non-text blocks early
    $name = isset($block['blockName']) ? (string)$block['blockName'] : '';
    $skip = ['core/html','core/shortcode','core/embed','core/video','core/audio'];
    if (in_array($name, $skip, true)) return $block_content;

    // Translate HTML fragment
    return $this->translate_html_fragment($block_content, 'auto', $target);
}

public function translate_html_fragment($html, $source='auto', $target=null){
    if ($target===null) $target = $this->current_lang();
    if ($target === $this->opts['default_lang']) return $html;
    $htmlTool = new Synlang_Lite_Html($this->opts['word_corrections']);
    list($chunks, $phHtml) = $htmlTool->extract_text($html);
    $translator = new Synlang_Lite_Translator($this->opts['google_proxy']);
    $translated = method_exists($translator,'translate_chunks_with_memory') ? $translator->translate_chunks_with_memory($chunks, $source, $target) : $translator->translate_chunks($chunks, $source, $target);
    return $htmlTool->rebuild_html($translated, $phHtml);
}

public function ajax_translate(){
        check_ajax_referer('synlang_lite_translate');
        $tl = isset($_POST['tl']) ? sanitize_text_field($_POST['tl']) : 'en';
        $sl = isset($_POST['sl']) ? sanitize_text_field($_POST['sl']) : 'auto';
        $q  = isset($_POST['q'])  ? json_decode(stripslashes((string)$_POST['q']), true) : [];
        if (!is_array($q)) $q = [];

        $translator = new Synlang_Lite_Translator($this->opts['google_proxy']);
        $out = [];
        foreach ($q as $text){
            $out[] = $translator->translate_chunks([$text], $sl, $tl)[0];
        }
        wp_send_json(['data'=>$out]);
    }

    public function shortcode_switcher(){
        $langs = $this->parse_langs($this->opts['languages']);
        $cur   = $this->current_lang();
        ob_start();
        include SYNLANG_LITE_DIR . 'templates/switcher.php';
        return ob_get_clean();
    }
}
