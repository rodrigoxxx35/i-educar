{{-- SIGED Bonito — painel de gestão, 04/12/2026 --}}
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | SIGED Bonito</title>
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
                @yield('content')
                <footer class="siged-dash-footer">SIGED Bonito · Gestão educacional <a href="{{ Asset::get('siged-licenca.html') }}">Licença e código-fonte</a></footer>
            </main>
        </div>
    </div>
    <script src="{{ Asset::get('js/siged-navigation.js') }}" defer></script>
@stack('siged-extra-scripts')
</body>
</html>
