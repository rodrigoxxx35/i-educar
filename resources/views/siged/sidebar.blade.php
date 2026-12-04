<aside class="siged-dash-sidebar" id="siged-sidebar" aria-label="Menu de navegação">
    <a href="{{ route('siged.dashboard') }}" class="siged-dash-brand"><img src="{{ Asset::get('svg/siged.svg') }}" alt="" width="40" height="40"><span><strong>SIGED Bonito</strong><small>Gestão educacional</small></span></a>
    @include('siged.navigation',['items'=>$items])
</aside>