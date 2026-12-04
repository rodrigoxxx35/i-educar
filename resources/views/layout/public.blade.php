{{-- Alterado para SIGED Bonito em 04/12/2026 --}}
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta charset="utf-8">
    <link rel="icon" type="image/svg+xml" href="{{ Asset::get('svg/siged.svg') }}">
    <title>@if(isset($title)) {!! html_entity_decode($title) !!} - @endif {{ html_entity_decode(config('legacy.app.entity.name')) }} - SIGED Bonito</title>

    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Open+Sans">
    <link rel="stylesheet" href="{{ Asset::get('intranet/styles/login.css') }}">
    <link rel="stylesheet" href="{{ Asset::get('intranet/styles/font-awesome.css') }}">

    <!-- Google Tag Manager -->
    <script>
        dataLayer = [{
            'slug': '{{$config['app']['database']['dbname']}}',
            'user_id': 0
        }];

        (function (w, d, s, l, i) {
            w[l] = w[l] || [];
            w[l].push({'gtm.start': new Date().getTime(), event: 'gtm.js'});
            var f = d.getElementsByTagName(s)[0], j = d.createElement(s), dl = l != 'dataLayer' ? '&l=' + l : '';
            j.async = true;
            j.src = 'https://www.googletagmanager.com/gtm.js?id=' + i + dl;
            f.parentNode.insertBefore(j, f);
        })(window, document, 'script', 'dataLayer', '{{ config('legacy.gtm') }}');
    </script>
    <!-- End Google Tag Manager -->

    @if($errors->count() && str_contains($errors->first(), 'errou a senha muitas vezes' ))
    <script>
        window.onload = function() {
            document.getElementById("form-login-submit").disabled = true;
            setTimeout(function () {
                document.getElementById("form-login-submit").disabled = false;
            }, 60000);
        }
    </script>
    @endif
    <link rel="stylesheet" href="{{ Asset::get('css/siged.css') }}">
</head>

<body>

<!-- Google Tag Manager (noscript) -->
<noscript>
    <iframe src="https://www.googletagmanager.com/ns.html?id={{ config('legacy.gtm') }}" height="0" width="0" style="display:none;visibility:hidden" title="Google Tag Manager"></iframe>
</noscript>
<!-- End Google Tag Manager (noscript) -->

<div id="main">

    <div class="siged-login-brand"><img src="{{ Asset::get('svg/siged.svg') }}" alt="" width="64" height="64"><h1>SIGED Bonito</h1><p>Sistema Integrado de Gestão Educacional</p><p>Bonito · Bahia</p></div>

    @if (session('status'))
        <output class="success">{{ session('status') }}</output>
    @endif

    @if($errors->count())
        <p class="error" role="alert">{{ $errors->first() }}</p>
    @endif

    @if(getenv('SIGED_DEMO_DATA')==='1')<p style="color:#744700;font-weight:bold">AMBIENTE DE DEMONSTRAÇÃO — dados fictícios</p>@endif
    <div id="login-form" class="box shadow">
        @yield('content')
    </div>

</div>

<div id="footer" class="siged-public-footer">Secretaria Municipal de Educação · Bonito/BA<br><a href="{{ Asset::get('siged-licenca.html') }}">Licença e código-fonte</a></div>
</body>
</html>
