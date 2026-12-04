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


/* Busca local de funcionalidades autorizadas e menu móvel. */
document.addEventListener('DOMContentLoaded',function(){
  document.querySelectorAll('.siged-module-nav').forEach(function(nav){
    const input=nav.querySelector('.siged-nav-search'),tree=nav.querySelector('.siged-nav-tree'),empty=nav.querySelector('.siged-nav-empty');
    if(!input||!tree)return;
    const normal=s=>s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
    const nodes=Array.from(tree.querySelectorAll('.siged-nav-node'));
    const original=new Map(nodes.filter(n=>n.tagName==='DETAILS').map(n=>[n,n.open]));
    nodes.filter(n=>n.tagName==='DETAILS').forEach(n=>n.addEventListener('toggle',()=>{if(!input.value.trim())original.set(n,n.open)}));
    tree.querySelectorAll('[aria-current="page"]').forEach(el=>{let p=el.parentElement;while(p&&p!==tree){if(p.tagName==='DETAILS'){p.open=true;original.set(p,true)}p=p.parentElement}});
    input.addEventListener('input',function(){
      const q=normal(input.value.trim());let found=false;
      nodes.slice().reverse().forEach(node=>{
        const ancestorMatch=(()=>{let p=node.parentElement;while(p&&p!==tree){if(p.matches('details.siged-nav-node')&&normal(p.dataset.label||'').includes(q))return true;p=p.parentElement}return false})();
        const matches=!q||ancestorMatch||normal(node.dataset.label||'').includes(q)||(node.tagName==='DETAILS'&&Array.from(node.querySelectorAll('.siged-nav-node')).some(n=>!n.hidden));
        node.hidden=!matches;
        if(matches)found=true;
        if(node.tagName==='DETAILS')node.open=q?matches:original.get(node);
      });
      if(empty)empty.hidden=found||!q;
    });
      tree.addEventListener('click',e=>{const group=e.target.closest('.siged-nav-group>summary')?.parentElement;if(!group||input.value.trim())return;tree.querySelectorAll('.siged-nav-group').forEach(other=>{if(other!==group)other.open=false})});
  });
  document.querySelectorAll('.siged-account').forEach(account=>{document.addEventListener('click',e=>{if(!account.contains(e.target))account.open=false});account.addEventListener('keydown',e=>{if(e.key==='Escape'){account.open=false;account.querySelector('summary')?.focus()}})});
  const toggle=document.querySelector('.siged-mobile-menu'),sidebar=document.querySelector('.siged-dash-sidebar');
  if(toggle&&sidebar){const set=open=>{sidebar.classList.toggle('siged-visible',open);toggle.setAttribute('aria-expanded',String(open))};toggle.addEventListener('click',()=>set(!sidebar.classList.contains('siged-visible')));document.addEventListener('keydown',e=>{if(e.key==='Escape'){set(false);toggle.focus()}});document.addEventListener('click',e=>{if(sidebar.classList.contains('siged-visible')&&!sidebar.contains(e.target)&&!toggle.contains(e.target))set(false)})}
});
