<?php
if (!defined('ABSPATH')) exit;

class Synlang_Lite_Html {
    private $corrections = [];
    public function __construct($corrections=[]){
        if (is_string($corrections)){
            $json = json_decode($corrections,true);
            if (is_array($json)) $corrections = $json;
            else $corrections = [];
        }
        $this->corrections = (array)$corrections;
    }

    public function extract_text($html){
        $out = preg_replace_callback(
    '/(<script[\s\S]*?<\/script>|<style[\s\S]*?<\/style>|<pre[\s\S]*?<\/pre>|<code[\s\S]*?<\/code>|<noscript[\s\S]*?<\/noscript>|<textarea[\s\S]*?<\/textarea>|<svg[\s\S]*?<\/svg>|<iframe[\s\S]*?<\/iframe>)/i',
    function($m){ return $m[0]; },
    $html
);

        $texts = [];
        $i = 0;
        $out = preg_replace_callback('/>([^<]+)</u', function($m) use (&$texts,&$i){
            $orig = $m[1];
            $lead = '';
            $trail = '';
            if (preg_match('/^\s+/', $orig, $mm)) $lead = $mm[0];
            if (preg_match('/\s+$/', $orig, $mm)) $trail = $mm[0];
            $txt = trim($orig);
            if ($txt === '') return $m[0];
            $texts[] = $txt;
            $ph = '[[SYNLANG:'.($i++).']]';
            return '>' . $lead . $ph . $trail . '<';
        }, $out);

        
        // Capture <title> and SEO meta content attributes
        $seo_targets = ['description','og:title','og:description','twitter:title','twitter:description'];

        $out = preg_replace_callback('/<title>(.*?)<\/title>/is', function($m) use (&$texts){
            $txt = trim(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($txt === '') return $m[0];
            $idx = count($texts);
            $texts[] = $txt;
            return '<title>[[SYNLANG:'.$idx.']]</title>';
        }, $out);

        $out = preg_replace_callback('/<meta\s+([^>]*?)>/is', function($m) use (&$texts, $seo_targets){
            $tag = $m[0];
            $attrs = $m[1];
            $key = '';
            if (preg_match('/\bname\s*=\s*"(.*?)"/i', $attrs, $mm)) $key = strtolower($mm[1]);
            if ($key === '' && preg_match('/\bproperty\s*=\s*"(.*?)"/i', $attrs, $mm)) $key = strtolower($mm[1]);
            if ($key !== '' && in_array($key, $seo_targets, true)){
                if (preg_match('/\bcontent\s*=\s*"(.*?)"/is', $attrs, $mm)){
                    $content = html_entity_decode($mm[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    if ($content !== ''){
                        $idx = count($texts);
                        $texts[] = $content;
                        $tag = preg_replace('/\bcontent\s*=\s*"(.*?)"/is', 'content="[[SYNLANG:'.$idx.']]"', $tag, 1);
                    }
                }
            }
            return $tag;
        }, $out);

        return [$texts, $out];

    }

    public function rebuild_html(array $translated, $html_with_ph){
        $out = $html_with_ph;
        foreach ($translated as $idx => $val){
            $val = (string)$val;
            foreach ($this->corrections as $from => $to){
                $val = str_replace($from, $to, $val);
            }
            $out = str_replace('[[SYNLANG:'.$idx.']]', $val, $out);
        }
        return $out;
    }
}
