{{-- SIGED Bonito — painel escolar, 04/12/2026 --}}
@extends('siged.shell')
@section('title', 'Painel da escola')
@section('content')
<div class="siged-dash-title"><div><p class="siged-eyebrow">Escola · {{ $unit->getKey() }}</p><h1>{{ $unit->name ?? 'Escola' }}</h1><p>Indicadores e gestão da unidade.</p></div><span class="siged-year">Ano {{ $year }}</span></div>
<div class="siged-scope">Indicadores conforme seu acesso · registros não excluídos</div>
<section class="siged-metrics">
@foreach($metrics as $metric)<div class="siged-metric"><span>{{ $metric[0] }}</span><strong>{{ number_format($metric[1], 0, ',', '.') }}</strong></div>@endforeach
</section>
<section class="siged-panel"><h2>Ações da unidade</h2><div class="siged-quick-actions"><a class="siged-school-btn siged-school-primary" href="{{ url('/intranet/educar_escola_det.php') }}?cod_escola={{ $unit->getKey() }}">Ficha e configuração</a>
@foreach($links as $link)<a class="siged-school-btn" href="{{ $link[1] }}">{{ $link[0] }}</a>@endforeach
<a class="siged-school-btn" href="{{ url('/intranet/educar_escola_lst.php') }}">Todas as escolas</a></div></section>
@if($classes->isNotEmpty())
<section class="siged-panel"><h2>Ocupação das turmas</h2><p>Até 100 turmas do ano. A contagem exclui matrículas de dependência, conforme a regra original.</p><div class="siged-record-grid">
@foreach($classes as $class)<article class="siged-record-card"><h3>{{ $class['name'] }}</h3><p>{{ $class['enrolled'] }} / {{ $class['capacity'] }} enturmados</p><p>{{ max(0, $class['capacity'] - $class['enrolled']) }} vagas disponíveis</p><a class="siged-school-btn" href="{{ url('/intranet/educar_turma_det.php') }}?cod_turma={{ $class['id'] }}">Abrir turma</a></article>@endforeach
</div></section>
@endif
@endsection
