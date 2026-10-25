@php
    $admin = auth('admin')->user();

    // The rail's wordmark: an uploaded logo if the shop has one, the shop's own name if it
    // has that instead, and the application's name when it has neither.
    $shop = \App\Models\Setting::current();
    $logo = $shop->logoUrl();
    $wordmark = $shop->shopName();

    $canSee = fn (array $item): bool => ! isset($item['permission']) || (bool) $admin?->hasPermission($item['permission']);

    $navigation = collect(config('admin.navigation', []))
        ->filter($canSee)
        ->map(function (array $item) use ($canSee): ?array {
            if (! empty($item['children'])) {
                $item['children'] = array_values(array_filter($item['children'], $canSee));

                if ($item['children'] === []) {
                    return null;
                }
            }

            return $item;
        })
        ->filter()
        ->values();

    $pattern = fn (array $item): ?string => $item['match'] ?? $item['route'] ?? null;

    $isCurrent = fn (?string $route): bool => $route !== null && request()->routeIs($route);

    $isLinked = fn (?string $route): bool => $route !== null && Route::has($route);

    $focus = 'focus-visible:ring-2 focus-visible:ring-accent-ink focus-visible:ring-offset-2 focus-visible:ring-offset-accent-deep focus-visible:outline-none';
@endphp

{{-- Backdrop for the off-canvas sidebar on small screens. --}}
<div data-sidebar-overlay class="fixed inset-0 z-30 hidden bg-ink/40 lg:hidden" aria-hidden="true"></div>

<aside
    id="admin-sidebar"
    data-sidebar
    data-closed
    class="fixed inset-y-0 left-0 z-40 flex w-[264px] shrink-0 flex-col overflow-hidden bg-accent-deep lg:static"
>
    <div class="flex h-14 shrink-0 items-center gap-3 border-b border-white/10 px-4">
        @if ($logo !== null)
            {{-- The mark as uploaded, sitting straight on the rail. It is sized to the row
                 rather than to a tile, so it reads as the shop's name and not as a button. --}}
            <img src="{{ $logo }}" alt="{{ $wordmark }}" class="h-10 w-auto max-w-[12rem] object-contain" />
        @else
            <x-admin.mark :name="$wordmark" />

            <span class="truncate text-[14px] font-semibold tracking-[-0.01em] text-white">
                {{ $wordmark }}
            </span>
        @endif
    </div>

    {{--
     | Only the list scrolls: the wordmark stays put at any height.
     |
     | The rail is a pointer's surface on a desk and a thumb's in the drawer below `lg`, so
     | the rows are two sizes of the same thing: compact where a mouse is, 44px where a
     | finger is, with the gaps between them opened up to match. A reachable item and a
     | touching one are the difference between a menu that works on a phone and one that
     | mostly does.
     |
     | The current page is the white one. The rest of the links sit a little dimmer than the
     | group headings above them, which is what makes the bright row findable at a glance
     | without giving the rail a second colour.
    --}}
    <nav class="min-h-0 flex-1 space-y-1 overflow-y-auto overscroll-contain px-3 pt-4 pb-6 max-lg:space-y-1.5" aria-label="{{ __('Console') }}">
        @foreach ($navigation as $item)
            @if (! empty($item['children']))
                @php
                    $groupOpen = collect($item['children'])->contains(fn (array $child): bool => $isCurrent($pattern($child)));
                @endphp

                <details class="group" @if ($groupOpen) open @endif>
                    <summary class="flex h-9 items-center justify-between gap-3 rounded-admin px-3 text-[13px] font-medium text-accent-ink transition-colors hover:bg-white/5 max-lg:h-11 {{ $focus }}">
                        {{ $item['label'] }}

                        <svg viewBox="0 0 20 20" fill="none" aria-hidden="true" class="size-3.5 shrink-0 transition-transform duration-150 group-open:rotate-180">
                            <path d="M5 7.5 10 12.5 15 7.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </summary>

                    <div class="mt-1 ml-3 space-y-0.5 border-l border-white/10 pl-3 max-lg:space-y-1">
                        @foreach ($item['children'] as $child)
                            @if ($isCurrent($pattern($child)))
                                <a href="{{ route($child['route']) }}" aria-current="page" class="flex h-9 items-center rounded-admin bg-white/10 px-3 text-[13px] font-medium text-white max-lg:h-10 {{ $focus }}">
                                    {{ $child['label'] }}
                                </a>
                            @elseif ($isLinked($child['route'] ?? null))
                                <a href="{{ route($child['route']) }}" class="flex h-9 items-center rounded-admin px-3 text-[13px] text-accent-ink/80 transition-colors hover:bg-white/5 max-lg:h-10 {{ $focus }}">
                                    {{ $child['label'] }}
                                </a>
                            @else
                                <span class="flex h-9 items-center rounded-admin px-3 text-[13px] text-accent-ink/40 max-lg:h-10">{{ $child['label'] }}</span>
                            @endif
                        @endforeach
                    </div>
                </details>
            @elseif ($isCurrent($pattern($item)))
                <a href="{{ route($item['route']) }}" aria-current="page" class="flex h-9 items-center rounded-admin bg-white/10 px-3 text-[13px] font-medium text-white max-lg:h-11 {{ $focus }}">
                    {{ $item['label'] }}
                </a>
            @elseif ($isLinked($item['route'] ?? null))
                <a href="{{ route($item['route']) }}" class="flex h-9 items-center rounded-admin px-3 text-[13px] text-accent-ink/80 transition-colors hover:bg-white/5 max-lg:h-11 {{ $focus }}">
                    {{ $item['label'] }}
                </a>
            @else
                <span class="flex h-9 items-center rounded-admin px-3 text-[13px] text-accent-ink/40 max-lg:h-11">{{ $item['label'] }}</span>
            @endif
        @endforeach
    </nav>
</aside>
