@extends('siged.shell')
@section('title','Documentos e relatórios')
@section('content')
<div class="siged-dash-title"><div><p class="siged-eyebrow">Secretaria escolar</p><h1>Central de documentos e relatórios</h1><p>Localize as ferramentas autorizadas, sem sair do sistema.</p></div></div>
<section class="siged-panel"><h2>Documentação escolar</h2><div class="siged-shortcuts">
@forelse($documents as $item)<a class="siged-shortcut" href="{{ $item['url'] }}"><span><strong>{{ $item['title'] }}</strong><small>{{ $item['description'] }}</small></span><i class="fa fa-angle-right" aria-hidden="true"></i></a>
@empty<p>Não há ferramentas de documentação liberadas para seu perfil.</p>@endforelse
</div></section>
<section class="siged-panel"><h2>Gestão e conferência</h2><div class="siged-shortcuts">
@if($reports)<a class="siged-shortcut" href="{{ route('siged.office.reports') }}"><span><strong>Relatório por escola</strong><small>Indicadores e exportação CSV conforme as permissões.</small></span><i class="fa fa-angle-right"></i></a>@endif
@if($census)<a class="siged-shortcut" href="{{ route('siged.office.census') }}"><span><strong>Painel Educacenso</strong><small>Conferência preliminar e acesso à consulta nativa.</small></span><i class="fa fa-angle-right"></i></a>@endif
</div></section>
@endsection
