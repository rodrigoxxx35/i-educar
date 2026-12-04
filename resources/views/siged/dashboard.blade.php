{{-- SIGED Bonito — painel de gestão, 04/12/2026 --}}
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Painel | SIGED Bonito</title>
    <link rel="icon" href="{{ Asset::get('svg/siged.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ Asset::get('intranet/styles/font-awesome.css') }}">
    <link rel="stylesheet" href="{{ Asset::get('css/siged.css') }}">
</head>
<body class="siged-dashboard">
    <a class="siged-skip" href="#painel-conteudo">Ir para o conteúdo</a>
    <div class="siged-shell">
        <aside class="siged-dash-sidebar" id="siged-sidebar" aria-label="Menu de navegação">
            <a href="{{ route('siged.dashboard') }}" class="siged-dash-brand"><img src="{{ Asset::get('svg/siged.svg') }}" alt="" width="42" height="42"><span><strong>SIGED Bonito</strong><small>Gestão educacional</small></span></a>
            @include('siged.navigation', ['items' => $menu, 'menuLevel' => 0])
        </aside>
        <div class="siged-dash-body">
            <header class="siged-dash-header">
                <button type="button" class="siged-mobile-menu" aria-controls="siged-sidebar" aria-expanded="false"><i class="fa fa-bars" aria-hidden="true"></i> Menu</button>
                <div><strong>Secretaria Municipal de Educação</strong><small>Bonito · Bahia</small></div>
                <div class="siged-profile"><i class="fa fa-user-circle" aria-hidden="true"></i><span><strong>{{ $user->name }}</strong><small>{{ $user->role }}</small></span><a href="{{ Asset::get('intranet/logof.php') }}">Sair</a></div>
            </header>
            <main id="painel-conteudo" class="siged-dash-content">
                <div class="siged-dash-title"><div><p class="siged-eyebrow">Gestão educacional</p><h1>Visão geral</h1><p>Consulte os indicadores e acesse suas atividades.</p></div><span class="siged-year">Ano de referência: {{ $year }}</span></div>
                <div class="siged-scope"><i class="fa fa-shield" aria-hidden="true"></i> {{ $scope }} · Indicadores conforme seu acesso</div>
                @if(count($metrics))
                    <section class="siged-metrics" aria-label="Indicadores reais">
                        @foreach($metrics as $metric)
                            <a class="siged-metric" href="{{ $metric[4] }}"><span><i class="fa {{ $metric[3] }}" aria-hidden="true"></i> {{ $metric[0] }}</span><strong>{{ number_format($metric[1], 0, ',', '.') }}</strong><small>{{ $metric[2] }}</small></a>
                        @endforeach
                    </section>
                @endif
                @if($create->isNotEmpty())
                    <section class="siged-panel"><h2>Ações rápidas</h2><div class="siged-quick-actions">
                        @foreach($create as $action)
                            <a href="{{ $action[1] }}" class="siged-primary-action"><i class="fa {{ $action[5] }}" aria-hidden="true"></i> {{ $action[0] }} <i class="fa fa-plus" aria-hidden="true"></i></a>
                        @endforeach
                    </div></section>
                @endif
                @if($user->can('view', 642))
                    <section class="siged-panel"><h2>Gestão pedagógica</h2><div class="siged-quick-actions"><a class="siged-primary-action" href="{{ route('siged.attendance') }}">Abrir frequência diária</a><a class="siged-primary-action" href="{{ route('siged.evaluations') }}">Avaliações e médias</a><a class="siged-primary-action" href="{{ route('siged.planning') }}">Planejamento</a><a class="siged-primary-action" href="{{ route('siged.report') }}">Acompanhamento individual</a></div></section>
                @endif
                @if(auth()->user() && (auth()->user()->can('view', 578) || auth()->user()->can('view', 642) || auth()->user()->can('view', 999613) || auth()->user()->can('view', 847) || \App\Http\Controllers\SigedOfficeController::canReports(auth()->user())))
                    <section class="siged-panel"><h2>Secretaria escolar</h2><div class="siged-quick-actions"><a class="siged-primary-action" href="{{ route('siged.office') }}">Documentos e relatórios</a>@if(\App\Http\Controllers\SigedOfficeController::canReports($user))<a class="siged-primary-action" href="{{ route('siged.office.reports') }}">Relatório por escola</a>@endif @if(!$user->isLibrary() && $user->can('view',847))<a class="siged-primary-action" href="{{ route('siged.office.census') }}">Educacenso</a>@endif</div></section>
                @endif
                <section class="siged-panel"><h2>Áreas de trabalho</h2><p>Entre diretamente nas funcionalidades liberadas para seu perfil.</p>
                    <div class="siged-shortcuts">
                        @forelse($shortcuts as $item)
                            <a href="{{ $item[1] }}" class="siged-shortcut"><span class="siged-shortcut-icon"><i class="fa {{ $item[3] }}" aria-hidden="true"></i></span><span><strong>{{ $item[0] }}</strong><small>{{ $item[4] }}</small></span><i class="fa fa-angle-right" aria-hidden="true"></i></a>
                        @empty
                            <p>Use o menu lateral para consultar as opções disponíveis.</p>
                        @endforelse
                    </div>
                </section>
                <footer class="siged-dash-footer">SIGED Bonito · Gestão educacional <a href="{{ Asset::get('siged-licenca.html') }}">Licença e código-fonte</a></footer>
            </main>
        </div>
    </div>
    <script src="{{ Asset::get('js/siged-navigation.js') }}" defer></script>
</body>
</html>
