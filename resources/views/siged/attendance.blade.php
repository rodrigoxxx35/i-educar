{{-- SIGED: chamada por aula --}}
@extends('siged.shell')
@section('title', 'Frequência diária')
@section('content')
<div class="siged-dash-title"><div><p class="siged-eyebrow">Gestão pedagógica</p><h1>Frequência diária</h1><p>Registre presença, ausência ou ausência justificada por aula.</p></div></div>
<section class="siged-panel">
<p>Registro auxiliar de chamada. Não altera o total de faltas do boletim. Disponível para turmas do ano corrente, inclusive multisseriadas, e matrículas de dependência quando o componente estiver vinculado à matrícula e à etapa.</p>
@if(session('attendance_saved'))<p role="status" class="siged-attendance-success">{{ session('attendance_saved') }}</p>@endif
@foreach($errors->all() as $error)<p role="alert" class="siged-attendance-error">{{ $error }}</p>@endforeach
<form method="get" action="{{ route('siged.attendance') }}" class="siged-attendance-filter">
    <label>Data<input type="date" name="date" value="{{ $data['date'] }}" max="{{ $today }}" min="{{ substr($today, 0, 4) }}-01-01" required></label>
    <label>Turma<select name="class_id"><option value="">Selecionar turma</option>
    @foreach($classes as $item)<option value="{{ $item->getKey() }}" @selected((int)($data['class_id'] ?? 0)===(int)$item->getKey())>{{ $item->school->name }} · {{ $item->nm_turma }}</option>@endforeach
    </select></label>
    <button type="submit" class="siged-school-btn siged-school-primary">Selecionar turma e data</button>
