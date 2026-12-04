{{-- Navegação SIGED: usa exclusivamente a árvore de menus autorizada pelo sistema. --}}
<nav class="siged-module-nav" aria-label="Módulos do sistema">
    <a class="siged-nav-home" href="{{ route('siged.dashboard') }}" @if(request()->routeIs('siged.dashboard')) aria-current="page" @endif><i class="fa fa-home" aria-hidden="true"></i> Visão geral</a>
    @if(auth()->user() && (auth()->user()->can('view', 561) || auth()->user()->can('view', 578) || auth()->user()->can('view', 586)))
        <a class="siged-nav-home" href="{{ route('siged.search') }}"><i class="fa fa-search" aria-hidden="true"></i> Busca integrada</a>
    @endif
    @if(auth()->user() && auth()->user()->can('view', 642))
        <a class="siged-nav-home" href="{{ route('siged.attendance') }}"><i class="fa fa-check-square-o" aria-hidden="true"></i> Frequência diária</a>
        <a class="siged-nav-home" href="{{ route('siged.evaluations') }}">Avaliações e médias</a>
        <a class="siged-nav-home" href="{{ route('siged.planning') }}">Planejamento pedagógico</a>
        <a class="siged-nav-home" href="{{ route('siged.report') }}">Acompanhamento individual</a>
    @endif
    @if(auth()->user() && (auth()->user()->can('view', 578) || auth()->user()->can('view', 642) || auth()->user()->can('view', 999613) || auth()->user()->can('view', 847) || \App\Http\Controllers\SigedOfficeController::canReports(auth()->user())))
        <a class="siged-nav-home" href="{{ route('siged.office') }}"><i class="fa fa-folder-open-o" aria-hidden="true"></i> Documentos e relatórios</a>
    @endif
    <label class="siged-nav-search-label">Localizar funcionalidade<input class="siged-nav-search" type="search" placeholder="Buscar no menu..." autocomplete="off"></label>
    <div class="siged-nav-tree">
        @include('siged.navigation-items', ['items' => $items, 'menuLevel' => 0])
    </div>
    <p class="siged-nav-empty" hidden>Nenhuma opção encontrada.</p>
</nav>
