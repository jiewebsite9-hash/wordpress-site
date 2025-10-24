
(function(){
  function tagify(select, name){
    if (!select || select.dataset.tagified) return;
    select.dataset.tagified = 1;
    select.style.display = 'none';
    var wrap = document.createElement('div');
    wrap.className = 'synmem-chipwrap';
    var tags = document.createElement('div'); tags.className='synmem-tags';
    var input = document.createElement('input'); input.type='search'; input.placeholder='筛选或输入代码...'; input.style.minWidth='140px';
    select.parentNode.insertBefore(wrap, select);
    wrap.appendChild(tags); wrap.appendChild(input); wrap.appendChild(select);
    function render(){
      tags.innerHTML='';
      Array.from(select.selectedOptions).forEach(function(opt){
        var chip = document.createElement('span'); chip.className='synmem-tag'; chip.textContent = opt.text;
        var b = document.createElement('button'); b.type='button'; b.textContent='×'; b.onclick=function(){ opt.selected=false; render(); };
        chip.appendChild(b); tags.appendChild(chip);
      });
    }
    input.addEventListener('input', function(){
      var q = input.value.toLowerCase();
      Array.from(select.options).forEach(function(o){ o.hidden = !(!q || o.text.toLowerCase().indexOf(q) !== -1); });
    });
    input.addEventListener('keydown', function(e){
      if (e.key === 'Enter'){
        e.preventDefault();
        var val = input.value.trim();
        if (!val) return;
        var opt = Array.from(select.options).find(function(o){ return o.value.toLowerCase()===val.toLowerCase(); });
        if (opt){ opt.selected = !opt.selected; input.value=''; render(); }
      }
    });
    select.addEventListener('change', render);
    render();
  }
  function fuzzySlider(){
    var container = document.getElementById('synmem-fuzzy-box');
    if (!container) return;
    var s = document.createElement('input'); s.type='range'; s.min='0'; s.max='2'; s.value=(new URLSearchParams(location.search).get('fuz')||'1');
    s.name='fuz'; s.style.verticalAlign='middle'; s.style.marginLeft='6px';
    var lab = document.createElement('span'); lab.style.marginLeft='6px';
    function label(){ lab.textContent = (s.value==='0'?'关闭':(s.value==='1'?'宽松':'更宽松')); }
    s.addEventListener('input', label); label();
    container.appendChild(s); container.appendChild(lab);
  }
  document.addEventListener('DOMContentLoaded', function(){
    var sl = document.querySelector('select[name="sl[]"], select[name=sl]'); if (sl) { sl.name='sl[]'; sl.multiple=true; sl.size=6; tagify(sl, 'sl'); }
    var tl = document.querySelector('select[name="tl[]"], select[name=tl]'); if (tl) { tl.name='tl[]'; tl.multiple=true; tl.size=6; tagify(tl, 'tl'); }
    fuzzySlider();
  });
})();
