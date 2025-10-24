
(function(){
  if (!document.body) return;
  var root = document.createElement('div');
  root.id = 'synlang-tm-panel';
  root.innerHTML = '<style>\
#synlang-tm-panel{position:fixed;bottom:20px;right:20px;z-index:99999;font-family:system-ui,Arial}\
#synlang-tm-btn{padding:10px 12px;border-radius:6px;border:1px solid #ddd;background:#fff;cursor:pointer;box-shadow:0 2px 8px rgba(0,0,0,.1)}\
#synlang-tm-modal{position:fixed;inset:0;display:none;align-items:center;justify-content:center;background:rgba(0,0,0,.35)}\
#synlang-tm-modal .box{width:720px;max-width:92vw;background:#fff;border-radius:10px;box-shadow:0 10px 30px rgba(0,0,0,.25);padding:16px}\
#synlang-tm-modal textarea{width:100%;min-height:100px}\
#synlang-tm-modal input[type=search]{width:100%}\
#synlang-tm-list{max-height:260px;overflow:auto;border:1px solid #eee;padding:8px;border-radius:6px}\
#synlang-tm-list .item{padding:6px;border-bottom:1px dashed #eee}\
</style>\
<button id="synlang-tm-btn" title="翻译纠错（仅管理员）">✎ 翻译纠错</button>\
<div id="synlang-tm-modal">\
  <div class="box">\
    <div style="display:flex;gap:8px;align-items:center">\
      <input id="synmem-q" type="search" placeholder="搜索原文或译文">\
      <button id="synmem-search">搜索</button>\
      <button id="synmem-close" style="margin-left:auto">关闭</button>\
    </div>\
    <div id="synlang-tm-list"></div>\
    <hr>\
    <div>\
      <div>源语言 <input id="synmem-sl" value="auto" style="width:80px"> 目标语言 <input id="synmem-tl" value="en" style="width:80px"></div>\
      <div>原文</div><textarea id="synmem-src"></textarea>\
      <div>译文</div><textarea id="synmem-dst"></textarea>\
      <div style="margin-top:8px"><button id="synmem-save">保存</button></div>\
    </div>\
  </div>\
</div>';
  document.body.appendChild(root);
  var modal = document.getElementById('synlang-tm-modal');
  document.getElementById('synlang-tm-btn').onclick=function(){ modal.style.display='flex'; };
  document.getElementById('synmem-close').onclick=function(){ modal.style.display='none'; };
  function row(r){
    var el = document.createElement('div');
    el.className='item';
    el.textContent = '['+r.source_lang+'→'+r.target_lang+'] '+(r.source_text||'')+'  ==>  '+(r.translated_text||'');
    el.onclick = function(){
      document.getElementById('synmem-sl').value = r.source_lang || 'auto';
      document.getElementById('synmem-tl').value = r.target_lang || 'en';
      document.getElementById('synmem-src').value = r.source_text || '';
      document.getElementById('synmem-dst').value = r.translated_text || '';
    };
    return el;
  }
  function search(){
    var q = document.getElementById('synmem-q').value || '';
    fetch((window.wpApiSettings?.root || '/wp-json/') + 'synlang/v1/memory?q=' + encodeURIComponent(q), {credentials:'include'})
      .then(r=>r.json()).then(function(list){
        var wrap = document.getElementById('synlang-tm-list'); wrap.innerHTML='';
        if(Array.isArray(list)){ list.forEach(function(r){ wrap.appendChild(row(r)); }); }
      });
  }
  document.getElementById('synmem-search').onclick=search;
  document.getElementById('synmem-save').onclick=function(){
    var body = {
      source_text: document.getElementById('synmem-src').value || '',
      translated_text: document.getElementById('synmem-dst').value || '',
      source_lang: document.getElementById('synmem-sl').value || 'auto',
      target_lang: document.getElementById('synmem-tl').value || 'en'
    };
    fetch((window.wpApiSettings?.root || '/wp-json/') + 'synlang/v1/memory', {
      method:'POST',
      headers:{'Content-Type':'application/json'},
      credentials:'include',
      body: JSON.stringify(body)
    }).then(r=>r.json()).then(function(){ search(); alert('已保存'); });
  };
})();
