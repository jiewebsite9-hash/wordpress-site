<?php
if (!defined('ABSPATH')) exit;

add_action('rest_api_init', function(){
    // 查询 TM
    register_rest_route('synlang/v1', '/memory', [
        'methods'  => 'GET',
        'callback' => function($req){
            if (!current_user_can('manage_options')) {
                return new WP_Error('forbidden','no permission', ['status'=>403]);
            }
            global $wpdb; $table = \Synlang_Lite_Memory::table();

            $q = isset($req['q']) ? sanitize_text_field($req['q']) : '';
            $sl = isset($req['sl']) ? (array)$req['sl'] : [];
            $tl = isset($req['tl']) ? (array)$req['tl'] : [];
            $fuzzy = !empty($req['fuzzy']);

            $where  = '1=1';
            $params = [];

            if ($q){
                if ($fuzzy){
                    $nq = strtolower(preg_replace('/\s+/', '', $q));
                    $like = '%'.$wpdb->esc_like($nq).'%';
                    $where .= " AND (REPLACE(LOWER(source_text),' ', '') LIKE %s OR REPLACE(LOWER(translated_text),' ', '') LIKE %s)";
                    $params[] = $like; $params[] = $like;
                } else {
                    $like = '%'.$wpdb->esc_like($q).'%';
                    $where .= " AND (source_text LIKE %s OR translated_text LIKE %s)";
                    $params[] = $like; $params[] = $like;
                }
            }
            if (!empty($sl)){
                $place = implode(',', array_fill(0, count($sl), '%s'));
                $where .= " AND source_lang IN (" . $place . ")";
                foreach ($sl as $v) { $params[] = sanitize_text_field($v); }
            }
            if (!empty($tl)){
                $place = implode(',', array_fill(0, count($tl), '%s'));
                $where .= " AND target_lang IN (" . $place . ")";
                foreach ($tl as $v) { $params[] = sanitize_text_field($v); }
            }

            $sql = "SELECT * FROM $table WHERE $where ORDER BY updated_at DESC LIMIT 200";
            $rows = !empty($params) ? $wpdb->get_results($wpdb->prepare($sql, $params), ARRAY_A)
                                    : $wpdb->get_results($sql, ARRAY_A);
            return $rows;
        }
    ]);

    // 写入/纠错 TM
    register_rest_route('synlang/v1', '/memory', [
        'methods'  => 'POST',
        'callback' => function($req){
            if (!current_user_can('manage_options')) {
                return new WP_Error('forbidden','no permission', ['status'=>403]);
            }
            $src = (string)($req['source_text'] ?? '');
            $dst = (string)($req['translated_text'] ?? '');
            $sl  = (string)($req['source_lang'] ?? 'auto');
            $tl  = (string)($req['target_lang'] ?? 'en');
            if ($src === '' || $dst === '') return ['ok'=>0, 'msg'=>'empty'];
            \Synlang_Lite_Memory::save_pair($src, $dst, $sl, $tl);
            return ['ok'=>1];
        }
    ]);
});

// Admin export (CSV/JSON) and import (CSV)
add_action('admin_post_synlang_memory_export', function(){
    if (!current_user_can('manage_options')) wp_die('forbidden');
    check_admin_referer('synlang_memory_export');
    $fmt = isset($_GET['fmt']) ? sanitize_text_field($_GET['fmt']) : 'csv';
    global $wpdb; $table = \Synlang_Lite_Memory::table();
    $rows = $wpdb->get_results("SELECT source_lang,target_lang,source_text,translated_text,hits,updated_at FROM $table ORDER BY updated_at DESC", ARRAY_A);
    if ($fmt === 'json'){
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename=synlang-memory.json');
        echo wp_json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT); exit;
    } else {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=synlang-memory.csv');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['source_lang','target_lang','source_text','translated_text','hits','updated_at']);
        foreach ($rows as $r){ fputcsv($out, $r); }
        fclose($out); exit;
    }
});

