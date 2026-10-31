@props([
    'order',
    'statuses',
])

@php
    // Written once so every row wears the same control, and so the list can show the same
    // actions on a phone as it does on a wide screen without keeping two copies of them.
    $iconButton = 'inline-flex size-11 items-center justify-center rounded-admin text-ink-soft transition-colors hover:bg-accent-soft hover:text-accent-hover focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none lg:size-8';
    $menuItem = 'flex items-center gap-2.5 rounded-admin px-2.5 py-2 text-[13px] font-medium text-ink-soft transition-colors hover:bg-canvas hover:text-ink focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none';

    // The note the customer left, and the newest line of the staff's own record. Either may
    // be absent; both are worth a glance from the list.
    $listNote = filled($order->note) ? trim($order->note) : null;
    $listComment = $order->latestComment();
@endphp

<div data-order-actions class="flex w-full flex-col items-stretch gap-2 border-t border-line pt-2.5 lg:w-auto lg:items-end lg:border-0 lg:pt-0">
    <div class="flex items-center justify-start gap-1 lg:justify-end lg:gap-0.5">
        <a
            href="{{ route('admin.orders.edit', $order) }}"
            title="{{ __('Edit') }}"
            aria-label="{{ __('Edit order #:id', ['id' => $order->getKey()]) }}"
            class="{{ $iconButton }}"
        >
            <svg viewBox="0 0 20 20" fill="none" aria-hidden="true" class="size-4">
                <path d="M13.4 3.6a1.4 1.4 0 0 1 2 0l1 1a1.4 1.4 0 0 1 0 2l-8.2 8.2-3 .8.8-3 8.4-9Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
            </svg>
        </a>

        <button
            type="button"
            data-comment-open
            data-comment-url="{{ route('admin.orders.comment', $order) }}"
            data-comment-subject="{{ __('Order #:id', ['id' => $order->getKey()]) }}"
            title="{{ __('Add comment') }}"
            aria-label="{{ __('Add a comment to order #:id', ['id' => $order->getKey()]) }}"
            class="{{ $iconButton }}"
        >
            <svg viewBox="0 0 20 20" fill="none" aria-hidden="true" class="size-4">
                <path d="M4 5.5A1.5 1.5 0 0 1 5.5 4h9A1.5 1.5 0 0 1 16 5.5v5a1.5 1.5 0 0 1-1.5 1.5H9.5l-4 3v-3H5.5A1.5 1.5 0 0 1 4 10.5v-5Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
            </svg>
        </button>

        <button
            type="button"
            data-history-open
            data-history-subject="{{ __('Order #:id', ['id' => $order->getKey()]) }}"
            title="{{ __('Order history') }}"
            aria-label="{{ __('Order history for order #:id', ['id' => $order->getKey()]) }}"
            class="{{ $iconButton }}"
        >
            <svg viewBox="0 0 20 20" fill="none" aria-hidden="true" class="size-4">
                <circle cx="10" cy="10" r="6.25" stroke="currentColor" stroke-width="1.5" />
                <path d="M10 6.5V10l2.4 1.4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        </button>

        <details data-dropdown data-floating-menu class="group relative">
            <summary title="{{ __('More actions') }}" aria-label="{{ __('More actions for order #:id', ['id' => $order->getKey()]) }}" class="{{ $iconButton }} cursor-pointer list-none [&::-webkit-details-marker]:hidden">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true" class="size-4">
                    <circle cx="10" cy="4.75" r="1.4" />
                    <circle cx="10" cy="10" r="1.4" />
                    <circle cx="10" cy="15.25" r="1.4" />
                </svg>
            </summary>

            <div class="absolute right-0 z-50 mt-2 w-60 rounded-admin border border-line bg-surface p-2 text-left shadow-card">
                <a href="{{ route('admin.orders.print.invoice', ['ids' => [$order->getKey()]]) }}" class="{{ $menuItem }}">
                    <svg viewBox="0 0 20 20" fill="none" aria-hidden="true" class="size-4 shrink-0 text-ink-muted">
                        <path d="M6 7.5V3.5h5.5L15 7v9.5H6" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
                        <path d="M11.5 3.5V7H15" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
                    </svg>

                    {{ __('Print invoice') }}
                </a>

                <a href="{{ route('admin.orders.print.sticker', ['ids' => [$order->getKey()]]) }}" class="{{ $menuItem }}">
                    <svg viewBox="0 0 20 20" fill="none" aria-hidden="true" class="size-4 shrink-0 text-ink-muted">
                        <path d="M3.5 9.4V4.9a1.4 1.4 0 0 1 1.4-1.4h4.5c.4 0 .7.15.99.44l5.77 5.77a1.4 1.4 0 0 1 0 1.98l-4.5 4.5a1.4 1.4 0 0 1-1.98 0L3.94 10.4a1.4 1.4 0 0 1-.44-.99Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
                        <circle cx="7.1" cy="7.1" r="1.15" stroke="currentColor" stroke-width="1.3" />
                    </svg>

                    {{ __('Print sticker') }}
                </a>

                {{-- The status moves from here too, and writes the same step the edit form
                     writes, so the history reads the same either way. --}}
                <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="mt-2 border-t border-line pt-2">
                    @csrf
                    @method('PATCH')

                    <label for="order-{{ $order->getKey() }}-status" class="label-micro block px-2.5 text-ink-muted">{{ __('Change status') }}</label>

                    <select
                        id="order-{{ $order->getKey() }}-status"
                        name="status"
                        class="mt-1.5 h-9 w-full cursor-pointer rounded-admin border border-line-strong bg-surface px-2.5 text-[13px] text-ink transition-colors hover:border-ink-muted focus:border-accent focus:ring-2 focus:ring-accent/20 focus:outline-none"
                    >
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected($order->status === $status)>{{ \Illuminate\Support\Str::headline($status) }}</option>
                        @endforeach
                    </select>

                    <x-admin.button type="submit" variant="secondary" size="sm" class="mt-2 w-full">{{ __('Update') }}</x-admin.button>
                </form>

                <div class="mt-2 border-t border-line pt-2">
                    <x-admin.delete-action
                        :action="route('admin.orders.destroy', $order)"
                        :subject="__('Order #:id', ['id' => $order->getKey()])"
                        :inline="true"
                    />
                </div>
            </div>
        </details>
    </div>

    @if ($listNote !== null || $listComment !== null)
        {{-- Held to the width of the row of icons above it, so a long line cannot stretch
             the column and push the list sideways. --}}
        <div class="w-full space-y-1 border-t border-line pt-1.5 text-left lg:w-[8.5rem] lg:text-right">
            @if ($listNote !== null)
                <span class="line-clamp-2 text-[12px] leading-snug text-ink-soft" title="{{ $listNote }}">{{ $listNote }}</span>
            @endif

            @if ($listComment !== null)
                <span class="line-clamp-2 text-[12px] leading-snug text-ink-muted" title="{{ $listComment }}">{{ $listComment }}</span>
            @endif
        </div>
    @endif

    {{-- The steps, kept beside the row that owns them so the shared history panel can show
         whichever order was asked for. --}}
    <template data-history-source>
        @foreach ($order->statusHistories as $history)
            <li class="flex items-start gap-3">
                <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $history->to_status === \App\Models\Order::STATUS_CANCELLED ? 'bg-danger' : 'bg-accent' }}" aria-hidden="true"></span>

                <span class="min-w-0">
                    <span class="block text-[13px] font-medium text-ink">
                        @if ($history->from_status === null)
                            {{ __('Created as :status', ['status' => \Illuminate\Support\Str::headline($history->to_status)]) }}
                        @else
                            {{ \Illuminate\Support\Str::headline($history->from_status) }} → {{ \Illuminate\Support\Str::headline($history->to_status) }}
                        @endif
                    </span>

                    <span class="block text-[12px] text-ink-muted">
                        {{ $history->created_at->format('d M Y, H:i') }}@if ($history->admin !== null) · {{ $history->admin->name }}@endif
                    </span>
                </span>
            </li>
        @endforeach
    </template>
</div>
