<?php
if (!defined('ABSPATH')) exit;

class Synlang_Lite_Admin {
    private static $inst;
    private $opt_key = 'synlang_lite_options';

    public static function instance(){ if (!self::$inst) self::$inst = new self(); return self::$inst; }

    private function __construct(){
        add_action('admin_menu', [$this,'menu']);
        add_action('admin_init', [$this,'settings']);
        add_action('admin_enqueue_scripts', function($hook){ if ($hook==='settings_page_synlang-lite'){ wp_enqueue_style('synlang-switcher', SYNLANG_LITE_URL.'assets/switcher.css'); }});
    }

    public function menu(){ add_options_page('Synlang Lite','Synlang Lite','manage_options','synlang-lite',[$this,'page']); }
    public function settings(){ register_setting('synlang-lite', $this->opt_key); }

    private function all_langs(){
        return [
            'en'=>'English','fr'=>'Français','de'=>'Deutsch','es'=>'Español','pt'=>'Português','it'=>'Italiano','nl'=>'Nederlands','pl'=>'Polski','cs'=>'Čeština','sk'=>'Slovenčina','sl'=>'Slovenščina','hu'=>'Magyar','ro'=>'Română','bg'=>'Български','el'=>'Ελληνικά','tr'=>'Türkçe','uk'=>'Українська','ru'=>'Русский',
            'ar'=>'العربية','fa'=>'فارسی','ur'=>'اردو','he'=>'עברית','ku'=>'Kurdî','ps'=>'پښتو',
            'hi'=>'हिन्दी','bn'=>'বাংলা','ta'=>'தமிழ்','te'=>'తెలుగు','ml'=>'മലയാളം','mr'=>'मराठी','pa'=>'ਪੰਜਾਬੀ','gu'=>'ગુજરાતી','kn'=>'ಕನ್ನಡ','si'=>'සිංහල','ne'=>'नेपाली',
            'id'=>'Indonesia','ms'=>'Melayu','vi'=>'Tiếng Việt','th'=>'ไทย','km'=>'ភាសាខ្មែរ','lo'=>'ລາວ','my'=>'မြန်မာ',
            'ja'=>'日本語','ko'=>'한국어','zh-CN'=>'简体中文','zh-TW'=>'繁體中文',
            'sw'=>'Kiswahili','am'=>'አማርኛ','af'=>'Afrikaans','az'=>'Azərbaycan','hy'=>'Հայերեն','ka'=>'ქართული','kk'=>'Қазақ','uz'=>'Oʻzbek','mn'=>'Монгол',
        ];
    }

    private function parse_langs($val){
        if (is_array($val)){
            if (count($val)===1 && strpos(reset($val),',')!==false){ $val = explode(',', reset($val)); }
            $arr = array_values(array_filter(array_map('trim',$val)));
        } else {
            $arr = array_filter(array_map('trim', explode(',', (string)$val)));
        }
        return array_values(array_unique($arr));
    }

