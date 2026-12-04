/* SIGED Bonito - gestão escolar, 04/12/2026.
 * Camada progressiva: usa somente registros e ações já renderizados pelo servidor.
 * Não cria permissões, não altera endpoints, não grava dados diretamente.
 */
(function(){
'use strict';
const path=location.pathname.replace(/\/+$/,'');
const configs={
 '/intranet/educar_escola_lst.php':{title:'Escolas',desc:'Localize uma unidade e acesse seu cadastro.',kind:'list',entity:'escola',detail:'educar_escola_det.php',search:'nm_escola',newLabel:'Nova escola',cards:true},
 '/intranet/educar_aluno_lst.php':{title:'Alunos',desc:'Localize o estudante para consultar sua ficha ou iniciar uma matrícula.',kind:'list',entity:'aluno',detail:'educar_aluno_det.php',search:'nome_aluno',newLabel:'Novo aluno'},
 '/intranet/educar_turma_lst.php':{title:'Turmas',desc:'Organize as turmas por ano, escola, série e turno.',kind:'list',entity:'turma',detail:'educar_turma_det.php',search:'nm_turma',newLabel:'Nova turma',cards:true},
 '/intranet/educar_matricula_lst.php':{title:'Matrículas do estudante',desc:'Consulte a trajetória de matrículas e abra o registro desejado.',kind:'list',entity:'matricula',detail:'educar_matricula_det.php'},
 '/intranet/educar_matricula_turma_lst.php':{title:'Enturmação',desc:'Consulte as turmas disponíveis para esta matrícula.',kind:'list',entity:'enturmacao'},
 '/intranet/educar_aluno_det.php':{title:'Ficha do estudante',desc:'Dados cadastrais, matrículas e histórico escolar.',kind:'detail',entity:'aluno',list:'/intranet/educar_aluno_lst.php'},
 '/intranet/educar_escola_det.php':{title:'Ficha da escola',desc:'Dados da unidade e gestão do ano letivo.',kind:'detail',entity:'escola',list:'/intranet/educar_escola_lst.php'},
 '/intranet/educar_turma_det.php':{title:'Ficha da turma',desc:'Dados da turma e operações de gestão disponíveis.',kind:'detail',entity:'turma',list:'/intranet/educar_turma_lst.php'},
 '/intranet/educar_matricula_det.php':{title:'Ficha de matrícula',desc:'Acompanhe a situação e as movimentações do estudante.',kind:'detail',entity:'matricula'},
 '/intranet/educar_matricula_cad.php':{title:'Matrícula',desc:'Preencha a matrícula seguindo a ordem abaixo. As validações originais continuam ativas.',kind:'form',entity:'matricula'},
 '/intranet/educar_escola_cad.php':{title:'Cadastro de escola',desc:'Preencha os dados da unidade e confira antes de salvar.',kind:'form',entity:'escola',list:'/intranet/educar_escola_lst.php'},
 '/intranet/educar_turma_cad.php':{title:'Cadastro de turma',desc:'Configure o ano letivo, a escola e os dados da turma.',kind:'form',entity:'turma',list:'/intranet/educar_turma_lst.php'},
 '/module/Cadastro/aluno':{title:'Cadastro de estudante',desc:'Preencha a identificação, os responsáveis e as informações escolares.',kind:'form',entity:'aluno',list:'/intranet/educar_aluno_lst.php'}
};
const cfg=configs[path];if(!cfg)return;
const make=(tag,cls,txt)=>{const el=document.createElement(tag);if(cls)el.className=cls;if(txt!==undefined)el.textContent=txt;return el};
const normalize=s=>String(s||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().trim();
const label=el=>normalize(el.value||el.textContent);
const visible=el=>!!(el.getClientRects().length&&!el.disabled);
const btn=(text,fn,primary=false)=>{const b=make('button','siged-school-btn'+(primary?' siged-school-primary':''),text);b.type='button';b.addEventListener('click',fn);return b};
const hrefButton=(text,href)=>{const a=make('a','siged-school-btn',text);a.href=href;return a};
const isLocal=(a,filename)=>{try{const u=new URL(a.getAttribute('href'),location.href);return u.origin===location.origin&&u.pathname.endsWith('/'+filename)}catch{return false}};
function init(){
 const root=document.querySelector('#corpo')||document.querySelector('.ieducar-main-content');
 if(!root||root.querySelector('.siged-school-head'))return;
 // Não altera telas de erro, falta de autorização ou páginas de redirecionamento.
 const results=root.querySelector('#form_resultado');
 const details=root.querySelector('.tableDetalhe');
 const formTable=root.querySelector('.tablecadastro');
 if(cfg.kind==='list'&&!results||cfg.kind==='detail'&&!details||cfg.kind==='form'&&!formTable)return;
 root.classList.add('siged-school-page');
 const head=make('section','siged-school-head');
 const text=make('div');text.append(make('p','siged-school-eyebrow','GESTÃO ESCOLAR'),make('h1','',cfg.title),make('p','siged-school-desc',cfg.desc));
 const actions=make('div','siged-school-actions');head.append(text,actions);
 const target=cfg.kind==='list'?(Array.from(root.querySelectorAll('form')).find(f=>f!==results&&f.querySelector('#botao_busca'))||results):cfg.kind==='detail'?details:(formTable.closest('form')||formTable);
 target.parentNode.insertBefore(head,target);
 const controls=Array.from(root.querySelectorAll('input[type=button],input[type=submit],button')).filter(el=>!head.contains(el)&&visible(el));
 const findControl=names=>controls.find(el=>names.includes(label(el)));
 function mirror(control,title,primary=false){if(!control)return;actions.append(btn(title,()=>{if(control.isConnected&&visible(control))control.click()},primary))}
 if(cfg.list)actions.append(hrefButton('Voltar à listagem',cfg.list));
 if(cfg.kind==='list'){
   const create=findControl(['novo','nova escola','novo aluno','nova turma','nova matrícula']);
   mirror(create,cfg.newLabel||'Novo registro',true);
   const filter=Array.from(root.querySelectorAll('form')).find(f=>f!==results&&f.querySelector('#botao_busca'));
   if(filter){
     filter.classList.add('siged-school-filter');
     const table=filter.querySelector('.tablelistagem');
     const search=cfg.search&&filter.querySelector('[name="'+cfg.search+'"]');
     const nativeSearch=filter.querySelector('#botao_busca');
     if(search&&nativeSearch&&visible(search)){
       const bar=make('div','siged-school-searchbar');
       const input=make('input','siged-school-searchinput');input.type='search';input.placeholder=cfg.entity==='aluno'?'Nome do estudante':'Buscar por nome';input.value=search.value;input.setAttribute('aria-label',input.placeholder);
       input.addEventListener('input',()=>{search.value=input.value;search.dispatchEvent(new Event('input',{bubbles:true}))});
       search.addEventListener('change',()=>{input.value=search.value});
       const submit=()=>{search.value=input.value;search.dispatchEvent(new Event('change',{bubbles:true}));nativeSearch.click()};
       input.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();submit()}});
       bar.append(input,btn('Buscar',submit,true));
       if(table){
         table.classList.add('siged-filters-expanded');
         const advanced=btn('Ocultar filtros',()=>{const expanded=table.classList.toggle('siged-filters-expanded');table.classList.toggle('siged-filters-collapsed',!expanded);advanced.setAttribute('aria-expanded',String(expanded));advanced.textContent=expanded?'Ocultar filtros':'Filtros completos'});
         advanced.setAttribute('aria-expanded','true');bar.append(advanced);
         // Nunca ocultar filtros preenchidos ou seleções obrigatórias automaticamente.
         filter.insertBefore(bar,table);
       }
     }
   }
   const table=results.querySelector('table.tablelistagem');if(!table)return;
   table.classList.add('siged-school-results');
   const rows=Array.from(table.rows);
   const dataRows=cfg.detail?rows.filter(row=>Array.from(row.cells).some(cell=>Array.from(cell.querySelectorAll('a[href]')).some(a=>isLocal(a,cfg.detail)))):[];
   if(dataRows.length){
     const headers=rows.find(row=>row.cells.length===dataRows[0].cells.length&&Array.from(row.cells).every(c=>c.classList.contains('formdktd')));
     const names=headers?Array.from(headers.cells).map(c=>c.textContent.trim()):[];
     const columnCount=dataRows[0].cells.length;
     const actionLinks=[];
     dataRows.forEach(row=>{
       const links=Array.from(row.querySelectorAll('a[href]'));const detailLink=links.find(a=>isLocal(a,cfg.detail));if(!detailLink)return;
       const action=hrefButton(cfg.entity==='matricula'?'Abrir matrícula':'Visualizar',detailLink.href);
       action.classList.add('siged-row-action');const wrap=make('div','siged-row-action-wrap');wrap.append(action);row.cells[row.cells.length-1].append(wrap);
       if(cfg.entity==='escola'){
         const id=new URL(detailLink.href).searchParams.get('cod_escola');
         if(/^\d+$/.test(id||''))wrap.append(hrefButton('Painel da escola','/siged/escolas/'+id));
       }
       actionLinks.push({row,detailLink});
     });
     const toolbar=make('div','siged-result-toolbar');toolbar.append(make('span','',dataRows.length+' registros nesta página'));
     results.insertBefore(toolbar,table);
     if(cfg.cards&&headers&&columnCount>0){
       const cardRow=table.insertRow(dataRows[dataRows.length-1].rowIndex+1);cardRow.className='siged-card-row';cardRow.hidden=true;
       const cell=cardRow.insertCell();cell.colSpan=columnCount;
       const grid=make('div','siged-record-grid');
       actionLinks.forEach(({row,detailLink})=>{
         const values=Array.from(row.cells).map(c=>Array.from(c.childNodes).filter(n=>!(n.nodeType===1&&n.classList.contains('siged-row-action-wrap'))).map(n=>n.textContent).join(' ').trim());
         const card=make('article','siged-record-card');
         const nameIndex=cfg.entity==='turma'?1:0;card.append(make('h3','',values[nameIndex]||cfg.title));
         values.forEach((v,i)=>{if(i!==nameIndex&&v){const line=make('p');line.append(make('strong','',(names[i]||'Informação')+': '),document.createTextNode(v));card.append(line)}});
         card.append(hrefButton(cfg.entity==='escola'?'Abrir escola':'Abrir turma',detailLink.href));if(cfg.entity==='escola'){const id=new URL(detailLink.href).searchParams.get('cod_escola');if(/^\d+$/.test(id||''))card.append(hrefButton('Painel da escola','/siged/escolas/'+id))}grid.append(card);
       });cell.append(grid);
       const set=cards=>{dataRows.forEach(row=>row.hidden=cards);headers.hidden=cards;cardRow.hidden=!cards;listButton.setAttribute('aria-pressed',String(!cards));cardsButton.setAttribute('aria-pressed',String(cards))};
       const listButton=btn('Lista',()=>set(false)),cardsButton=btn('Cards',()=>set(true));toolbar.append(listButton,cardsButton);set(false);
     }
   }
 }
 if(cfg.kind==='detail'){
   details.classList.add('siged-school-detail');
   if(cfg.entity==='escola'){const id=new URLSearchParams(location.search).get('cod_escola');if(/^\d+$/.test(id||''))actions.append(hrefButton('Painel da escola','/siged/escolas/'+id));}
   mirror(findControl(['editar']),'Editar cadastro',true);
   mirror(findControl(['nova matrícula']),'Nova matrícula',true);
   mirror(findControl(['atualizar histórico']),'Histórico escolar');
   mirror(findControl(['definir ano letivo']),'Definir ano letivo');
   mirror(findControl(['enturmar','enturmações']),'Enturmar');
   mirror(findControl(['remanejar']),'Remanejar');
   // As demais operações continuam nos botões originais, incluindo confirmações.
   const bottom=controls.filter(c=>c.closest('.tableDetalhe')===details);
   if(bottom.length)actions.append(btn('Todas as ações',()=>bottom[0].scrollIntoView({block:'center',behavior:'smooth'})));
 }
 if(cfg.kind==='form'){
   formTable.classList.add('siged-school-form');
   const save=controls.find(c=>c.id==='btn_enviar'&&c.closest('form')===formTable.closest('form'));
   if(save)mirror(save,'Salvar',true);
   const steps=make('nav','siged-form-steps');steps.setAttribute('aria-label','Etapas de preenchimento');
   const findField=ids=>ids.map(id=>formTable.querySelector('[id="'+id+'"],[name="'+id+'"]')).find(el=>el&&el.type!=='hidden');
   const groups=cfg.entity==='matricula'?[['1. Identificação e ano',['ano','ano_letivo']],['2. Escola e ensino',['ref_cod_instituicao','ref_cod_escola','ref_cod_curso','ref_cod_serie']],['3. Turma',['ref_cod_turma']],['4. Data e revisão',['data_matricula','observacoes']]]:cfg.entity==='aluno'?[['1. Identificação',['nome','nm_aluno','id_federal']],['2. Responsáveis',['idpes_pai','idpes_mae','ref_idpes_responsavel','nome_pai','nome_mae']],['3. Endereço',['cep','logradouro','endereco']],['4. Revisão e salvar',['btn_enviar']]]:cfg.entity==='turma'?[['1. Ano e escola',['ano','ref_cod_escola']],['2. Turma e série',['nm_turma','ref_cod_serie']],['3. Turno e vagas',['turma_turno_id','max_aluno']],['4. Revisão e salvar',['btn_enviar']]]:[['1. Identificação',['nm_escola','ref_idpes']],['2. Localização',['cep','logradouro','endereco']],['3. Revisão e salvar',['btn_enviar']]];
   groups.forEach(([title,ids])=>{const field=findField(ids);if(field)steps.append(btn(title,()=>{const row=field.closest('tr')||field;row.scrollIntoView({block:'center',behavior:'smooth'});if(visible(field))field.focus({preventScroll:true})}))});
   if(steps.children.length)head.after(steps);
   if(cfg.entity==='matricula'&&save){
     const nativeForm=formTable.closest('form');
     const rows=Array.from(formTable.rows);
     const fields=[['ano','ref_cod_instituicao','ref_cod_escola'],['ref_cod_curso','ref_cod_serie','ref_cod_turma'],['data_matricula','observacoes','dependencia']];
     const stepRows=fields.map(ids=>new Set(ids.map(id=>findField([id])?.closest('tr')).filter(row=>row&&rows.includes(row))));
     if(stepRows.every(set=>set.size>0)){
       const stepNav=make('div','siged-form-steps'),status=make('strong','');
       let step=0;
       const labels=['1 de 3 · Ano e escola','2 de 3 · Curso, série e turma','3 de 3 · Data e observações','Revisão completa'];
       const back=btn('Anterior',()=>render(step-1));
       const advance=btn('Próximo',()=>{if(step===3)save.click();else render(step+1)},true);
       const full=btn('Mostrar formulário completo',()=>render(3));
       function render(n){
         step=Math.min(3,Math.max(0,n));
         stepRows.forEach((group,i)=>group.forEach(row=>row.classList.toggle('siged-step-hidden',step!==3&&i!==step)));
         status.textContent=labels[step];back.disabled=step===0;
         advance.textContent=step===2?'Revisar':step===3?'Salvar matrícula':'Próximo';
       }
       save.addEventListener('click',()=>render(3),true);
       nativeForm?.addEventListener('submit',()=>render(3),true);
       stepNav.append(status,back,advance,full);head.after(stepNav);steps.hidden=true;render(0);
     }
   }
   // Não ocultamos campos de cadastro: scripts legados podem exigir campos dinâmicos.
 }
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
