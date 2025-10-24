<?php
if (!defined('ABSPATH')) exit;
if (!class_exists('WP_List_Table')) require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
class Synlang_Lite_Memory_Table extends WP_List_Table {private $total_items=0;private $per_page=10;function get_columns(){ 
        return [
            'cb' => '<input type="checkbox" />',
            'source_lang' => '源语言',
            'target_lang' => '目标语言',
            'source_text' => '原文',
            'translated_text' => '译文'
        ]; 
    }function get_sortable_columns(){ 
        return []; 
    }function column_cb($item){return sprintf('<input type="checkbox" name="ids[]" value="%d" />',intval($item['id']));}function column_source_text($item){$edit_url=add_query_arg(['page'=>'synlang-memory','edit'=>intval($item['id'])],admin_url('options-general.php'));$s=esc_html(mb_strimwidth($item['source_text'],0,120,'…','UTF-8'));return sprintf('%s<br><a class="button-link" href="%s">编辑</a>',$s,esc_url($edit_url));}function column_translated_text($item){return esc_html(mb_strimwidth($item['translated_text'],0,120,'…','UTF-8'));}function get_bulk_actions(){return ['bulk_delete'=>'删除','bulk_reset_hits'=>'重置命中'];}function process_bulk_action(){if(empty($_POST['ids']))return;if(!current_user_can('manage_options'))return;check_admin_referer('synmem_bulk','synmem_bulk_nonce');global $wpdb;$table=\Synlang_Lite_Memory::table();$ids=array_map('intval',(array)$_POST['ids']);$in=implode(',', $ids);if('bulk_delete'===$this->current_action())$wpdb->query("DELETE FROM $table WHERE id IN ($in)");elseif('bulk_reset_hits'===$this->current_action())$wpdb->query("UPDATE $table SET hits=0 WHERE id IN ($in)");}function prepare_items(){global $wpdb;$table=\Synlang_Lite_Memory::table();$this->per_page=intval(get_user_meta(get_current_user_id(),'synmem_per_page',true))?:10;if(isset($_REQUEST['per_page'])){$pp=max(5,min(200,intval($_REQUEST['per_page'])));update_user_meta(get_current_user_id(),'synmem_per_page',$pp);$this->per_page=$pp;}$paged=max(1,intval($_GET['paged']??1));$offset=($paged-1)*$this->per_page;$orderby=in_array($_GET['orderby']??'', ['hits','updated_at'])?$_GET['orderby']:'updated_at';$order=(strtolower($_GET['order']??'DESC')==='asc')?'ASC':'DESC';$q=sanitize_text_field($_GET['q']??'');$sl=sanitize_text_field($_GET['sl']??'');$tl=sanitize_text_field($_GET['tl']??'');$where = '1=1';
        $params = [];
        if ($q) {
            $like = '%' . $wpdb->esc_like($q) . '%';
            $where .= $fuzzy ? " AND (REPLACE(LOWER(source_text),' ', '') LIKE %s OR REPLACE(LOWER(translated_text),' ', '') LIKE %s)" : " AND (source_text LIKE %s OR translated_text LIKE %s)";
            $params[] = $like; $params[] = $like;
        }if($sl){$where.=" AND source_lang = %s";$params[]=$sl;}if($tl){$where.=" AND target_lang = %s";$params[]=$tl;}$sql_count="SELECT id, source_lang, target_lang, source_text, translated_text FROM $table WHERE $where";$this->total_items = !empty($params) ? (int)$wpdb->get_var($wpdb->prepare($sql_count, $params))
                                                   : (int)$wpdb->get_var($sql_count);$sql="SELECT id, source_lang, target_lang, source_text, translated_text FROM $table WHERE $where ORDER BY $orderby $order LIMIT %d OFFSET %d";$args = array_merge($params, [ $this->per_page, $offset ]);
        $items = $wpdb->get_results($wpdb->prepare($sql, $args), ARRAY_A);$this->items=$items;$this->_column_headers=[$this->get_columns(),[], $this->get_sortable_columns()];$this->set_pagination_args(['total_items'=>$this->total_items,'per_page'=>$this->per_page,'total_pages'=>ceil($this->total_items/$this->per_page)]);}}