    public function page(){
        $opts = wp_parse_args(get_option($this->opt_key, []), [
            'enabled'=>1,'auto_translate'=>1,'content_only'=>1,'default_lang'=>'zh-CN','languages'=>['en','fr','de','es','ar','ru','ja','ko'],
            'google_proxy'=>'','exclude_paths'=>"/wp-admin\n/wp-login.php\n/wp-json",'word_corrections'=>[], 'cache_ttl'=>3600,'auto_detect'=>0,
            'hreflang_enable'=>1,'hreflang_xdefault'=>1,
        ]);
        $selected = $this->parse_langs($opts['languages']);
        $all = $this->all_langs();
        ?>
        <div class="wrap">
            <h1>Synlang Lite 设置</h1>
            <form method="post" action="options.php">
                <?php settings_fields('synlang-lite'); ?>
                <table class="form-table" role="presentation">
                    <tr><th>启用</th>
                        <td><label><input type="checkbox" name="<?php echo $this->opt_key; ?>[enabled]" value="1" <?php checked($opts['enabled'],1);?>> 启用插件</label></td>
                    </tr>
                    <tr><th>自动翻译</th>
                        <td><label><input type="checkbox" name="<?php echo $this->opt_key; ?>[auto_translate]" value="1" <?php checked($opts['auto_translate'],1);?>> 开启自动翻译</label></td>
                    </tr>
                    <tr><th>仅翻译主内容区</th>
                        <td><label><input type="checkbox" name="<?php echo $this->opt_key; ?>[content_only]" value="1" <?php checked($opts['content_only'],1);?>> 推荐（避免破坏脚本/内联配置）</label></td>
                    </tr>
                    <tr><th>默认语言</th>
                        <td><input type="text" name="<?php echo $this->opt_key; ?>[default_lang]" value="<?php echo esc_attr($opts['default_lang']);?>" class="regular-text"> <code>如 en / zh-CN</code></td>
                    </tr>
                    <tr><th>可选语言（复选）</th>
                        <td>
                            <fieldset style="max-height:220px;overflow:auto;border:1px solid #ddd;padding:10px;">
                                <?php foreach($all as $code=>$label): ?>
                                    <label style="display:inline-block;min-width:180px;margin:4px 8px 4px 0;">
                                        <input type="checkbox" name="<?php echo $this->opt_key; ?>[languages][]" value="<?php echo esc_attr($code); ?>" <?php checked(in_array($code,$selected)); ?>>
                                        <?php echo esc_html($label.' ('.$code.')'); ?>
                                    </label>
                                <?php endforeach; ?>
                            </fieldset>
                            <p><small>手动补充（用逗号分隔）：</small></p>
                            <?php $extra = implode(',', array_diff($selected, array_keys($all))); ?>
                            <input type="text" name="<?php echo $this->opt_key; ?>[languages][]" value="<?php echo esc_attr($extra); ?>" class="regular-text">
                        </td>
                    </tr>
                    <tr><th>Hreflang 链接</th>
                        <td>
                            <label><input type="checkbox" name="<?php echo $this->opt_key; ?>[hreflang_enable]" value="1" <?php checked(!empty($opts['hreflang_enable']),1);?>> 输出 <code>&lt;link rel="alternate" hreflang=...&gt;</code></label><br>
                            <label><input type="checkbox" name="<?php echo $this->opt_key; ?>[hreflang_xdefault]" value="1" <?php checked(!empty($opts['hreflang_xdefault']),1);?>> 包含 <code>x-default</code></label>
                        </td>
                    </tr>
                    <tr><th>自动探测浏览器语言</th>
                        <td><label><input type="checkbox" name="<?php echo $this->opt_key; ?>[auto_detect]" value="1" <?php checked($opts['auto_detect'],1);?>> 无 `lang` 参数时依据浏览器语言自动切换</label></td>
                    </tr>
                    <tr><th>Google 代理（可选）</th>
                        <td><input type="text" name="<?php echo $this->opt_key; ?>[google_proxy]" value="<?php echo esc_attr($opts['google_proxy']);?>" class="regular-text"> <br><small>示例：<code>http://user:pass@127.0.0.1:7890</code></small></td>
                    </tr>
                    <tr><th>排除路径</th>
                        <td><textarea name="<?php echo $this->opt_key; ?>[exclude_paths]" rows="4" class="large-text code"><?php echo esc_textarea($opts['exclude_paths']);?></textarea><br><small>一行一个，前缀匹配。</small></td>
                    </tr>
                    <tr><th>词表纠错</th>
                        <td><textarea name="<?php echo $this->opt_key; ?>[word_corrections]" rows="6" class="large-text code" placeholder='{"BrandX":"BrandX","3D Printing":"3D 打印"}'><?php echo esc_textarea(is_array($opts['word_corrections'])? wp_json_encode($opts['word_corrections'], JSON_UNESCAPED_UNICODE) : (string)$opts['word_corrections']);?></textarea><br><small>JSON 格式：译后全局替换。</small></td>
                    </tr>
                    <tr><th>缓存 TTL（秒）</th>
                        <td><input type="number" name="<?php echo $this->opt_key; ?>[cache_ttl]" value="<?php echo (int)$opts['cache_ttl'];?>" min="0"> <small>0 表示不缓存</small></td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}
