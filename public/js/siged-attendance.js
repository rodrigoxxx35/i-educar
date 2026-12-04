/* SIGED — chamada diária, sem requisições automáticas. */
document.addEventListener('DOMContentLoaded',function(){
 const form=document.getElementById('siged-attendance-form');if(!form)return;
 const rows=Array.from(form.querySelectorAll('.siged-attendance-student'));
 const update=()=>{const counts={present:0,absent:0,justified:0,pending:0};
 rows.forEach(row=>{const selected=row.querySelector('input:checked');counts[selected?.value||'pending']++});
 for(const [key,count] of Object.entries(counts)){const node=form.querySelector('[data-count="'+key+'"]');if(node)node.textContent=String(count)}
 };
 form.addEventListener('change',update);
 document.getElementById('siged-present-pending')?.addEventListener('click',()=>{if(!confirm('Marcar como presentes somente os estudantes ainda sem registro? Confira a chamada antes de salvar.'))return;rows.forEach(row=>{if(row.disabled||row.querySelector('input:checked'))return;const field=row.querySelector('input[value=present]');if(field&&!field.disabled)field.checked=true});update()});
 update();
});

document.addEventListener('DOMContentLoaded',function(){
 document.querySelectorAll('[data-siged-transfer]').forEach(button=>{
   button.addEventListener('click',()=>{
     const data=JSON.parse(button.dataset.sigedTransfer);
     if(!confirm('Confira se todas as aulas da etapa foram registradas. Enviar esta sugestão ao diário oficial? Nenhum valor será gravado nesta etapa.'))return;
     try{sessionStorage.setItem('siged-attendance-transfer',JSON.stringify({...data,expires:Date.now()+300000}));location.href='/module/Avaliacao/diario'}catch{alert('Não foi possível preparar a transferência. Utilize o diário oficial.')}
   });
 });
});
