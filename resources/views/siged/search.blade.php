{{-- SIGED Bonito — busca integrada, 04/12/2026 --}}
@extends('siged.shell')
@section('title', 'Busca integrada')
@section('content')
<div class="siged-dash-title"><div><p class="siged-eyebrow">Gestão escolar</p><h1>Busca integrada</h1><p>Localize registros disponíveis para seu perfil.</p></div></div>
<section class="siged-panel">
    <form method="post" action="{{ route('siged.search.submit') }}" class="siged-search-form">
        @csrf
        <label for="siged-query">Nome, código, CPF ou número da matrícula</label>
        <div class="siged-school-searchbar"><input class="siged-school-searchinput" id="siged-query" name="q" type="search" required minlength="2" maxlength="100" value="{{ old('q', $term) }}" autocomplete="off"><button class="siged-school-btn siged-school-primary" type="submit">Buscar</button></div>
    </form>
    @foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
    <p>Até 20 registros por categoria. O CPF não é exibido nos resultados.</p>
</section>
@if($searched)
    @foreach($results as $category => $items)
        <section class="siged-panel"><h2>{{ $category }}</h2>
            <div class="siged-shortcuts">
                @forelse($items as $item)
                    <a class="siged-shortcut" href="{{ $item['url'] }}"><span><strong>{{ $item['name'] }}</strong><small>Código {{ $item['code'] }}</small></span><i class="fa fa-angle-right" aria-hidden="true"></i></a>
                @empty<p>Nenhum registro encontrado.</p>@endforelse
            </div>
        </section>
    @endforeach
@endif
@endsection
