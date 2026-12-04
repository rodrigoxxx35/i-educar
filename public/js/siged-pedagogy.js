document.addEventListener('DOMContentLoaded',()=>{document.getElementById('siged-print')?.addEventListener('click',()=>window.print());});

document.addEventListener('DOMContentLoaded',()=>{
 const find=document.getElementById('siged-bncc-find'),target=document.getElementById('siged-bncc-codes'),list=document.getElementById('siged-bncc-catalog'),add=document.getElementById('siged-bncc-add');
 if(!find||!target||!list||!add)return;
 add.addEventListener('click',()=>{
   const value=find.value.trim().toUpperCase();
   if(!Array.from(list.options).some(o=>o.value===value)){find.setCustomValidity('Selecione um código existente no catálogo.');find.reportValidity();return}
   find.setCustomValidity('');const codes=new Set(target.value.split(/[\s,;]+/).filter(Boolean).map(v=>v.toUpperCase()));codes.add(value);target.value=Array.from(codes).join(', ');find.value='';
 });
 find.addEventListener('input',()=>find.setCustomValidity(''));
});
