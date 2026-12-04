@extends('siged.shell')
@section('title','Conferir protocolo')
@section('content')
<section class="siged-panel"><h1>Conferir protocolo documental</h1><p>Consulta interna restrita às escolas autorizadas. Compare o conteúdo e o código do documento; não equivale a assinatura digital.</p><form method="get"><label>Protocolo UUID <input name="code" required maxlength="36"></label><button class="siged-school-btn siged-school-primary">Conferir</button></form>@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach<a href="{{ route('siged.office') }}">Voltar à central</a></section>
@endsection