add_action('admin_post_synlang_memory_import', function(){
    if (!current_user_can('manage_options')) wp_die('forbidden');
    check_admin_referer('synlang_memory_import');
    if (empty($_FILES['file']['tmp_name'])) wp_die('no file');

    $content = file_get_contents($_FILES['file']['tmp_name']);
    $is_json = (null !== json_decode($content, true));
    global $wpdb; $table = \Synlang_Lite_Memory::table();
    $cnt = 0;

    if ($is_json){
        $rows = json_decode($content, true);
        foreach ((array)$rows as $r){
            $src = (string)($r['source_text'] ?? '');
            $dst = (string)($r['translated_text'] ?? '');
            $sl  = (string)($r['source_lang'] ?? 'auto');
            $tl  = (string)($r['target_lang'] ?? 'en');
            if ($src !== '' && $dst !== ''){
                \Synlang_Lite_Memory::save_pair($src, $dst, $sl, $tl);
                $cnt++;
            }
        }
    } else {
        $fh = fopen($_FILES['file']['tmp_name'], 'r');
        $header = fgetcsv($fh);
        while (($row = fgetcsv($fh)) !== false){
            $data = array_combine($header, $row);
            $src = (string)($data['source_text'] ?? '');
            $dst = (string)($data['translated_text'] ?? '');
            $sl  = (string)($data['source_lang'] ?? 'auto');
            $tl  = (string)($data['target_lang'] ?? 'en');
            if ($src !== '' && $dst !== ''){
                \Synlang_Lite_Memory::save_pair($src, $dst, $sl, $tl);
                $cnt++;
            }
        }
        fclose($fh);
    }

    wp_safe_redirect(admin_url('options-general.php?page=synlang-memory&imported=' . $cnt)); exit;
});

add_action('admin_post_synlang_memory_import_strategy', function(){
    if (!current_user_can('manage_options')) wp_die('forbidden');
    if (empty($_FILES['file']['tmp_name'])) wp_die('no file');

    $strategy = isset($_POST['strategy']) ? sanitize_text_field($_POST['strategy']) : 'overwrite'; // overwrite | skip
    $content = file_get_contents($_FILES['file']['tmp_name']);
    $rows = json_decode($content, true);
    if (!is_array($rows)) wp_die('JSON only for strategy import');

    global $wpdb; $table = \Synlang_Lite_Memory::table();
    $cnt = 0;

    foreach ((array)$rows as $r){
        $src = (string)($r['source_text'] ?? '');
        $dst = (string)($r['translated_text'] ?? '');
        $sl  = (string)($r['source_lang'] ?? 'auto');
        $tl  = (string)($r['target_lang'] ?? 'en');
        if ($src === '' || $dst === '') continue;

        $hash = \Synlang_Lite_Memory::hash($src, $sl);
        $exists = (int)$wpdb->get_var(
            $wpdb->prepare("SELECT COUNT(*) FROM $table WHERE source_hash=%s AND target_lang=%s", $hash, $tl)
        );
        if ($exists && $strategy === 'skip') continue;

        \Synlang_Lite_Memory::save_pair($src, $dst, $sl, $tl);
        $cnt++;
    }

    wp_safe_redirect(admin_url('options-general.php?page=synlang-memory&imported=' . $cnt . '&strategy=' . $strategy)); exit;
});

add_action('admin_post_synlang_memory_batch_replace', function(){
    if (!current_user_can('manage_options')) wp_die('forbidden');
    check_admin_referer('synlang_memory_batch_replace');

    global $wpdb; $table = \Synlang_Lite_Memory::table();

    $find = isset($_POST['find']) ? (string)wp_unslash($_POST['find']) : '';
    $repl = isset($_POST['repl']) ? (string)wp_unslash($_POST['repl']) : '';

    $q  = isset($_POST['q']) ? sanitize_text_field($_POST['q']) : '';
    $sl = json_decode(stripslashes($_POST['sl_json'] ?? '[]'), true) ?: [];
    $tl = json_decode(stripslashes($_POST['tl_json'] ?? '[]'), true) ?: [];

    $where  = '1=1';
    $params = [];

    if ($q) {
        $like = '%' . $wpdb->esc_like($q) . '%';
        $where .= " AND (source_text LIKE %s OR translated_text LIKE %s)";
        $params[] = $like; $params[] = $like;
    }
    if (!empty($sl)) {
        $place  = implode(',', array_fill(0, count($sl), '%s'));
        $where .= " AND source_lang IN (" . $place . ")";
        $params = array_merge($params, array_map('sanitize_text_field', $sl));
    }
    if (!empty($tl)) {
        $place  = implode(',', array_fill(0, count($tl), '%s'));
        $where .= " AND target_lang IN (" . $place . ")";
        $params = array_merge($params, array_map('sanitize_text_field', $tl));
    }

    if (isset($_POST['do']) && $_POST['do'] === 'apply') {
        if ($find === '') wp_die('find 不能为空');
        $sql  = "UPDATE $table SET translated_text = REPLACE(translated_text, %s, %s) WHERE $where";
        $args = array_merge([$find, $repl], $params);
        $wpdb->query($wpdb->prepare($sql, $args));
        wp_safe_redirect(admin_url('options-general.php?page=synlang-memory&batch=done')); exit;
    } else {
        $sqlc = "SELECT COUNT(*) FROM $table WHERE $where";
        $cnt  = !empty($params) ? (int)$wpdb->get_var($wpdb->prepare($sqlc, $params))
                                : (int)$wpdb->get_var($sqlc);
        wp_safe_redirect(admin_url('options-general.php?page=synlang-memory&preview=' . $cnt)); exit;
    }
});
