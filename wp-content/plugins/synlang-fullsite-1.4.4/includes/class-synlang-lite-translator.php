<?php
if (!defined('ABSPATH')) exit;

class Synlang_Lite_Translator {
    const ENDPOINT = 'https://translate.googleapis.com/translate_a/single';
    const MAX_CHARS = 4500;

    private $proxy;
    public function __construct($proxy=''){ $this->proxy = trim((string)$proxy); }

    public function translate_chunks(array $chunks, $source='auto', $target='en'){
        $out = [];
        foreach ($chunks as $text){
            if ($text === '') { $out[] = ''; continue; }
            $out[] = $this->translate_text($text, $source, $target);
        }
        return $out;
    }

    private function translate_text($text, $source, $target){
        $parts = $this->split_text($text, self::MAX_CHARS);
        $translated = '';
        foreach ($parts as $p){ $translated .= $this->request_google($p, $source, $target); }
        return $translated;
    }

    private function request_google($q, $sl, $tl){
        $args = [ 'timeout' => 12, 'headers' => [ 'User-Agent' => 'Mozilla/5.0 Synlang-Lite' ], ];
        if ($this->proxy) {
            $args['stream_context'] = stream_context_create([
                'http' => [ 'proxy' => $this->proxy, 'request_fulluri' => true ],
                'https'=> [ 'proxy' => $this->proxy, 'request_fulluri' => true ],
            ]);
        }
        $url = add_query_arg([ 'client'=>'gtx','sl'=>$sl,'tl'=>$tl,'dt'=>'t','q'=>$q ], self::ENDPOINT);

        $resp = wp_remote_get($url, $args);
        if (is_wp_error($resp)) return '';
        $body = wp_remote_retrieve_body($resp);
        $data = json_decode($body, true);
        if (!is_array($data) || !isset($data[0])) return '';
        $buf = '';
        foreach ($data[0] as $seg){ if (isset($seg[0])) $buf .= (string)$seg[0]; }
        return $buf;
    }

    private function split_text($text, $limit){
        $text = (string)$text;
        if (mb_strlen($text,'UTF-8') <= $limit) return [$text];
        $parts = [];$cur='';
        $tokens = preg_split('/(\s+)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        foreach ($tokens as $t){
            if (mb_strlen($cur.$t,'UTF-8') > $limit){ $parts[]=$cur; $cur=''; }
            $cur .= $t;
        }
        if ($cur !== '') $parts[] = $cur;
        return $parts;
    }

public function translate_chunks_with_memory($chunks, $source='auto', $target='en'){
    $chunks = array_values(array_map('strval', (array)$chunks));
    $mem = class_exists('Synlang_Lite_Memory') ? Synlang_Lite_Memory::get_batch($chunks, $source, $target) : [];
    $out = [];
    $miss_idx = []; $miss_texts = [];
    foreach ($chunks as $i=>$t){
        $hash = class_exists('Synlang_Lite_Memory') ? Synlang_Lite_Memory::hash($t, $source) : '';
        if ($hash && isset($mem[$hash])){
            $out[$i] = $mem[$hash];
            if ($hash) Synlang_Lite_Memory::touch($hash, $target);
        }else{
            $miss_idx[] = $i; $miss_texts[] = $t;
        }
    }
    if (!empty($miss_texts)){
        $translated = $this->translate_chunks($miss_texts, $source, $target);
        foreach ($miss_idx as $k=>$i){
            $val = $translated[$k] ?? $miss_texts[$k];
            $out[$i] = $val;
            if (class_exists('Synlang_Lite_Memory')) Synlang_Lite_Memory::save_pair($miss_texts[$k], $val, $source, $target);
        }
    }
    ksort($out);
    return array_values($out);
}
}
