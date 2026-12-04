{{-- Navegação SIGED: usa exclusivamente a árvore de menus autorizada pelo sistema. --}}
<nav class="siged-module-nav" aria-label="Módulos do sistema">
    <a class="siged-nav-home" href="{{ route('siged.dashboard') }}" @if(request()->routeIs('siged.dashboard')) aria-current="page" @endif><i class="fa fa-home" aria-hidden="true"></i> Visão geral</a>
    <label class="siged-nav-search-label">Localizar funcionalidade<input class="siged-nav-search" type="search" placeholder="Buscar no menu..." autocomplete="off"></label>
    <div class="siged-nav-tree">
        @include('siged.navigation-items', ['items' => $items, 'menuLevel' => 0])
    </div>
    <p class="siged-nav-empty" hidden>Nenhuma opção encontrada.</p>
</nav>
