<?php
if (!defined('ABSPATH')) exit;

class Synlang_Lite_Memory {
    private static $table;
    public static $langs_cache = null;

    public static function table(){
        global $wpdb;
        if (!self::$table) self::$table = $wpdb->prefix . 'synlang_memory';
        return self::$table;
    }

    public static function install(){
        global $wpdb;
        $table = self::table();
        $charset_collate = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            source_hash CHAR(40) NOT NULL,
            source_text LONGTEXT NOT NULL,
            source_lang VARCHAR(20) DEFAULT 'auto',
            target_lang VARCHAR(20) NOT NULL,
            translated_text LONGTEXT NOT NULL,
            hits BIGINT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY uniq_pair (source_hash, target_lang),
            KEY idx_hits (hits)
        ) $charset_collate;";
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    public static function hash($text, $source='auto'){
        $norm = trim(preg_replace('/\s+/u', ' ', (string)$text));
        return sha1(mb_strtolower($source . '|' . $norm, 'UTF-8'));
    }

    public static function get_batch($texts, $source='auto', $target='en'){
        global $wpdb;
        if (empty($texts)) return [];
        $table = self::table(); $out = [];
        $hashes = array_map(function($t) use ($source){ return self::hash($t, $source); }, $texts);
        $in = implode("','", array_map('esc_sql', $hashes));
        $sql = "SELECT source_hash, translated_text FROM $table WHERE source_hash IN ('$in') AND target_lang = %s";
        $rows = $wpdb->get_results($wpdb->prepare($sql, $target), ARRAY_A);
        foreach ($rows as $r) $out[$r['source_hash']] = $r['translated_text'];
        return $out;
    }

    public static function save_pair($source_text, $translated_text, $source='auto', $target='en'){
        global $wpdb; $table = self::table();
        $hash = self::hash($source_text, $source);
        $data = ['source_hash'=>$hash,'source_text'=>$source_text,'source_lang'=>$source,'target_lang'=>$target,'translated_text'=>$translated_text,'hits'=>1];
        $result = $wpdb->replace($table, $data, ['%s','%s','%s','%s','%s','%d']);
        return $result !== false;
    }

    public static function touch($hash, $target='en'){
        global $wpdb; $table = self::table();
        $wpdb->query($wpdb->prepare("UPDATE $table SET hits = hits + 1 WHERE source_hash = %s AND target_lang = %s", $hash, $target));
    }

    public static function enabled_langs(){
        if (self::$langs_cache !== null) return self::$langs_cache;
        $out = [];
        if (function_exists('synlang_lite_enabled_langs')){
            $map = synlang_lite_enabled_langs();
            foreach ($map as $k=>$v){
                $label = !empty($v['native']) ? $v['native'] : (!empty($v['name']) ? $v['name'] : strtoupper($k));
                $out[$k] = $label . ' / ' . $k;
            }
        }
        self::$langs_cache = $out;
        return $out;
    }

    public static function admin_menu(){
        add_submenu_page('options-general.php', 'Synlang 翻译记忆', 'Synlang 翻译记忆', 'manage_options', 'synlang-memory', [__CLASS__,'render_admin']);
    }

