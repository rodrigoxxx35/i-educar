@extends('siged.shell')
@section('title','Painel Educacenso')
@section('content')
<div class="siged-dash-title"><div><p class="siged-eyebrow">Censo Escolar</p><h1>Conferência do Educacenso</h1><p>Verificação preliminar de cadastros e registros da matrícula inicial.</p></div></div>
<section class="siged-panel"><form method="get" class="siged-attendance-filter"><label>Ano<input name="year" type="number" min="2000" max="2100" value="{{ $year }}" required></label><label>Escola<select name="school" required><option value="">Selecionar escola</option>@foreach($schools as $unit)<option value="{{ $unit->getKey() }}" @selected($school && $school->getKey()===$unit->getKey())>{{ $unit->name }}</option>@endforeach</select></label><button type="submit" class="siged-school-btn siged-school-primary">Conferir registros</button></form>
@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
<p>Este painel utiliza as consultas nativas do Educacenso. Não transmite dados ao INEP nem certifica conformidade com o leiaute vigente.</p>
</section>
@if($school)
<section class="siged-panel"><h2>{{ $school->name }} · {{ $year }}</h2><div class="siged-check-list">
@foreach($checks as [$title,$ok,$note])<article><strong>{{ $title }}</strong><span class="{{ $ok?'siged-attendance-success':'siged-attendance-error' }}">{{ $ok?'Identificado':'Conferir' }}</span><small>{{ $note }}</small></article>@endforeach
</div></section>
<section class="siged-panel"><h2>Orientações oficiais</h2><p>Consulte o leiaute e as instruções do ano correspondente. A segunda etapa (Situação do Aluno) exige conferência de rendimento e movimento escolar conforme os vínculos declarados ao INEP; os totais locais não substituem essa conferência.</p><p><a href="https://www.gov.br/inep/pt-br/areas-de-atuacao/pesquisas-estatisticas-e-indicadores/censo-escolar/orientacoes/matricula-inicial/migracao" target="_blank" rel="noopener noreferrer">Matrícula inicial: migração e leiautes</a> · <a href="https://www.gov.br/inep/pt-br/areas-de-atuacao/pesquisas-estatisticas-e-indicadores/censo-escolar/orientacoes/situacao-do-aluno" target="_blank" rel="noopener noreferrer">Situação do aluno: segunda etapa</a></p><a class="siged-school-btn" href="{{ route('siged.office.census',['school'=>$school->getKey(),'year'=>$year,'format'=>'csv']) }}">Baixar conferência CSV</a></section>
<section class="siged-panel"><h2>Conferência de vínculos</h2><p>Indícios para revisão, não validação oficial do INEP. Os registros de origem não são alterados.</p><ul>@foreach($audit as [$label,$count])<li>{{ $label }}: <strong>{{ $count }}</strong></li>@endforeach</ul></section>
<section class="siged-panel"><h2>Registros disponíveis</h2><div class="siged-metrics">
@foreach($records as [$number,$title,$count,$note])<a class="siged-metric" href="{{ route('educacenso.consult',['record'=>$number,'year'=>$year,'ref_cod_escola'=>$school->getKey(),'ref_cod_instituicao'=>$school->ref_cod_instituicao]) }}"><span>Registro {{ $number }} · {{ $title }}</span><strong>{{ number_format($count,0,',','.') }}</strong><small>{{ $note }}</small></a>@endforeach
</div><p>Contagens de linhas, não de pessoas distintas. Zero não comprova pendência. Revise os registros antes de gerar o arquivo.</p>
<div class="siged-school-actions">@if($canExport)<a href="{{ url('/intranet/educar_exportacao_educacenso.php') }}" class="siged-school-btn siged-school-primary">Abrir exportação nativa</a>@endif<a class="siged-school-btn" href="{{ route('siged.office') }}">Voltar à central</a></div></section>
@endif
@endsection
