@php
    // The currency mark belongs to the value, not to the label: a reader looking at the
    // number is the one who needs to know what it is counted in. The label stays the
    // measure's name.
    $labels = [
        'revenue' => __('Total revenue'),
        'orders' => __('Total orders'),
        'customers' => __('New customers'),
        'average' => __('Average order value'),
    ];
@endphp

<x-layouts.admin :title="__('Dashboard')">
    <div class="space-y-6">
        <x-admin.page-header
            :title="__('Welcome back, :name', ['name' => auth('admin')->user()?->name])"
            :description="__('Here is what is happening with your store today.')"
        >
            <x-slot:actions>
                <form method="GET" action="{{ route('admin.dashboard') }}">
                    <x-admin.range-picker :from="$from" :to="$to" class="w-64" />
                </form>
            </x-slot:actions>
        </x-admin.page-header>

        {{--
         | Four measures, one strip. Each card carries the measure's own glyph, the number,
         | and how far it moved against the window before this one. The value is written the
         | way every other number in the console is — bare, two places for money, mono — so a
         | card and a table cell read the same.
        --}}
        <dl class="grid gap-px overflow-hidden rounded-admin border border-line bg-line sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($cards as $card)
                @php
                    $moved = $card['delta'];
                @endphp

                <div class="bg-surface px-5 py-4">
                    <div class="flex items-start justify-between gap-3">
                        <dt class="label-micro text-ink-muted">{{ $labels[$card['key']] }}</dt>

                        <span class="shrink-0 text-ink-muted" aria-hidden="true">
                            @switch($card['key'])
                                @case('revenue')
                                    <svg viewBox="0 0 20 20" fill="none" class="size-4">
                                        <rect x="2.5" y="5.5" width="15" height="9" rx="1.5" stroke="currentColor" stroke-width="1.5" />
                                        <circle cx="10" cy="10" r="2.25" stroke="currentColor" stroke-width="1.5" />
                                    </svg>
                                @break

                                @case('orders')
                                    <svg viewBox="0 0 20 20" fill="none" class="size-4">
                                        <path d="M4.6 7.5h10.8l-.85 8a1.6 1.6 0 0 1-1.6 1.4H7.05a1.6 1.6 0 0 1-1.6-1.4l-.85-8Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
                                        <path d="M7.6 7.5V6a2.4 2.4 0 0 1 4.8 0v1.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                                    </svg>
                                @break

                                @case('customers')
                                    <svg viewBox="0 0 20 20" fill="none" class="size-4">
                                        <circle cx="10" cy="7.4" r="3" stroke="currentColor" stroke-width="1.5" />
                                        <path d="M4.6 16.6a5.4 5.4 0 0 1 10.8 0" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                                    </svg>
                                @break

                                @default
                                    {{-- A division sign: an average is one thing divided by another. --}}
                                    <svg viewBox="0 0 20 20" fill="none" class="size-4">
                                        <path d="M4.5 10h11" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                                        <circle cx="10" cy="5.6" r="1.35" fill="currentColor" />
                                        <circle cx="10" cy="14.4" r="1.35" fill="currentColor" />
                                    </svg>
                            @endswitch
                        </span>
                    </div>

                    {{-- The taka sign is not in the system mono stack, and a card's value is set
                         in that face, so the `taka` utility puts just the symbol in the sans
                         face rather than letting it fall back to whatever font has it. --}}
                    <dd class="mt-2.5 font-mono text-[26px] leading-none font-semibold tabular-nums text-ink">@if ($card['money'])<span class="taka">৳</span> @endif{{ $card['value'] }}</dd>

                    <p class="mt-2 flex items-center gap-1.5 text-[12px] leading-none">
                        @if ($moved === null)
                            {{-- Nothing to compare against: a percentage here would be invented. --}}
                            <span class="text-ink-muted">{{ trans_choice('no earlier day to compare|no earlier :count days to compare', $days) }}</span>
                        @else
                            <svg viewBox="0 0 12 12" aria-hidden="true" class="size-2.5 shrink-0 {{ $moved > 0 ? 'text-success' : ($moved < 0 ? 'text-danger' : 'text-ink-muted') }}">
                                @if ($moved < 0)
                                    <path d="M6 8.6 2.4 4h7.2L6 8.6Z" fill="currentColor" />
                                @else
                                    <path d="M6 3.4 9.6 8H2.4L6 3.4Z" fill="currentColor" />
                                @endif
                            </svg>

                            <span class="font-mono tabular-nums {{ $moved > 0 ? 'text-success' : ($moved < 0 ? 'text-danger' : 'text-ink-muted') }}">{{ sprintf('%+.1f', $moved) }}%</span>

                            <span class="text-ink-muted">{{ trans_choice('against the previous day|against the previous :count days', $days) }}</span>
                        @endif
                    </p>
                </div>
            @endforeach
        </dl>

        {{--
         | Where the orders in this window are standing. Five buckets over the shop's six
         | statuses: Pending takes the two nothing has happened to yet, and the fourth takes
         | both a cancelled and a returned order, so it says both.
        --}}
        <dl class="grid gap-px overflow-hidden rounded-admin border border-line bg-line sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
            @foreach ([
                ['key' => 'delivered', 'label' => __('Delivered'), 'value' => (string) $states['delivered']],
                ['key' => 'transit', 'label' => __('In transit'), 'value' => (string) $states['transit']],
                ['key' => 'pending', 'label' => __('Pending'), 'value' => (string) $states['pending']],
                ['key' => 'cancelled', 'label' => __('Cancelled or returned'), 'value' => (string) $states['cancelled']],
                ['key' => 'rate', 'label' => __('Success rate'), 'value' => number_format($successRate, 1).'%'],
            ] as $state)
                <div class="bg-surface px-5 py-4">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="label-micro text-ink-muted">{{ $state['label'] }}</dt>

                        <span class="shrink-0 text-ink-muted" aria-hidden="true">
                            @switch($state['key'])
                                @case('delivered')
                                    <svg viewBox="0 0 20 20" fill="none" class="size-4">
                                        <circle cx="10" cy="10" r="6.5" stroke="currentColor" stroke-width="1.5" />
                                        <path d="m7.1 10.2 2.1 2.1 3.9-4.1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                @break

                                @case('transit')
                                    <svg viewBox="0 0 20 20" fill="none" class="size-4">
                                        <rect x="2.5" y="6" width="8" height="6.5" rx="1" stroke="currentColor" stroke-width="1.5" />
                                        <path d="M10.5 8.5h2.6l2.1 2.5v1.5h-4.7V8.5Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
                                        <circle cx="6" cy="14" r="1.5" stroke="currentColor" stroke-width="1.5" />
                                        <circle cx="13" cy="14" r="1.5" stroke="currentColor" stroke-width="1.5" />
                                    </svg>
                                @break

                                @case('pending')
                                    <svg viewBox="0 0 20 20" fill="none" class="size-4">
                                        <circle cx="10" cy="10" r="6.5" stroke="currentColor" stroke-width="1.5" />
                                        <path d="M10 6.5V10l2.4 1.4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                @break

                                @case('cancelled')
                                    {{-- An order coming back: the arrow turns round. --}}
                                    <svg viewBox="0 0 20 20" fill="none" class="size-4">
                                        <path d="M5.5 7.5h6.5a3.5 3.5 0 0 1 0 7H8.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                        <path d="M8 4.5 5 7.5l3 3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                @break

                                @default
                                    <svg viewBox="0 0 20 20" fill="none" class="size-4">
                                        <path d="M5.8 14.2 14.2 5.8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                                        <circle cx="6.6" cy="6.6" r="2" stroke="currentColor" stroke-width="1.5" />
                                        <circle cx="13.4" cy="13.4" r="2" stroke="currentColor" stroke-width="1.5" />
                                    </svg>
                            @endswitch
                        </span>
                    </div>

                    <dd class="mt-2 font-mono text-[20px] leading-none font-semibold tabular-nums text-ink">{{ $state['value'] }}</dd>
                </div>
            @endforeach
        </dl>

        @include('admin._charts')

        @include('admin._lists')
    </div>
</x-layouts.admin>
