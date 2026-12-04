<header class="siged-dash-header">
    <button type="button" class="siged-mobile-menu" aria-controls="siged-sidebar" aria-expanded="false"><i class="fa fa-bars" aria-hidden="true"></i> Menu</button>
    <div class="siged-header-institution"><strong>Secretaria Municipal de Educação</strong><small>Bonito · Bahia</small></div>
    <details class="siged-account"><summary><i class="fa fa-user-circle" aria-hidden="true"></i><span><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->role }}</small></span><i class="fa fa-angle-down" aria-hidden="true"></i></summary>
        <div class="siged-account-links">
            <a href="{{ Asset::get('intranet/meusdados.php') }}">Meus dados</a>
            <a href="{{ Asset::get('intranet/agenda.php') }}">Agenda</a>
            <a href="{{ url('/notificacoes') }}">Notificações</a>
            <a href="{{ Asset::get('intranet/logof.php') }}" id="logout">Sair</a>
        </div>
    </details>
</header>