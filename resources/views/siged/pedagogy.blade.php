{{-- SIGED — avaliações, planejamento e acompanhamento individual --}}
@extends('siged.shell')
@section('title', $mode === 'planning' ? 'Planejamento pedagógico' : ($mode === 'report' ? 'Acompanhamento individual' : 'Avaliações e médias'))
@section('content')
<div class="siged-dash-title"><div><p class="siged-eyebrow">Gestão pedagógica</p><h1>@yield('title')</h1><p>Consulte turmas e componentes autorizados.</p></div></div>
<section class="siged-panel siged-no-print">
<div class="siged-school-actions"><a class="siged-school-btn" href="{{ route('siged.evaluations') }}">Avaliações e médias</a><a class="siged-school-btn" href="{{ route('siged.planning') }}">Planejamento</a><a class="siged-school-btn" href="{{ route('siged.report') }}">Acompanhamento</a><a class="siged-school-btn" href="{{ url('/module/Avaliacao/diario') }}">Diário oficial</a></div>
@foreach($errors->all() as $error)<p role="alert" class="siged-attendance-error">{{ $error }}</p>@endforeach
@if(session('pedagogy_saved'))<p role="status" class="siged-attendance-success">{{ session('pedagogy_saved') }}</p>@endif
<form method="get" class="siged-attendance-filter">
<label>Data de referência<input type="date" name="date" required value="{{ $data['date'] }}" min="{{ substr($today,0,4) }}-01-01" max="{{ $mode === 'planning' ? substr($today,0,4).'-12-31' : $today }}"></label>
<label>Turma<select name="class_id" required><option value="">Escolha</option>@foreach($classes as $item)<option value="{{ $item->getKey() }}" @selected((int)($data['class_id'] ?? 0)===(int)$item->getKey())>{{ $item->school->name }} · {{ $item->nm_turma }}</option>@endforeach</select></label>
<button class="siged-school-btn siged-school-primary" type="submit">Selecionar</button>
</form>
@if($class)
<form method="get" class="siged-attendance-filter"><input type="hidden" name="class_id" value="{{ $class->getKey() }}"><input type="hidden" name="date" value="{{ $data['date'] }}">
<label>Componente<select name="discipline_id" required><option value="">Escolha</option>@foreach($disciplines as $item)<option value="{{ $item->getKey() }}" @selected((int)($data['discipline_id'] ?? 0)===(int)$item->getKey())>{{ $item->nome }}</option>@endforeach</select></label>
@if($mode === 'planning')<label>Aula<input type="number" name="lesson" min="1" max="20" value="{{ $data['lesson'] }}" required></label>@endif
<button class="siged-school-btn siged-school-primary" type="submit">Abrir</button></form>
@endif
</section>
@if($class && $discipline)
<section class="siged-panel">
<h2>{{ $class->nm_turma }} · {{ $discipline->nome }}</h2>
<p>{{ $class->school->name }} · {{ implode('/',array_reverse(explode('-',$data['date']))) }} · Etapa {{ $stage?->sequencial ?? 'não configurada' }}</p>
@if($mode === 'planning')
<p>Plano de aula {{ $data['lesson'] }}. Os códigos são conferidos em um catálogo nacional versionado (BNCC 2018 e Computação 2022). A adequação à turma e ao currículo municipal continua sob responsabilidade pedagógica.</p>
@if($plans->isNotEmpty())<div class="siged-school-actions siged-no-print">@foreach($plans as $item)<a class="siged-school-btn" href="{{ route('siged.planning', ['class_id'=>$class->getKey(),'discipline_id'=>$discipline->getKey(),'date'=>$data['date'],'lesson'=>$item->lesson_number]) }}">Aula {{ $item->lesson_number }} · {{ $item->title }}</a>@endforeach</div>@endif
@if(!$canPlan)<p class="siged-attendance-error">Somente consulta: confira o calendário, o ano letivo e suas permissões.</p>@endif
<form method="post" action="{{ route('siged.planning.store') }}" class="siged-plan-form">
@csrf
@foreach(['class_id','discipline_id','date','lesson'] as $field)<input type="hidden" name="{{ $field }}" value="{{ $data[$field] }}">@endforeach
<input type="hidden" name="revision" value="{{ $revision }}">
<fieldset @disabled(!$canPlan)>
<label>Título<input name="title" required maxlength="200" value="{{ old('title',$plan->title ?? '') }}"></label>
<div class="siged-no-print"><label>Localizar código no catálogo<input id="siged-bncc-find" list="siged-bncc-catalog" placeholder="EF06MA01" autocomplete="off"></label><datalist id="siged-bncc-catalog">@foreach($bnccCatalog as $code)<option value="{{ $code }}"></option>@endforeach</datalist><button type="button" class="siged-school-btn" id="siged-bncc-add">Adicionar habilidade</button><small><a href="https://downloadbncc.mec.gov.br/" target="_blank" rel="noopener">Consultar descrição oficial no MEC</a></small></div>
<label>Habilidades BNCC (códigos separados por vírgulas)<input id="siged-bncc-codes" name="bncc_codes" maxlength="1000" value="{{ old('bncc_codes',$plan->bncc_codes ?? '') }}" placeholder="EF06MA01"></label>
@foreach(['objectives'=>'Objetivos de aprendizagem','content'=>'Conteúdo','methodology'=>'Metodologia','resources'=>'Recursos','assessment'=>'Avaliação da aprendizagem'] as $field=>$label)
<label>{{ $label }}<textarea name="{{ $field }}" rows="3" maxlength="{{ $field==='content'?10000:5000 }}" @if(in_array($field,['objectives','content'])) required @endif>{{ old($field,$plan?->{$field} ?? '') }}</textarea></label>
@endforeach
<label>Situação<select name="status">@foreach(['draft'=>'Rascunho','planned'=>'Planejada','completed'=>'Realizada'] as $value=>$label)<option value="{{ $value }}" @selected(old('status',$plan->status ?? 'draft')===$value)>{{ $label }}</option>@endforeach</select></label>
@if($canPlan)<button class="siged-school-btn siged-school-primary siged-no-print" type="submit">Salvar planejamento</button>@endif
</fieldset>
</form>
@else
<p>Valores oficiais já gravados na etapa selecionada. Campos vazios não significam zero. Médias e recuperação seguem as regras existentes; a consulta não altera notas, faltas ou promoção.</p>
@if($mode === 'report' && empty($data['student']))
<div class="siged-record-grid">@forelse($rows as $row)<a class="siged-record-card" href="{{ route('siged.report',['class_id'=>$class->getKey(),'discipline_id'=>$discipline->getKey(),'date'=>$data['date'],'student'=>$row['id']]) }}"><strong>{{ $row['name'] }}</strong><p>Abrir acompanhamento individual</p></a>@empty<p>Nenhum estudante elegível.</p>@endforelse</div>
@else
@if($mode === 'report')<h3>Acompanhamento individual por componente · não substitui o boletim oficial</h3><button type="button" class="siged-school-btn siged-no-print" id="siged-print">Imprimir acompanhamento</button>@endif
<div class="siged-attendance-reconcile"><table><thead><tr><th>Estudante</th><th>Nota original</th><th>Nota registrada</th><th>Recuperação</th><th>Exame (Rc)</th><th>Média da etapa</th><th>Faltas oficiais</th><th>Ausências na chamada</th><th>Justificadas</th></tr></thead><tbody>
@forelse($rows as $row)
<tr><td>{{ $row['name'] }} @if($row['dependency'])<small>· Dependência</small>@endif @if($row['general'])<small>· Nota geral</small>@endif @if($mode === 'evaluations')<div class="siged-no-print"><a href="{{ route('siged.report',['class_id'=>$class->getKey(),'discipline_id'=>$discipline->getKey(),'date'=>$data['date'],'student'=>$row['id']]) }}">Acompanhamento</a></div>@endif</td>
@foreach(['original','note','recovery','exam','average','absences','daily_absences','justified'] as $field)<td>{{ $row[$field] ?? '—' }} @if($field==='absences' && $row['absence_type']===1)<small>geral</small>@endif</td>@endforeach</tr>
@empty<tr><td colspan="9">Nenhum estudante elegível para a etapa e componente.</td></tr>@endforelse
</tbody></table></div>
@endif
@if($mode === 'report' && !empty($data['student']))
<div class="siged-no-print siged-school-actions"><a class="siged-school-btn" href="{{ route('siged.report', ['class_id'=>$class->getKey(),'discipline_id'=>$discipline->getKey(),'date'=>$data['date'],'student'=>$data['student'],'annual'=>1]) }}">Boletim anual de consulta</a></div>
@if(!empty($data['annual']))
<h2>Boletim anual de consulta · {{ substr($data['date'],0,4) }}</h2>
<p>{{ $rows[0]['name'] ?? '' }} · Matrícula {{ $data['student'] }} · Situação oficial: {{ $annualStatus }}</p>
<p>Etapas até a data de referência, componentes permitidos e enturmações ativas. Notas gerais e faltas gerais podem aparecer repetidas como referência; não devem ser somadas. Não é documento oficial de certificação.</p>
<div class="siged-attendance-reconcile"><table><thead><tr><th>Etapa</th><th>Componente</th><th>Nota</th><th>Recuperação</th><th>Exame</th><th>Média</th><th>Faltas oficiais</th></tr></thead><tbody>
@forelse($annualRows as $item)<tr><td>{{ $item['stage'] }}</td><td>{{ $item['discipline'] }}</td><td>{{ $item['note'] ?? '—' }} @if($item['general'])<small>geral</small>@endif</td><td>{{ $item['recovery'] ?? '—' }}</td><td>{{ $item['exam'] ?? '—' }}</td><td>{{ $item['average'] ?? '—' }}</td><td>{{ $item['absences'] ?? '—' }} @if($item['absence_type']===1)<small>geral</small>@endif</td></tr>
@empty<tr><td colspan="7">Nenhum registro elegível para consulta.</td></tr>@endforelse
</tbody></table></div>
@endif
@endif
<div class="siged-school-actions siged-no-print"><a class="siged-school-btn siged-school-primary" href="{{ url('/module/Avaliacao/diario') }}">Lançar notas, recuperação e faltas no diário</a><a class="siged-school-btn" href="{{ route('siged.attendance',['class_id'=>$class->getKey(),'discipline_id'=>$discipline->getKey(),'date'=>$data['date']]) }}">Conferir chamada diária</a></div>
@endif
</section>
@endif
@endsection
@push('siged-extra-scripts')
<script src="{{ Asset::get('js/siged-pedagogy.js') }}" defer></script>
@endpush
