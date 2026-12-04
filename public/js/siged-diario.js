/* SIGED — diário de classe, 04/12/2026.
 * Melhoria progressiva. Os inputs, eventos, regras de avaliação e APIs originais
 * continuam responsáveis por toda gravação. Não envia requisições próprias.
 */
(function(){
'use strict';
const path=location.pathname.replace(/\/+$/,'');
const diary='/module/Avaliacao/diario';
const pages={
 [diary]:['Diário de classe','Selecione a turma, a etapa e o componente para abrir a planilha de notas e faltas.'],
 '/module/Avaliacao/nota':['Nota do estudante','Consulte e altere a nota conforme a regra de avaliação.'],
 '/module/Avaliacao/falta':['Faltas do estudante','Registre o total de faltas conforme a regra de frequência.'],
 '/module/Avaliacao/boletim':['Boletim escolar','Consulte as avaliações e a situação do estudante.']
};
if(!Object.hasOwn(pages,path))return;
const el=(tag,cls,text)=>{const n=document.createElement(tag);if(cls)n.className=cls;if(text!==undefined)n.textContent=text;return n};
const button=(text,callback,primary=false)=>{const b=el('button','siged-school-btn'+(primary?' siged-school-primary':''),text);b.type='button';b.addEventListener('click',callback);return b};
const norm=s=>String(s||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().trim();
const shown=node=>node&&node.getClientRects().length>0&&getComputedStyle(node).visibility!=='hidden';
let active=null;
let root=null;
function init(){
 root=document.querySelector('#corpo')||document.querySelector('.ieducar-main-content');
 if(!root)return;
 const search=root.querySelector('#botao_busca');
 const native=path===diary?(search?.closest('form')):root.querySelector('.tablecadastro,.tableDetalhe,.tablelistagem');
 if(!native)return;
 root.classList.add('siged-school-page','siged-diario-page');
 const head=el('section','siged-school-head');
 const copy=el('div');copy.append(el('p','siged-school-eyebrow','ACOMPANHAMENTO PEDAGÓGICO'),el('h1','',pages[path][0]),el('p','siged-school-desc',pages[path][1]));
 head.append(copy);
 if(path===diary&&search){
   const actions=el('div','siged-school-actions');
   actions.append(button('Abrir planilha',()=>{if(shown(search)&&!search.disabled)search.click()},true));
   const daily=el('a','siged-school-btn','Frequência diária');daily.href='/siged/frequencia';actions.append(daily);
   head.append(actions);
   const filter=el('div','siged-diario-context');
   const selectors=[['ano','Ano'],['ref_cod_escola','Escola'],['ref_cod_turma','Turma'],['etapa','Etapa'],['ref_cod_componente_curricular','Componente']];
   const redraw=()=>{
     filter.replaceChildren();
     for(const [id,label] of selectors){
       const field=native.querySelector('#'+id);if(!field)continue;
       const value=field.tagName==='SELECT'?field.selectedOptions[0]?.textContent:field.value;
       const chip=el('span','siged-diario-chip');chip.append(el('small','',label),el('strong','',value?.trim()||'Não selecionado'));filter.append(chip);
     }
   };
   native.addEventListener('change',redraw);
   native.addEventListener('input',redraw);
   head.append(filter);redraw();
 }
 native.parentNode.insertBefore(head,native);
}
const fieldsSelector='.nota-matricula-cc,.falta-matricula-cc,.nota-geral-etapa,.nota-recuperacao-paralela-cc,.nota-recuperacao-especifica-matricula-cc,.nota_exame-matricula-cc';
function enhance(event){
 if(path!==diary)return;
 const {table,canChange,locked,singleComponent}=event.detail||{};
 if(!(table instanceof HTMLTableElement)||!table.isConnected)return;
 if(active){active.cleanup();active=null}
 const results=table.closest('#form_resultado')||table.parentElement;
 if(!results)return;
 const header=el('section','siged-diario-toolbar');
 const title=el('div','siged-diario-toolbar-title');title.append(el('h2','','Planilha da turma'),el('p','',canChange&&!locked?'Altere os campos liberados. A gravação usa o lançamento original ao sair do campo.':'Consulta: alterações podem estar bloqueadas pelas permissões ou pelo período de lançamento.'));
 header.append(title);
 const controls=el('div','siged-school-actions');
 const status=el('p','siged-diario-status');status.setAttribute('role','status');
 const editable=()=>Array.from(table.querySelectorAll(fieldsSelector)).filter(f=>!f.disabled&&!f.readOnly&&shown(f));
 function jump(selector){
   const f=editable().find(f=>f.matches(selector));if(f){f.focus();f.scrollIntoView({block:'nearest',inline:'center'});}
 }
 const notes=button('Ir para notas',()=>jump('.nota-matricula-cc,.nota-geral-etapa'));
 const absences=button('Ir para faltas',()=>jump('.falta-matricula-cc'));
 controls.append(notes,absences);
 // Sugestão temporária, vinculada ao usuário e ao contexto. Não grava
 // automaticamente: a confirmação usa o evento original do campo do diário.
 try{
   const key='siged-attendance-transfer', stored=JSON.parse(sessionStorage.getItem(key)||'null');
   const user=document.querySelector('meta[name="siged-user"]')?.content;
   if(stored && (stored.expires<Date.now()||stored.user!==user)){sessionStorage.removeItem(key)}
   else if(stored){
     const context=id=>document.getElementById(id)?.value;
     const correct=stored.class===context('ref_cod_turma')&&stored.stage===context('etapa')&&stored.discipline===context('ref_cod_componente_curricular');
     const field=document.getElementById('falta-matricula-'+stored.registration+'-cc-'+stored.discipline);
     if(correct&&singleComponent&&canChange&&!locked&&field&&table.contains(field)&&shown(field)&&!field.disabled&&!field.readOnly&&String(field.value).trim()===''&&Number.isInteger(stored.total)&&stored.total>=0&&stored.total<=9999){
       const transfer=button('Conferir sugestão de '+stored.total+' falta(s)',()=>{
         if(String(field.value).trim()!==''||field.disabled||field.readOnly||!shown(field)||stored.expires<Date.now())return;
         if(!confirm('Confirme o total da etapa para a matrícula '+stored.registration+'. O diário aplicará suas validações originais. Continuar?'))return;
         sessionStorage.removeItem(key);transfer.remove();
         field.value=String(stored.total);field.dispatchEvent(new Event('change',{bubbles:true}));
       },true);
       controls.append(transfer);
     }else{
       const warning=el('p','','Há uma sugestão pendente. Selecione a turma, etapa e componente originais. Se já houver valor oficial, faça a conferência manual.');
       header.append(warning);
     }
   }
 }catch{/* Não interfere no diário original. */}
 const search=el('input','siged-school-searchinput');search.type='search';search.placeholder='Buscar estudante nesta planilha';search.setAttribute('aria-label','Buscar estudante na planilha');
 const filter=el('select','siged-school-searchinput');filter.setAttribute('aria-label','Filtrar lançamentos');
 [['all','Todos os registros'],['notes','Notas sem preenchimento'],['absences','Faltas sem preenchimento']].forEach(([value,label])=>{const opt=el('option','',label);opt.value=value;filter.append(opt)});
 // No modo de todos os componentes a estrutura de linhas é hierárquica;
 // não ocultar linhas individuais, para preservar os agrupamentos de áreas.
 const studentRows=singleComponent?Array.from(table.rows).filter(row=>row.cells.length>=2&&row.cells[0].tagName==='TD'&&/^\d+$/.test(row.cells[0].textContent.trim())):[];
 if(singleComponent){controls.append(search,filter)}
 header.append(controls,status);
 table.parentNode.insertBefore(header,table);
 table.classList.add('siged-diario-grid');
 if(singleComponent)table.classList.add('siged-diario-single');
 results.classList.add('siged-diario-scroll');
 function isBlank(field){return String(field.value??'').trim()===''}
 function update(){
   const candidates=Array.from(table.querySelectorAll(fieldsSelector)).filter(f=>!f.disabled&&!f.readOnly);
   const blankNotes=candidates.filter(f=>f.matches('.nota-matricula-cc,.nota-geral-etapa')&&isBlank(f)&&f.style.display!=='none'&&f.closest('td')?.style.display!=='none').length;
   const blankAbs=candidates.filter(f=>f.matches('.falta-matricula-cc')&&isBlank(f)&&f.style.display!=='none'&&f.closest('td')?.style.display!=='none').length;
   const term=norm(search.value);
   let count=0;
   for(const row of studentRows){
     const matches=!term||norm(row.cells[0].textContent+' '+row.cells[1].textContent).includes(term);
     const sel=filter.value==='notes'?'.nota-matricula-cc,.nota-geral-etapa':filter.value==='absences'?'.falta-matricula-cc':null;
     const missing=!sel||Array.from(row.querySelectorAll(sel)).some(f=>!f.disabled&&!f.readOnly&&isBlank(f)&&f.style.display!=='none');
     const keep=matches&&missing;
     row.classList.toggle('siged-diario-filtered',!keep);if(keep)count++;
   }
   const counts=canChange&&!locked?' · Notas em branco: '+blankNotes+' · Faltas em branco: '+blankAbs:' · Consulte os dados disponíveis';
   status.textContent=(singleComponent?count+' de '+studentRows.length+' registros exibidos':'Todos os componentes do estudante')+counts;
   notes.disabled=!canChange||locked||!editable().some(f=>f.matches('.nota-matricula-cc,.nota-geral-etapa'));
   absences.disabled=!canChange||locked||!editable().some(f=>f.matches('.falta-matricula-cc'));
 }
 search.addEventListener('input',update);filter.addEventListener('change',update);
 table.addEventListener('input',update);table.addEventListener('change',update);
 for(const field of table.querySelectorAll(fieldsSelector)){
   if(field.matches('input'))field.inputMode=field.matches('.falta-matricula-cc')?'numeric':'decimal';
   if(singleComponent){
     const row=field.closest('tr'),student=row?.cells[1]?.textContent.trim();
     if(student&&!field.hasAttribute('aria-label'))field.setAttribute('aria-label',(field.matches('.falta-matricula-cc')?'Faltas':field.matches('.nota-matricula-cc')?'Nota':'Avaliação')+' — '+student);
   }
 }
 const observer=new MutationObserver(()=>{if(!table.isConnected){cleanup();active=null;return}if(!table.querySelector('td')){cleanup();active=null;return}update()});
 observer.observe(table,{childList:true,subtree:true,attributes:true,attributeFilter:['disabled','readonly','style']});
 function cleanup(){observer.disconnect();table.removeEventListener('input',update);table.removeEventListener('change',update);studentRows.forEach(row=>row.classList.remove('siged-diario-filtered'));header.remove();results.classList.remove('siged-diario-scroll')}
 active={cleanup};update();
}
document.addEventListener('siged:diario-ready',enhance);
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
