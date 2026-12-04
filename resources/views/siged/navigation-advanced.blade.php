@foreach($nodes as $item)
    @if($item['children'])
        <details class="siged-nav-node" data-label="{{ $item['label'] }}">
            <summary><span>{{ $item['label'] }}</span><i class="fa fa-angle-down siged-nav-chevron" aria-hidden="true"></i></summary>
            <div class="siged-nav-children">
                @if($item['url'])<a class="siged-nav-link siged-nav-node" href="{{ $item['url'] }}" data-label="{{ $item['label'] }}" @if($activePath($item['url'])) aria-current="page" @endif>Abrir {{ $item['label'] }}</a>@endif
                @include('siged.navigation-advanced',['nodes'=>$item['children'],'activePath'=>$activePath])
            </div>
        </details>
    @elseif($item['url'])
        <a class="siged-nav-link siged-nav-node" data-label="{{ $item['label'] }}" href="{{ $item['url'] }}" @if($activePath($item['url'])) aria-current="page" @endif>{{ $item['label'] }}</a>
    @endif
@endforeach