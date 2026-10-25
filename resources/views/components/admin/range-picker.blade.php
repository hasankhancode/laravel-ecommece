@props([
    'from' => null,
    'to' => null,
])

@php
    // One date when both ends are the same day, a span when they are not.
    $rangeLabel = __('Any date');

    if ($from !== null) {
        $fromLabel = \Illuminate\Support\Carbon::parse($from)->format('d M Y');
        $toLabel = \Illuminate\Support\Carbon::parse($to ?? $from)->format('d M Y');
        $rangeLabel = $fromLabel === $toLabel ? $fromLabel : $fromLabel.' → '.$toLabel;
    }
@endphp

{{--
 | The range picker: two months, one click for the start and one for the end. It needs
 | script, so the same range stays available as two plain date fields inside <noscript> — a
 | noscript block is inert when script runs, so the same value is never submitted twice.
 |
 | The panel's hidden fields are what the form actually sends, so this belongs inside the
 | GET form it filters rather than beside it.
--}}
<noscript>
    <div class="flex items-end gap-3">
        <x-admin.field :label="__('From')" name="range-from" class="w-40">
            <x-admin.input id="range-from" name="from" type="date" size="sm" :value="$from" />
        </x-admin.field>

        <x-admin.field :label="__('To')" name="range-to" class="w-40">
            <x-admin.input id="range-to" name="to" type="date" size="sm" :value="$to" />
        </x-admin.field>
    </div>
</noscript>

<details
    data-dropdown
    data-range-picker
    data-range-weekdays="{{ json_encode([__('Sun'), __('Mon'), __('Tue'), __('Wed'), __('Thu'), __('Fri'), __('Sat')]) }}"
    data-range-month-names="{{ json_encode([__('January'), __('February'), __('March'), __('April'), __('May'), __('June'), __('July'), __('August'), __('September'), __('October'), __('November'), __('December')]) }}"
    data-range-any="{{ __('Any date') }}"
    hidden
    {{ $attributes->class(['group relative']) }}
>
    <summary class="flex h-9 cursor-pointer items-center gap-2 rounded-admin border border-line-strong bg-surface px-2.5 text-[13px] text-ink transition-colors hover:border-ink-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:ring-offset-canvas">
        <svg viewBox="0 0 20 20" fill="none" aria-hidden="true" class="size-4 shrink-0 text-ink-muted">
            <rect x="3.25" y="4.75" width="13.5" height="11.5" rx="1.75" stroke="currentColor" stroke-width="1.5" />
            <path d="M3.25 8.5h13.5M7 3.5v2.5M13 3.5v2.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
        </svg>

        {{-- The range reads as a date, which does not say what it filters. --}}
        <span class="sr-only">{{ __('Date range') }}</span>

        <span data-range-summary class="min-w-0 flex-1 truncate">{{ $rangeLabel }}</span>

        <svg viewBox="0 0 20 20" fill="none" aria-hidden="true" class="size-3.5 shrink-0 text-ink-muted transition-transform duration-150 group-open:rotate-180">
            <path d="M5 7.5 10 12.5 15 7.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
    </summary>

    <div class="absolute right-0 z-50 mt-2 w-[min(38rem,calc(100vw-2rem))] rounded-admin border border-line bg-surface p-4 shadow-card">
        <input type="hidden" name="from" value="{{ $from }}" data-range-from />
        <input type="hidden" name="to" value="{{ $to }}" data-range-to />

        {{-- The calendar takes the panel's full width: the month arrows live in the footer row
             with the way out, so nothing eats the sides of the grid. --}}
        <div data-range-months class="grid w-full gap-6 sm:grid-cols-2"></div>

        <div class="mt-3 flex items-center justify-between border-t border-line pt-3">
            <span class="flex items-center gap-1">
                <button
                    type="button"
                    data-range-prev
                    aria-label="{{ __('Previous month') }}"
                    class="flex size-8 shrink-0 items-center justify-center rounded-admin text-ink-soft transition-colors hover:bg-accent-soft hover:text-accent-hover focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none"
                >
                    <svg viewBox="0 0 20 20" fill="none" aria-hidden="true" class="size-4">
                        <path d="M12 5.5 7.5 10l4.5 4.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>

                <button
                    type="button"
                    data-range-next
                    aria-label="{{ __('Next month') }}"
                    class="flex size-8 shrink-0 items-center justify-center rounded-admin text-ink-soft transition-colors hover:bg-accent-soft hover:text-accent-hover focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none"
                >
                    <svg viewBox="0 0 20 20" fill="none" aria-hidden="true" class="size-4">
                        <path d="M8 5.5 12.5 10 8 14.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>
            </span>

            <button
                type="button"
                data-range-clear
                class="rounded-admin px-2 py-1 text-[13px] font-semibold text-ink-muted transition-colors hover:bg-canvas hover:text-ink focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none"
            >
                {{ __('Any date') }}
            </button>
        </div>
    </div>
</details>
