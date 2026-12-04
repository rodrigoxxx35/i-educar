{{-- Menu único, organizado por tarefas. Opções nativas não fixadas continuam em Mais funcionalidades. --}}
@php
    $nav=\App\Services\SigedNavigation::build(auth()->user(),$items);
    $current=request()->getPathInfo();
    $activePath=static fn($url)=>$url && (parse_url($url,PHP_URL_PATH)===$current || ($url==='/siged/documentos' && str_starts_with($current,'/siged/documentos/') && !str_starts_with($current,'/siged/documentos/protocolo')) || ($url==='/siged/documentos/protocolo' && str_starts_with($current,'/siged/documentos/protocolo/')));
    $icons=['Início'=>'fa-home','Gestão escolar'=>'fa-building-o','Gestão pedagógica'=>'fa-book','Secretaria escolar'=>'fa-folder-open-o','Administração'=>'fa-cog'];
@endphp
<nav class="siged-module-nav" aria-label="Módulos do sistema">
    <label class="siged-nav-search-label">Buscar funcionalidade<input class="siged-nav-search" type="search" placeholder="Buscar no menu..." autocomplete="off"></label>
    <div class="siged-nav-tree">
        @foreach($nav['groups'] as $label=>$links)
            <details class="siged-nav-node siged-nav-group" data-label="{{ $label }}" @if(collect($links)->contains(fn($item)=>$activePath($item['url']))) open @endif>
                <summary><i class="fa {{ $icons[$label] }}" aria-hidden="true"></i><span>{{ $label }}</span><i class="fa fa-angle-down siged-nav-chevron" aria-hidden="true"></i></summary>
                <div class="siged-nav-children">
                    @foreach($links as $item)
                        <a class="siged-nav-link siged-nav-node" data-label="{{ $item['label'] }}" href="{{ $item['url'] }}" @if($activePath($item['url'])) aria-current="page" @endif>{{ $item['label'] }}</a>
                    @endforeach
                </div>
            </details>
        @endforeach
        @if($nav['advanced'])
            <details class="siged-nav-node siged-nav-group siged-nav-advanced" data-label="Mais funcionalidades">
                <summary><i class="fa fa-th" aria-hidden="true"></i><span>Mais funcionalidades</span><i class="fa fa-angle-down siged-nav-chevron" aria-hidden="true"></i></summary>
                <div class="siged-nav-children">@include('siged.navigation-advanced',['nodes'=>$nav['advanced'],'activePath'=>$activePath])</div>
            </details>
        @endif
    </div>
    <p class="siged-nav-empty" hidden>Nenhuma opção encontrada.</p>
</nav>