    public static function render_admin(){
        if (!current_user_can('manage_options')) return;
        require_once SYNLANG_LITE_DIR . 'includes/class-synlang-lite-memory-table.php';
        $table = new \Synlang_Lite_Memory_Table();
        $table->process_bulk_action();

        if (isset($_POST['synmem_action']) && check_admin_referer('synmem_save','synmem_nonce')){
            global $wpdb; $table_name = self::table();
            $action = sanitize_text_field($_POST['synmem_action']);
            if ($action === 'save'){
                $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
                $src = wp_unslash((string)($_POST['source_text'] ?? ''));
                $tl  = sanitize_text_field($_POST['target_lang'] ?? 'en');
                $sl  = sanitize_text_field($_POST['source_lang'] ?? 'auto');
                $dst = wp_unslash((string)($_POST['translated_text'] ?? ''));
                $hash= self::hash($src, $sl);
                if ($id){
                    $wpdb->update($table_name, ['source_text'=>$src,'source_lang'=>$sl,'target_lang'=>$tl,'translated_text'=>$dst], ['id'=>$id], ['%s','%s','%s','%s'], ['%d']);
                }else{
                    $wpdb->replace($table_name, ['source_hash'=>$hash,'source_text'=>$src,'source_lang'=>$sl,'target_lang'=>$tl,'translated_text'=>$dst,'hits'=>0], ['%s','%s','%s','%s','%s','%d']);
                }
                echo '<div class="updated"><p>已保存。</p></div>';
            }
        }

        $q  = isset($_GET['q']) ? sanitize_text_field($_GET['q']) : '';
        $sl = !empty($_GET['sl']) ? (is_array($_GET['sl']) ? array_map('sanitize_text_field', $_GET['sl']) : [ sanitize_text_field($_GET['sl']) ]) : [];
        $tl = !empty($_GET['tl']) ? (is_array($_GET['tl']) ? array_map('sanitize_text_field', $_GET['tl']) : [ sanitize_text_field($_GET['tl']) ]) : [];
        $per_page = intval(get_user_meta(get_current_user_id(), 'synmem_per_page', true)) ?: 10;

        echo '<div class="wrap"><h1>Synlang 翻译记忆</h1>';
        echo '<form method="get" style="margin:8px 0 12px 0">';echo '<input type="hidden" name="page" value="synlang-memory">';
        echo '<input type="hidden" name="page" value="synlang-memory">';
        echo '<input type="search" name="q" value="'.esc_attr($q).'" placeholder="搜索原文或译文" style="width:260px"> ';echo '<span id="synmem-fuzzy-box" style="margin-left:8px">模糊:</span>';echo '<label style="margin-left:8px"><input type="checkbox" name="fuzzy" value="1" '.checked(!empty($_GET['fuzzy']), true, false).'/> 模糊</label> ';
        $langs = self::enabled_langs();
        echo '<select name="sl"><option value="">源语言</option>';
        foreach ($langs as $k=>$label){ $sel = selected($sl,$k,false); echo '<option value="'.esc_attr($k).'" '.$sel.'>'.esc_html($label).'</option>'; }
        echo '</select> ';
        echo '<select name="tl"><option value="">目标语言</option>';
        foreach ($langs as $k=>$label){ $sel = selected($tl,$k,false); echo '<option value="'.esc_attr($k).'" '.$sel.'>'.esc_html($label).'</option>'; }
        echo '</select> ';
        echo '<input type="number" name="per_page" min="5" max="200" value="'.esc_attr($per_page).'" title="每页条数" style="width:80px" /> ';
        submit_button('搜索', 'secondary', '', false); echo ' ';
        echo '<a class="button" href="'.esc_url(admin_url('options-general.php?page=synlang-memory')).'">重置</a>';
        echo '</form>';

        $edit_id = isset($_GET['edit']) ? intval($_GET['edit']) : 0;
        $edit_row = null;
        if ($edit_id){
            global $wpdb; $table_name = self::table();
            $edit_row = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id=%d", $edit_id), ARRAY_A);
        }
        echo '<hr><h2>'.($edit_row ? '编辑 #'.intval($edit_row['id']) : '新增/编辑').'</h2>';
        echo '<form method="post">'.wp_nonce_field('synmem_save','synmem_nonce',true,false);
        echo '<input type="hidden" name="synmem_action" value="save">';
        if ($edit_row) echo '<input type="hidden" name="id" value="'.intval($edit_row['id']).'">';
        echo '<p><label>源语言</label> <input name="source_lang" value="'.esc_attr($edit_row['source_lang'] ?? 'auto').'" style="width:80px"></p>';
        echo '<p><label>目标语言</label> <input name="target_lang" value="'.esc_attr($edit_row['target_lang'] ?? 'en').'" style="width:80px"></p>';
        echo '<p><label>原文</label><br><textarea name="source_text" rows="3" style="width:100%">'.esc_textarea($edit_row['source_text'] ?? '').'</textarea></p>';
        echo '<p><label>译文</label><br><textarea name="translated_text" rows="3" style="width:100%">'.esc_textarea($edit_row['translated_text'] ?? '').'</textarea></p>';
        echo '<p><button class="button button-primary">保存</button></p></form>';

        $batch_action = admin_url('admin-post.php?action=synlang_memory_batch_replace');
        $export_csv_url = wp_nonce_url(admin_url('admin-post.php?action=synlang_memory_export&fmt=csv'), 'synlang_memory_export');
        $export_json_url = wp_nonce_url(admin_url('admin-post.php?action=synlang_memory_export&fmt=json'), 'synlang_memory_export');
        $import_action = admin_url('admin-post.php?action=synlang_memory_import');

        echo '<hr><h2>翻译记录</h2>';
        echo '<p><strong>批量替换</strong></p>';
        echo '<form method="post" action="' . esc_url($batch_action) . '" style="margin:8px 0 12px 0">';
        wp_nonce_field('synlang_memory_batch_replace');
        echo '查找 <input type="text" name="find" style="width:220px"> ';
        echo '替换为 <input type="text" name="repl" style="width:220px"> ';
        echo '<input type="hidden" name="q" value="' . esc_attr($q) . '">';
        echo '<input type="hidden" name="sl_json" value="' . esc_attr(wp_json_encode((array)$_GET['sl'] ?? [])) . '">';
        echo '<input type="hidden" name="tl_json" value="' . esc_attr(wp_json_encode((array)$_GET['tl'] ?? [])) . '">';
        echo '<button class="button" name="do" value="preview">预览影响</button> ';
        echo '<button class="button button-primary" name="do" value="apply" onclick="return confirm(\'确认执行批量替换？\')">执行</button>';
        echo '</form>';

        echo '<p><a class="button" href="' . esc_url($export_csv_url) . '">导出 CSV</a> ' .
             '<a class="button" href="' . esc_url($export_json_url) . '">导出 JSON</a></p>';

        echo '<form method="post" action="' . esc_url($import_action) . '" enctype="multipart/form-data" style="margin:8px 0 12px 0">';
        wp_nonce_field('synlang_memory_import');
        echo '<input type="file" name="file" accept=".csv,.json" required> <button class="button">导入</button>';
        echo '</form>';
        echo '<form method="post">'; wp_nonce_field('synmem_bulk','synmem_bulk_nonce');
        $table->prepare_items(); $table->display();
        echo '</form></div>';
    }
}
