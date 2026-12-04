@extends('siged.shell')
@section('title','Declaração de matrícula')
@section('content')
<div class="siged-dash-title"><div><p class="siged-eyebrow">Secretaria escolar</p><h1>Declaração de matrícula</h1><p>Minuta para conferência e assinatura pela unidade escolar.</p></div></div>
<section class="siged-panel">
<form method="get" class="siged-attendance-filter">
<label>Escola<select name="school" required><option value="">Selecione</option>@foreach($schools as $unit)<option value="{{ $unit->getKey() }}" @selected((int)$school===(int)$unit->getKey())>{{ $unit->name }}</option>@endforeach</select></label>
<label>Número da matrícula (opcional)<input type="number" min="1" max="2147483647" name="registration" value="{{ $registration }}"></label>
<button class="siged-school-btn siged-school-primary" type="submit">Consultar</button>
</form>
@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
<p>Somente matrículas regulares, ativas, em andamento e do ano letivo corrente. Não comprova frequência nem conclusão de curso.</p>
<a class="siged-school-btn" href="{{ route('siged.office') }}">Voltar à central</a>
</section>
@if($rows !== null)
<section class="siged-panel"><div class="siged-attendance-reconcile"><table><thead><tr><th>Matrícula</th><th>Estudante</th><th>Série</th><th>Documento</th></tr></thead><tbody>
@forelse($rows as $row)<tr><td>{{ $row->getKey() }}</td><td>{{ $row->student?->person?->name }}</td><td>{{ $row->grade?->name }}</td><td><a class="siged-school-btn" href="{{ route('siged.documents.enrollment.show',['registration'=>$row->getKey()]) }}">Abrir minuta</a></td></tr>
@empty<tr><td colspan="4">Nenhuma matrícula elegível.</td></tr>@endforelse
</tbody></table></div>{{ $rows->links() }}</section>
@endif
@endsection
