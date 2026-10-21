/* Panelra 2.1.0: import/export UI interactions; no network calls. */
(function(){
 'use strict';
 document.addEventListener('DOMContentLoaded',function(){
  var file=document.getElementById('pnlrdb-ie-json');
  var label=document.getElementById('pnlrdb-ie-file-name');
  if(file&&label){file.addEventListener('change',function(){label.textContent=file.files&&file.files.length?file.files[0].name:'Maximum 2 MB';});}
  document.querySelectorAll('[data-pnlrdb-ie-confirm]').forEach(function(button){
   button.addEventListener('click',function(event){
    if(!window.confirm(button.getAttribute('data-pnlrdb-ie-confirm'))){event.preventDefault();}
   });
  });
  var params=new URLSearchParams(window.location.search);
  var block=params.get('pnlrdb_focus');
  if(block&&params.get('tab')==='dashboard'){
   var count=0;function focus(){
    var target=Array.prototype.find.call(document.querySelectorAll('[data-block-id]'),function(el){return el.getAttribute('data-block-id')===block;});
    if(target){target.scrollIntoView({behavior:'smooth',block:'center'});target.click();target.style.outline='3px solid #f59e0b';target.style.outlineOffset='2px';return;}
    if(++count<12){setTimeout(focus,250);}
   }
   setTimeout(focus,350);
  }
 });
})();
