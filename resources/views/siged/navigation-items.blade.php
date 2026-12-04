@foreach($items as $node)
    @if($node->active && $node->hasLink())
        @php
            $safeLink = is_string($node->link) && str_starts_with($node->link, '/') && !str_starts_with($node->link, '//') && !str_contains($node->link, chr(92)) && !preg_match('/[\x00-\x20]/', $node->link);
            $nodePath = $safeLink ? parse_url($node->link, PHP_URL_PATH) : null;
            $isCurrent = $nodePath && $nodePath === request()->getPathInfo();
        @endphp
        @if($node->hasLinkInSubmenu())
            <details class="siged-nav-node" data-label="{{ $node->title }}" @if(($menuLevel === 0 && isset($root) && $root === $node->getKey()) || $isCurrent) open @endif>
                <summary><i class="fa {{ $node->icon ?: 'fa-folder-o' }}" aria-hidden="true"></i><span>{{ $node->title }}</span><i class="fa fa-angle-down siged-nav-chevron" aria-hidden="true"></i></summary>
                <div class="siged-nav-children">
                    @if($safeLink)
                        <a class="siged-nav-link" href="{{ $node->link }}" @if($isCurrent) aria-current="page" @endif>Abrir {{ $node->title }}</a>
                    @endif
                    @include('siged.navigation-items', ['items' => $node->children, 'menuLevel' => $menuLevel + 1])
                </div>
            </details>
        @elseif($safeLink)
            <a class="siged-nav-link siged-nav-node" data-label="{{ $node->title }}" href="{{ $node->link }}" @if($isCurrent) aria-current="page" @endif><i class="fa {{ $node->icon ?: 'fa-circle-o' }}" aria-hidden="true"></i><span>{{ $node->title }}</span></a>
        @endif
    @endif
@endforeach
