@extends('siged.shell')
@section('title','Relatório por escola')
@section('content')
<div class="siged-dash-title"><div><p class="siged-eyebrow">Gestão escolar</p><h1>Relatório por escola</h1><p>Indicadores agregados · Ano {{ $year }}</p></div></div>
<section class="siged-panel siged-no-print">
<form method="get" class="siged-attendance-filter"><label>Ano letivo<input name="year" type="number" min="2000" max="2100" value="{{ $year }}" required></label><label>Escola<select name="school"><option value="">Todas as escolas autorizadas</option>@foreach($schools as $unit)<option value="{{ $unit->getKey() }}" @selected((int)$chosen===(int)$unit->getKey())>{{ $unit->name }}</option>@endforeach</select></label><button type="submit" class="siged-school-btn siged-school-primary">Consultar</button></form>
@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
<div class="siged-school-actions"><a class="siged-school-btn" href="{{ route('siged.office.reports',['year'=>$year,'school'=>$chosen,'format'=>'csv']) }}">Baixar CSV</a><button class="siged-school-btn" id="siged-print" type="button">Imprimir relatório</button><a class="siged-school-btn" href="{{ route('siged.office') }}">Voltar à central</a></div>
</section>
<section class="siged-panel"><h2>Consolidado · {{ $year }}</h2><p>Registros não excluídos e últimas matrículas do ano. Alunos distintos são contados por escola; não some essa coluna para obter o total único da rede. As situações incluem matrículas regulares e de dependência. As categorias são mutuamente exclusivas; situações não reconhecidas aparecem em Outras situações. Transferências e abandono são contados apenas entre os registros abrangidos por este filtro. Os indicadores administrativos não equivalem aos resultados oficiais do Censo Escolar.</p>
<div class="siged-attendance-reconcile"><table><thead><tr>@foreach($columns as $label)<th>{{ $label }}</th>@endforeach</tr></thead><tbody>
@forelse($rows as $row)<tr>@foreach($columns as $key=>$label)<td>{{ $key==='school' ? $row[$key] : number_format($row[$key],0,',','.') }}</td>@endforeach</tr>
@empty<tr><td colspan="{{ count($columns) }}">Nenhuma escola disponível.</td></tr>@endforelse
</tbody></table></div><small>Gerado em {{ now('America/Bahia')->format('d/m/Y H:i') }} · Relatório administrativo de consulta.</small>
</section>
@endsection
@push('siged-extra-scripts')
<script src="{{ Asset::get('js/siged-pedagogy.js') }}" defer></script>
@endpush
