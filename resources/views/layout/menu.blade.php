{{-- Alterado para SIGED Bonito em 04/12/2026 --}}
<div id="ieducar-quick-search" class="ieducar-quick-search">
    <h4 class="ieducar-quick-search-title">Buscar funcionalidade</h4>
    <quick-search></quick-search>
</div>
<div class="siged-nav-heading">Módulos do sistema</div>
<ul class="ieducar-sidebar-menu">
@foreach($menu as $item)
    @if($item->hasLinkInSubmenu())
        <li>
            <a class="@if($root === $item->getKey()) {{ 'ieducar-sidebar-menu-active' }} @endif" href="{{ $item->link }}"> <i class="fa {{$item->icon}}"></i> <span>{{$item->title}}</span></a>
        </li>
    @endif
@endforeach
</ul>
