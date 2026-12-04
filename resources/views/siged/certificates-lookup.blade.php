@extends('siged.shell')
@section('title','Arquivo de protocolos')
@section('content')
<section class="siged-panel"><h1>Arquivo de protocolos documentais</h1><p>Consulta interna restrita às escolas autorizadas. A conferência não equivale a assinatura digital.</p>
<form method="get" class="siged-attendance-filter"><label>Protocolo UUID<input name="code" required maxlength="36"></label><button class="siged-school-btn siged-school-primary">Conferir código</button></form>
<form method="get" class="siged-attendance-filter">
<label>Escola<select name="school"><option value="">Todas autorizadas</option>@foreach($schools as $s)<option value="{{ $s->getKey() }}" @selected((int)$school===(int)$s->getKey())>{{ $s->name }}</option>@endforeach</select></label>
<label>Tipo<select name="type"><option value="">Todos</option>@foreach($types as $key=>$label)<option value="{{ $key }}" @selected($type===$key)>{{ $label }}</option>@endforeach</select></label>
<label>Situação<select name="status"><option value="">Todas</option><option value="active" @selected($status==='active')>Ativo</option><option value="revoked" @selected($status==='revoked')>Cancelado</option></select></label>
<button class="siged-school-btn">Filtrar</button></form>
@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach<a href="{{ route('siged.office') }}">Voltar à central</a></section>
<section class="siged-panel"><div class="siged-attendance-reconcile"><table><thead><tr><th>Protocolo</th><th>Escola</th><th>Tipo</th><th>Registro</th><th>Situação</th></tr></thead><tbody>
@forelse($rows as $row)<tr><td><a href="{{ route('siged.certificates.verify',['code'=>$row->code]) }}">{{ $row->code }}</a></td><td>{{ $schools->find($row->school_id)?->name }}</td><td>{{ $types[$row->document_type] }}</td><td>{{ \Illuminate\Support\Carbon::parse($row->created_at)->timezone('America/Bahia')->format('d/m/Y H:i') }}</td><td>{{ $row->revoked_at?'Cancelado':'Ativo' }}</td></tr>@empty<tr><td colspan="5">Nenhum protocolo localizado.</td></tr>@endforelse
</tbody></table></div>{{ $rows->links() }}</section>
@endsection