<?php
/**
 * Plugin Name: Synlang Fullsite (Free Translate)
 * Description: 安全版：后端翻译主内容 + 前端按选择器翻译标题/头部/底部；支持 /lang/ 漂亮链接、hreflang、词表纠错、缓存、可选代理。
 * Version: 1.5.6.4
 * Author: Jie & ChatGPT
 * License: GPL-2.0+
 */

if (!defined('ABSPATH')) exit;

define('SYNLANG_LITE_DIR', plugin_dir_path(__FILE__));
define('SYNLANG_LITE_URL', plugin_dir_url(__FILE__));

require_once SYNLANG_LITE_DIR . 'includes/class-synlang-lite.php';
require_once SYNLANG_LITE_DIR . 'includes/class-synlang-lite-admin.php';
require_once SYNLANG_LITE_DIR . 'includes/class-synlang-lite-translator.php';
require_once SYNLANG_LITE_DIR . 'includes/class-synlang-lite-memory.php';
require_once SYNLANG_LITE_DIR . 'includes/class-synlang-lite-html.php';
require_once SYNLANG_LITE_DIR . 'inc/lang-head.php';
require_once SYNLANG_LITE_DIR . 'inc/safe-strict.php';

add_action('plugins_loaded', function(){
    \Synlang_Lite::instance();
    \Synlang_Lite_Admin::instance();
});
// 启用后请到 设置→固定链接 点击“保存更改”刷新 rewrite 规则

register_activation_hook(__FILE__, ['Synlang_Lite_Memory','install']);

add_action('admin_menu', ['Synlang_Lite_Memory','admin_menu']);

// Enqueue assets
add_action('admin_enqueue_scripts', function($hook){
    if (isset($_GET['page']) && $_GET['page']==='synlang-memory'){
        wp_enqueue_script('synlang-tm-admin', plugins_url('assets/synlang-tm-admin.js', __FILE__), [], '1.5.4', true);
    }
});
add_action('wp_enqueue_scripts', function(){
    if (current_user_can('manage_options')){
        wp_enqueue_script('synlang-tm-frontend', plugins_url('assets/synlang-tm-frontend.js', __FILE__), ['wp-api'], '1.5.4', true);
    }
});

add_action('admin_enqueue_scripts', function($hook){
    if (isset($_GET['page']) && $_GET['page']==='synlang-memory'){
        wp_enqueue_style('synlang-tm-admin', plugins_url('assets/synlang-tm-admin.css', __FILE__), [], '1.5.6');
        wp_enqueue_script('synlang-tm-admin-adv', plugins_url('assets/synlang-tm-admin-adv.js', __FILE__), [], '1.5.6', true);
    }
});
