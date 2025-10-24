
(function(){
  if (!window.SynlangLite) return;
  var cfg = window.SynlangLite;
  if (!cfg.enabled || !cfg.lang || cfg.lang === cfg.default_lang) return;

  // ---------- Helpers ----------
  function uniq(arr){ var m={}; return arr.filter(function(x){ if(m[x]) return false; m[x]=1; return true; }); }
  function chunk(arr, size){ var out=[]; for (var i=0;i<arr.length;i+=size) out.push(arr.slice(i,i+size)); return out; }

  function collectTextNodes(root){
    var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
      acceptNode: function(node){
        var t = (node.nodeValue || '').trim();
        if (!t) return NodeFilter.FILTER_REJECT;
        var p = node.parentElement; if (!p) return NodeFilter.FILTER_REJECT;
        var tag = p.tagName;
        if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'NOSCRIPT' || tag === 'SVG' || tag === 'CANVAS') return NodeFilter.FILTER_REJECT;
        // avoid translating inside code/pre
        if (tag === 'CODE' || tag === 'PRE') return NodeFilter.FILTER_REJECT;
        // skip if inside known main content containers (already translated by backend)
        if (p.closest('main, article, .entry-content, .wp-block-post-content')) return NodeFilter.FILTER_REJECT;
        // tiny punctuation only
        if (/^[\s\.\,\!\?\:\;\-–—·]+$/.test(t)) return NodeFilter.FILTER_REJECT;
        return NodeFilter.FILTER_ACCEPT;
      }
    });
    var nodes = [], texts = [], n;
    while ((n = walker.nextNode())) { nodes.push(n); texts.push(n.nodeValue); }
    return {nodes:nodes, texts:texts};
  }

  function getTDK(){
    var pairs = [];
    // <title>
    var titleEl = document.querySelector('head title');
    if (titleEl && titleEl.textContent.trim()) pairs.push({el:titleEl, attr:'text', val:titleEl.textContent.trim()});
    // Meta description / keywords
    ['description','keywords'].forEach(function(name){
      var m = document.querySelector('meta[name="'+name+'"]');
      if (m && m.getAttribute('content')) pairs.push({el:m, attr:'content', val:m.getAttribute('content')});
    });
    // OG / Twitter
    [['property^="og:"','content'], ['name^="twitter:"','content']].forEach(function(rule){
      var elms = document.querySelectorAll('meta['+rule[0]+']');
      elms.forEach(function(m){
        var c = m.getAttribute(rule[1]);
        if (c) pairs.push({el:m, attr:rule[1], val:c});
      });
    });
    return pairs;
  }

  function keyFor(texts){
    try{
      return 'synlang:full:' + cfg.lang + ':' + location.pathname + ':' + btoa(unescape(encodeURIComponent(texts.join('\n')))).slice(0,100);
    }catch(e){ return 'synlang:full:' + cfg.lang + ':' + location.pathname + ':' + texts.length; }
  }

  function requestTranslate(texts, done){
    if (!texts.length) return done([]);
    var xhr = new XMLHttpRequest();
    xhr.open('POST', cfg.ajax_url, true);
    xhr.setRequestHeader('Content-Type','application/x-www-form-urlencoded; charset=UTF-8');
    xhr.onreadystatechange = function(){
      if (xhr.readyState===4){
        try{
          var res = JSON.parse(xhr.responseText||'{}');
          done(Array.isArray(res.data)?res.data:[]);
        }catch(e){ done([]); }
      }
    };
    var body = 'action=synlang_lite_translate&_ajax_nonce=' + encodeURIComponent(cfg.nonce) +
               '&tl=' + encodeURIComponent(cfg.lang) +
               '&sl=' + encodeURIComponent(cfg.source || 'auto') +
               '&q='  + encodeURIComponent(JSON.stringify(texts));
    xhr.send(body);
  }

  function applyTDK(pairs, translations){
    var i=0;
    pairs.forEach(function(p){
      var t = translations[i++];
      if (t===undefined) return;
      if (p.attr==='text'){ p.el.textContent = t; }
      else { p.el.setAttribute(p.attr, t); }
    });
  }

  function applyNodes(nodes, translations){
    for (var i=0;i<nodes.length;i++){
      if (translations[i] !== undefined) nodes[i].nodeValue = translations[i];
    }
  }

  // ---------- Run ----------
  document.addEventListener('DOMContentLoaded', function(){
    // 1) Translate SEO TDK
    var tdk = getTDK();
    var tdkTexts = tdk.map(function(p){ return p.val; });
    // 2) Translate header/nav/footer/sidebars etc. (skip main/article)
    var pack = collectTextNodes(document.body);
    var nodes = pack.nodes;
    var texts = pack.texts;

    // Cache check
    var cacheKey = keyFor(tdkTexts.concat(texts));
    try{
      var cached = localStorage.getItem(cacheKey);
      if (cached){
        var res = JSON.parse(cached);
        var a = res.slice(0, tdkTexts.length);
        var b = res.slice(tdkTexts.length);
        applyTDK(tdk, a);
        applyNodes(nodes, b);
        return;
      }
    }catch(e){}

    // Request in batches (keep TDK first, then body nodes)
    var allTexts = tdkTexts.concat(texts);
    var batches = chunk(allTexts, 200);
    var results = [];
    (function next(i){
      if (i>=batches.length){
        var a = results.slice(0, tdkTexts.length);
        var b = results.slice(tdkTexts.length);
        applyTDK(tdk, a);
        applyNodes(nodes, b);
        try{ localStorage.setItem(cacheKey, JSON.stringify(results)); }catch(e){}
        return;
      }
      requestTranslate(batches[i], function(tr){
        results = results.concat(tr);
        next(i+1);
      });
    })(0);
  });
})();
