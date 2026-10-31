@props(['categories'])

@php
    $currentCategory = (string) request()->query('category', '');

    if ($currentCategory === '' && ($routeCategory = request()->route('category')) !== null) {
        $currentCategory = is_object($routeCategory) ? (string) $routeCategory->slug : (string) $routeCategory;
    }

    $isCurrent = fn ($slug): bool => $currentCategory !== '' && $currentCategory === $slug;
    $isCatalog = request()->routeIs('frontend.search') && $currentCategory === '';
    $link = 'store-cat-link';
    $panelCurrent = 'font-semibold text-ink';
    $panelLink = 'block px-3 py-2.5 text-[13px] text-ink-soft transition-colors hover:bg-paper hover:text-ink';
@endphp

<div class="store-cat-band">
    <div class="store-cat-inner">
        <nav aria-label="{{ __('Categories') }}" class="store-cat-nav">
            <a
                href="{{ route('frontend.search') }}"
                class="{{ $link }} {{ $isCatalog ? 'is-current' : '' }}"
                @if ($isCatalog) aria-current="page" @endif
            >{{ __('All products') }}</a>

            @forelse ($categories as $category)
                @php
                    $children = $category->children->filter(fn ($child): bool => $child->isActive());
                @endphp

                <div class="store-cat relative flex shrink-0 items-center">
                    @if ($children->isNotEmpty())
                        <a
                            href="{{ route('frontend.category', ['category' => $category->slug]) }}"
                            class="{{ $link }} {{ $isCurrent($category->slug) ? 'is-current' : '' }}"
                            aria-haspopup="true"
                            @if ($isCurrent($category->slug)) aria-current="page" @endif
                        >
                            {{ $category->name }}
                            <x-frontend.icon name="chevron" :size="13" />
                        </a>

                        <div class="{{ 'store-cat-panel hidden lg:block' }}">
                            @foreach ($children as $child)
                                @php
                                    $grandchildren = $child->children->filter(fn ($leaf): bool => $leaf->isActive());
                                @endphp

                                <a
                                    href="{{ route('frontend.category', ['category' => $child->slug]) }}"
                                    class="{{ $panelLink }} {{ $isCurrent($child->slug) ? $panelCurrent : '' }}"
                                    @if ($isCurrent($child->slug)) aria-current="page" @endif
                                >
                                    {{ $child->name }}
                                </a>

                                @if ($grandchildren->isNotEmpty())
                                    <div class="mb-1 flex flex-wrap gap-x-3 gap-y-1 px-2.5 pb-1 pl-5">
                                        @foreach ($grandchildren as $leaf)
                                            <a
                                                href="{{ route('frontend.category', ['category' => $leaf->slug]) }}"
                                                class="{{ $isCurrent($leaf->slug) ? 'text-accent' : 'text-ink-muted' }} text-[12.5px] transition-colors hover:text-accent"
                                                @if ($isCurrent($leaf->slug)) aria-current="page" @endif
                                            >{{ $leaf->name }}</a>
                                        @endforeach
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @else
                        <a
                            href="{{ route('frontend.category', ['category' => $category->slug]) }}"
                            class="{{ $link }} {{ $isCurrent($category->slug) ? 'is-current' : '' }}"
                            @if ($isCurrent($category->slug)) aria-current="page" @endif
                        >
                            {{ $category->name }}
                        </a>
                    @endif
                </div>
            @empty
                <a href="{{ route('frontend.search') }}" class="{{ $link }}">{{ __('The catalog') }}</a>
            @endforelse
        </nav>

        <p class="store-cat-trust">
            <x-frontend.icon name="shield" :size="15" class="text-accent" />
            {{ __('Cash on delivery') }}
        </p>
    </div>
</div>
