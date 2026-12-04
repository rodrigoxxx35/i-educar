@extends('siged.shell')
@section('title','Documentação escolar')
@section('content')
<section class="siged-panel"><h1>Documentação escolar — {{ ucfirst($type) }}</h1><p>Consulta dos registros existentes; minutas sujeitas à assinatura.</p>
<form method="get" class="siged-attendance-filter">
<label>Escola<select name="school" required><option value="">Selecione</option>@foreach($schools as $unit)<option value="{{ $unit->getKey() }}" @selected((int)$school===(int)$unit->getKey())>{{ $unit->name }}</option>@endforeach</select></label>
<label>Ano da matrícula<input type="number" name="year" min="2000" max="2100" value="{{ $year }}" required></label>
<label>Número da matrícula<input type="number" name="registration" min="1" max="2147483647" value="{{ $registration }}"></label>
<button class="siged-school-btn siged-school-primary">Consultar</button></form>
@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
<a href="{{ route('siged.office') }}">Voltar à central</a></section>
@if($rows !== null)<section class="siged-panel"><div class="siged-attendance-reconcile"><table><thead><tr><th>Matrícula</th><th>Estudante</th><th>Etapa</th><th>Documento</th></tr></thead><tbody>
@forelse($rows as $row)<tr><td>{{ $row->getKey() }}</td><td>{{ $row->student?->person?->name }}</td><td>{{ $row->grade?->name }}</td><td><a href="{{ route('siged.certificates.preview',['type'=>$type,'registration'=>$row->getKey()]) }}">Conferir minuta</a></td></tr>
@empty<tr><td colspan="4">Nenhum registro elegível.</td></tr>@endforelse</tbody></table></div>{{ $rows->links() }}</section>@endif
@endsection
