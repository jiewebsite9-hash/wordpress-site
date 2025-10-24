
(function(){
  function enhanceSelect(sel){
    if (!sel || sel.dataset.enhanced) return;
    sel.dataset.enhanced = 1;
    var wrap = document.createElement('div');
    wrap.style.display = 'inline-block';
    wrap.style.position = 'relative';
    var input = document.createElement('input');
    input.type = 'search';
    input.placeholder = '筛选...';
    input.style.marginRight = '6px';
    input.style.width = '140px';
    sel.parentNode.insertBefore(input, sel);
    input.addEventListener('input', function(){
      var q = input.value.toLowerCase();
      for (var i=0;i<sel.options.length;i++){
        var opt = sel.options[i];
        var show = !q || (opt.text.toLowerCase().indexOf(q) !== -1);
        opt.hidden = !show;
      }
    });
  }
  document.addEventListener('DOMContentLoaded', function(){
    document.querySelectorAll('select[name=sl], select[name=tl]').forEach(enhanceSelect);
  });
})();
