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
        @include('siged.sidebar',['items'=>$menu])
        <div class="siged-dash-body">
            @include('siged.header')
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
