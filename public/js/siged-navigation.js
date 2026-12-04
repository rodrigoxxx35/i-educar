/* SIGED Bonito: navegação por clique e teclado. 04/12/2026 */
document.addEventListener('DOMContentLoaded',function(){
  document.querySelectorAll('.ieducar-menu li').forEach(function(li){
    const a=li.firstElementChild, sub=Array.from(li.children).find(el=>el.classList.contains('ieducar-sub-menu'));
    if(!a||!sub||a.tagName!=='A')return;
    const href=a.getAttribute('href')||'';
    if(href!=='javascript:void(0)'&&href!=='#'&&href!=='')return;
    a.setAttribute('role','button');a.setAttribute('aria-expanded','false');
    a.addEventListener('click',function(e){e.preventDefault();const open=li.classList.toggle('siged-open');a.setAttribute('aria-expanded',String(open));});
    a.addEventListener('keydown',function(e){if(e.key===' '){e.preventDefault();a.click()}if(e.key==='Escape'){li.classList.remove('siged-open');a.setAttribute('aria-expanded','false');a.blur()}});
  });
  document.addEventListener('click',function(e){document.querySelectorAll('.siged-open').forEach(function(li){if(!li.contains(e.target)){li.classList.remove('siged-open');li.firstElementChild.setAttribute('aria-expanded','false')}})});
});