</form>
@if($class)
<form method="get" action="{{ route('siged.attendance') }}" class="siged-attendance-filter">
<input type="hidden" name="date" value="{{ $data['date'] }}"><input type="hidden" name="class_id" value="{{ $class->getKey() }}">
<label>Componente curricular<select name="discipline_id" required><option value="">Selecionar componente</option>
@foreach($disciplines as $discipline)<option value="{{ $discipline->getKey() }}" @selected((int)($data['discipline_id'] ?? 0)===(int)$discipline->getKey())>{{ $discipline->nome }}</option>@endforeach
</select></label>
<label>Número da aula<input type="number" name="lesson" min="1" max="20" value="{{ $data['lesson'] }}" required></label>
<button class="siged-school-btn siged-school-primary" type="submit">Abrir chamada</button>
</form>
@endif
</section>
@if($class && !empty($data['discipline_id']))
<section class="siged-panel">
<h2>{{ $class->nm_turma }} · Aula {{ $data['lesson'] }}</h2>
<p>{{ implode('/', array_reverse(explode('-', $data['date']))) }} · {{ $roster->count() }} estudantes elegíveis</p>
@if(!$canWrite)<p class="siged-attendance-error" role="status">Somente consulta: verifique as permissões, o calendário e o período de lançamento.</p>@endif
@if($roster->isNotEmpty())
<form method="post" action="{{ route('siged.attendance.store') }}" id="siged-attendance-form">
@csrf
@foreach(['class_id','discipline_id','date','lesson'] as $field)<input type="hidden" name="{{ $field }}" value="{{ $data[$field] }}">@endforeach
<input type="hidden" name="revision" value="{{ $revision }}">
<div class="siged-attendance-summary" aria-live="polite"><span>Presentes: <strong data-count="present">0</strong></span><span>Ausentes: <strong data-count="absent">0</strong></span><span>Justificadas: <strong data-count="justified">0</strong></span><span>Pendentes: <strong data-count="pending">{{ $roster->count() }}</strong></span></div>
@if($canWrite)<div class="siged-school-actions"><button type="button" class="siged-school-btn" id="siged-present-pending">Marcar pendentes como presentes</button></div>@endif
<div class="siged-attendance-list">
@foreach($roster as $entry)
@php($saved = $records->get($entry->getKey())?->status)
@php($chosen = old('attendance.'.$entry->getKey(), $saved))
<fieldset class="siged-attendance-student" @disabled(!$canWrite)>
<legend>{{ $entry->registration->student->person?->nome ?? 'Estudante' }} @if($entry->registration->dependencia)<small>· Dependência</small>@endif</legend>
<div class="siged-attendance-options">
@foreach(['present' => 'Presente','absent' => 'Ausente','justified' => 'Justificada'] as $value => $label)
<label class="siged-attendance-option"><input type="radio" name="attendance[{{ $entry->getKey() }}]" value="{{ $value }}" @checked($chosen === $value) @if($canWrite) required @endif><span>{{ $label }}</span></label>
@endforeach
</div>
</fieldset>
@endforeach
</div>
@if($canWrite)<button type="submit" class="siged-school-btn siged-school-primary" id="siged-save-attendance">Salvar chamada</button>@endif
</form>
@else<p>Nenhuma enturmação ativa e elegível para a data selecionada.</p>@endif
@if($records->keys()->diff($roster->pluck('id'))->isNotEmpty())<p>Existem registros históricos de alunos que não fazem mais parte da lista ativa. Esses registros foram preservados.</p>@endif
</section>
@endif
@if(!empty($reconciliation))
<section class="siged-panel">
<h2>Consolidação para conferência · Etapa {{ $reconciliation['stage'] }}</h2>
<p>Totais das chamadas registradas neste componente e turma durante a etapa, até hoje. Ausências justificadas são apresentadas separadamente: a justificativa não equivale automaticamente a presença ou abono.</p>
<p>Compare com os valores oficiais antes de lançar. Não some automaticamente o total da chamada ao boletim: os lançamentos anteriores podem incluir as mesmas aulas. Para frequência geral, confira todos os componentes e dias letivos conforme a regra da rede.</p>
<div class="siged-attendance-reconcile">
<table><thead><tr><th>Estudante</th><th>Aulas registradas</th><th>Presenças</th><th>Ausências</th><th>Justificadas</th><th>Faltas oficiais da etapa</th><th>Regra</th><th>Transferência assistida</th></tr></thead><tbody>
@foreach($reconciliation['rows'] as $row)
<tr><td>{{ $row['name'] }}</td><td>{{ $row['recorded'] }}</td><td>{{ $row['present'] }}</td><td>{{ $row['absent'] }}</td><td>{{ $row['justified'] }}</td><td>{{ $row['official'] ?? 'Sem total confirmado' }}</td><td>{{ $row['type'] === 2 ? 'Por componente' : ($row['type'] === 1 ? 'Geral' : 'Não identificada') }}</td><td>@if($canWrite && $row['type'] === 2 && $row['official'] === null && $row['recorded'] > 0 && $row['justified'] === 0 && $row['absent'] <= 9999)<button class="siged-school-btn" type="button" data-siged-transfer="{{ json_encode(['user'=>(string) $user->getKey(),'class'=>(string) $class->getKey(),'discipline'=>(string) $data['discipline_id'],'stage'=>(string) $reconciliation['stage'],'registration'=>(string) $row['id'],'total'=>(int) $row['absent']]) }}">Preparar lançamento de {{ $row['absent'] }} falta(s)</button>@else Conferência manual @endif</td></tr>
@endforeach
</tbody></table>
</div>
<p>A transferência assistida só prepara sugestões de faltas por componente sem total oficial identificado e sem justificativas. Abra a turma, etapa e componente correspondentes no diário, confira o estudante e confirme o lançamento. Nenhum valor existente é substituído. Somente enturmações elegíveis na data selecionada. Registros históricos permanecem preservados e não são automaticamente transferidos para outra turma.</p>
@if($canWrite)<a class="siged-school-btn siged-school-primary" href="{{ url('/module/Avaliacao/diario') }}">Conferir e lançar no diário oficial</a>@endif
</section>
@endif
@endsection
@push('siged-extra-scripts')
<script src="{{ Asset::get('js/siged-attendance.js') }}" defer></script>
@endpush
