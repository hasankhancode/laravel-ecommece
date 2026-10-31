<x-layouts.admin :title="__('Orders')">
    <div class="space-y-6">
        <x-admin.page-header :title="__('Orders')">
            <x-slot:actions>
                <x-admin.button :href="route('admin.orders.create')" size="sm">{{ __('New order') }}</x-admin.button>
            </x-slot:actions>
        </x-admin.page-header>

        @php
            $tabs = [['status' => null, 'label' => __('All orders'), 'count' => $total]];

            foreach ($statuses as $status) {
                $tabs[] = [
                    'status' => $status,
                    'label' => \Illuminate\Support\Str::headline($status),
                    'count' => $counts[$status] ?? 0,
                ];
            }
        @endphp

        {{-- The work in each state, and the count is the reason to look. --}}
        <nav class="flex flex-nowrap gap-2 overflow-x-auto pb-1 [scrollbar-width:none] lg:flex-wrap lg:overflow-visible lg:pb-0 [&::-webkit-scrollbar]:hidden" aria-label="{{ __('Filter by status') }}">
            @foreach ($tabs as $tab)
                @php
                    $active = $filters['status'] === $tab['status'];
                    $href = $tab['status'] === null
                        ? route('admin.orders.index', $statusQuery)
                        : route('admin.orders.index', [...$statusQuery, 'status' => $tab['status']]);
                @endphp

                <a
                    href="{{ $href }}"
                    @if ($active) aria-current="page" @endif
                    class="inline-flex shrink-0 items-center gap-2 rounded-admin border px-3 py-1.5 text-[13px] font-medium transition-colors focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none {{ $active ? 'border-accent bg-accent-soft text-accent-hover' : 'border-line text-ink-soft hover:border-ink-muted hover:text-ink' }}"
                >
                    {{ $tab['label'] }}

                    <span class="font-mono text-[12px] tabular-nums {{ $active ? 'text-accent-hover' : 'text-ink-muted' }}">{{ $tab['count'] }}</span>
                </a>
            @endforeach
        </nav>

        {{-- The list is a GET form, so the query lives in the URL and a filtered list can be
             sent to someone else whole. On a phone the form folds away so the orders start
             near the top; an active filter opens it again. --}}
        <details
            data-orders-filters
            open
            class="group rounded-admin border border-line bg-surface lg:border-0 lg:bg-transparent"
        >
            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 [&::-webkit-details-marker]:hidden lg:hidden">
                <span class="flex items-center gap-2 text-[13px] font-semibold text-ink">
                    <svg viewBox="0 0 20 20" fill="none" aria-hidden="true" class="size-4 text-ink-muted">
                        <path d="M3 5h14M5.5 10h9M8 15h4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                    </svg>
                    {{ __('Filters') }}
                </span>

                <span class="flex items-center gap-2">
                    @if ($query !== [])
                        <span class="rounded-full bg-accent-soft px-2 py-0.5 text-[11px] font-semibold text-accent-hover">{{ count($query) }} {{ __('active') }}</span>
                    @endif

                    <svg viewBox="0 0 20 20" fill="none" aria-hidden="true" class="size-4 text-ink-muted transition-transform group-open:rotate-180">
                        <path d="m6 8 4 4 4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </span>
            </summary>

            <form
                id="orders-filter"
                method="GET"
                action="{{ route('admin.orders.index') }}"
                class="relative grid grid-cols-2 items-end gap-3 border-t border-line p-4 lg:flex lg:flex-wrap lg:rounded-admin lg:border lg:bg-surface lg:p-4"
            >
            @if ($filters['status'] !== null)
                <input type="hidden" name="status" value="{{ $filters['status'] }}" />
            @endif

            <x-admin.field :label="__('Customer or phone')" name="filter-search" class="col-span-2 w-full min-w-0 lg:w-auto lg:min-w-[16rem] lg:flex-1">
                <x-admin.input
                    id="filter-search"
                    name="search"
                    type="search"
                    size="sm"
                    :value="$filters['search']"
                    placeholder="{{ __('Name or 01XXXXXXXXX') }}"
                />
            </x-admin.field>

            <div class="col-span-2 w-full space-y-1.5 pb-1.5 lg:w-auto">
                <div class="flex items-baseline justify-between gap-3">
                    <span class="text-[13px] font-medium text-ink">{{ __('Placed between') }}</span>
                </div>

                <x-admin.range-picker :from="$filters['from']" :to="$filters['to']" class="w-full lg:w-56" />
            </div>

            <x-admin.field :label="__('Order')" name="filter-sort" class="col-span-1 w-full lg:w-44">
                <x-admin.select id="filter-sort" name="sort" size="sm">
                    <option value="newest" @selected($filters['sort'] === 'desc')>{{ __('Newest first') }}</option>
                    <option value="oldest" @selected($filters['sort'] === 'asc')>{{ __('Oldest first') }}</option>
                </x-admin.select>
            </x-admin.field>

            {{-- How much of the list a page is. It rides in the URL with the rest of the
                 filters, so the page links carry it and a narrowed list can be passed on whole. --}}
            <x-admin.field :label="__('Show')" name="filter-per-page" class="col-span-1 w-full lg:w-32">
                <x-admin.select id="filter-per-page" name="per_page" size="sm">
                    @foreach ($perPageOptions as $size)
                        <option value="{{ $size }}" @selected($filters['per_page'] === $size)>{{ __(':count / page', ['count' => $size]) }}</option>
                    @endforeach
                </x-admin.select>
            </x-admin.field>

            {{--
             | The buttons. On a phone they take the last row whole, so the primary action is
             | a full-width target rather than a small one adrift in the corner; the spacer
             | that keeps them aligned with the labelled fields above only exists where the
             | fields are still on one line.
            --}}
            <div class="col-span-2 w-full space-y-1.5 pb-1.5 lg:w-auto">
                <div class="hidden items-baseline justify-between gap-3 lg:flex">
                    <span class="text-[13px] font-medium text-ink">&nbsp;</span>
                </div>

                <div class="flex h-11 items-center gap-2 lg:h-9">
                    <x-admin.button type="submit" variant="secondary" size="sm" class="h-11 flex-1 lg:h-8 lg:flex-none">{{ __('Filter') }}</x-admin.button>

                    @if ($query !== [])
                        <x-admin.button :href="route('admin.orders.index')" variant="quiet" size="sm" class="h-11 flex-1 lg:h-8 lg:flex-none">{{ __('Clear') }}</x-admin.button>
                    @endif
                </div>
            </div>
            </form>
        </details>

        @if ($orders->isEmpty())
            <x-admin.empty-state :title="$query === [] ? __('No orders yet.') : __('No orders match these filters.')">
                <x-slot:actions>
                    @if ($query === [])
                        <x-admin.button :href="route('admin.orders.create')" size="sm">{{ __('New order') }}</x-admin.button>
                    @else
                        <x-admin.button :href="route('admin.orders.index')" variant="secondary" size="sm">{{ __('Clear filters') }}</x-admin.button>
                    @endif
                </x-slot:actions>
            </x-admin.empty-state>
        @else
            <div class="space-y-4">
                @php
                    // The heading of the tick-box column is the box that ticks every row on
                    // the page. The table component takes its headings as values, so the
                    // control is handed over as markup.
                    $selectHeading = new \Illuminate\Support\HtmlString(
                        '<input type="checkbox" data-select-all-box aria-label="'.e(__('Select all orders')).'" class="size-4 shrink-0 cursor-pointer rounded-[3px] border border-line-strong [accent-color:var(--color-accent)] focus:ring-2 focus:ring-accent focus:ring-offset-2 focus:ring-offset-canvas focus:outline-none" />',
                    );
                @endphp

                {{--
                 | Printing. The boxes and the two buttons reach this empty form rather than a
                 | form wrapping the table: every row already holds its own delete form, and a
                 | form inside a form is dropped by the parser along with everything after it.
                --}}
                <form id="orders-print" method="GET" action="{{ route('admin.orders.print.invoice') }}"></form>

                {{-- The bulk actions are a form of their own. The ticked boxes belong to the
                     print form, so their ids are copied into this one as it is sent. --}}
                <form id="orders-bulk" method="POST" action="{{ route('admin.orders.bulk.status') }}">
                    @csrf
                </form>

                <div
                    data-print-bar
                    data-none-label="{{ __('No orders selected') }}"
                    data-count-label="{{ __(':count selected') }}"
                    hidden
                    class="flex flex-wrap items-center gap-3 rounded-admin border border-line bg-surface px-4 py-3"
                >
                    <span data-selected-count class="text-[13px] font-medium text-ink">{{ __('No orders selected') }}</span>

                    <button
                        type="button"
                        data-clear-selection
                        class="rounded-admin px-2 py-1 text-[13px] font-semibold text-ink-muted transition-colors hover:bg-canvas hover:text-ink focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none"
                    >
                        {{ __('Clear selection') }}
                    </button>

                    <span class="ml-auto flex flex-wrap items-center gap-2">
                        <x-admin.button type="submit" variant="secondary" size="sm" form="orders-print" formaction="{{ route('admin.orders.print.invoice') }}" data-print-invoice>
                            {{ __('Print invoice') }}
                        </x-admin.button>

                        <x-admin.button type="submit" variant="secondary" size="sm" form="orders-print" formaction="{{ route('admin.orders.print.sticker') }}" data-print-sticker>
                            {{ __('Print sticker') }}
                        </x-admin.button>

                        @can('orders.update')
                            <span class="w-40 shrink-0">
                                <x-admin.select
                                    name="status"
                                    form="orders-bulk"
                                    aria-label="{{ __('Status to set') }}"
                                >
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status }}">{{ \Illuminate\Support\Str::headline($status) }}</option>
                                    @endforeach
                                </x-admin.select>
                            </span>

                            <x-admin.button
                                type="submit"
                                variant="secondary"
                                size="sm"
                                form="orders-bulk"
                                formaction="{{ route('admin.orders.bulk.status') }}"
                            >
                                {{ __('Change status') }}
                            </x-admin.button>
                        @endcan

                        {{-- The one destructive bulk action sits behind a step that says what it
                             does and how long the mistake can be undone. --}}
                        @can('orders.delete')
                            <details data-dropdown class="relative">
                                <summary class="inline-flex h-8 cursor-pointer list-none items-center rounded-admin px-3 text-[13px] font-semibold text-danger transition-colors hover:bg-danger-soft focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none [&::-webkit-details-marker]:hidden">
                                    {{ __('Delete') }}
                                </summary>

                                <div class="absolute right-0 z-50 mt-2 w-64 rounded-admin border border-line bg-surface p-4 text-left shadow-card">
                                    <p class="text-[13px] leading-relaxed text-ink-soft">
                                        {{ __('Delete the selected orders? They move to the bin and can be restored for 29 days.') }}
                                    </p>

                                    <div class="mt-3 flex justify-end">
                                        <x-admin.button
                                            type="submit"
                                            variant="danger"
                                            size="sm"
                                            form="orders-bulk"
                                            formaction="{{ route('admin.orders.bulk.delete') }}"
                                        >
                                            {{ __('Delete them') }}
                                        </x-admin.button>
                                    </div>
                                </div>
                            </details>
                        @endcan
                    </span>
                </div>

                {{--
                 | The list twice: a table where there is room for one, and one card per
                 | order where there is not. Both are fed by the same rows and the same
                 | actions component, so a phone and a desk never drift apart.
                --}}
                <x-admin.table :headers="[$selectHeading, __('Invoice'), __('Customer'), __('Product'), __('Money'), __('Placed'), __('Status'), __('Actions')]" class="hidden lg:block">
                    @foreach ($orders as $order)
                        @php
                            $item = $order->items->first();
                            $due = (float) $order->total - (float) $order->paid;
                        @endphp

                        <tr @class(['bg-danger-soft/40' => $order->shipment?->needsAction()])>
                            <x-admin.td @class(['border-l-2 border-l-danger' => $order->shipment?->needsAction()])>
                                <input
                                    type="checkbox"
                                    form="orders-print"
                                    name="ids[]"
                                    value="{{ $order->id }}"
                                    data-order-checkbox
                                    aria-label="{{ __('Print order #:id', ['id' => $order->id]) }}"
                                    class="size-4 shrink-0 rounded-[3px] border border-line-strong [accent-color:var(--color-accent)] focus:ring-2 focus:ring-accent focus:ring-offset-2 focus:ring-offset-canvas focus:outline-none"
                                />
                            </x-admin.td>

                            <x-admin.td numeric>
                                <span class="font-medium">#{{ $order->id }}</span>
                            </x-admin.td>

                            <x-admin.td>
                                <span class="block font-medium text-ink">{{ $order->name }}</span>

                                <a
                                    href="tel:{{ $order->phone }}"
                                    class="mt-0.5 inline-flex items-center gap-1.5 font-mono text-[12px] tabular-nums text-accent transition-colors hover:text-accent-hover focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none"
                                >
                                    <svg viewBox="0 0 20 20" fill="none" aria-hidden="true" class="size-3.5">
                                        <path
                                            d="M6.4 3.5h1.9l1.1 2.9-1.4 1a8.2 8.2 0 0 0 4.1 4.1l1-1.4 2.9 1.1v1.9a1.6 1.6 0 0 1-1.7 1.6A11.4 11.4 0 0 1 4.8 5.2 1.6 1.6 0 0 1 6.4 3.5Z"
                                            stroke="currentColor"
                                            stroke-width="1.5"
                                            stroke-linejoin="round"
                                        />
                                    </svg>

                                    {{ $order->phone }}
                                </a>

                                <span class="mt-1 block max-w-[18rem] text-[12px] leading-relaxed text-ink-muted" title="{{ $order->address }}">
                                    {{ $order->address }}
                                </span>
                            </x-admin.td>

                            <x-admin.td>
                                @if ($item !== null)
                                    <span class="flex items-start gap-3">
                                        @if (($photo = $item->product?->thumbnail()) !== null)
                                            <img
                                                src="{{ $photo->thumbUrl() }}"
                                                alt=""
                                                width="400"
                                                height="400"
                                                loading="lazy"
                                                decoding="async"
                                                class="size-10 shrink-0 rounded-admin border border-line bg-canvas object-cover"
                                            />
                                        @else
                                            <span class="block size-10 shrink-0 rounded-admin border border-dashed border-line" aria-hidden="true"></span>
                                            <span class="sr-only">{{ __('No photo') }}</span>
                                        @endif

                                        <span class="min-w-0">
                                            <span class="block max-w-[16rem] truncate font-medium text-ink" title="{{ $item->name }}">
                                                {{ $item->name }}
                                            </span>

                                            @if ($item->variant_name !== null)
                                                <span class="block text-[12px] text-ink-soft">{{ $item->variant_name }}</span>
                                            @endif

                                            @if ($order->items->count() > 1)
                                                <span class="mt-1 flex">
                                                    <x-admin.badge>{{ __('+:count more', ['count' => $order->items->count() - 1]) }}</x-admin.badge>
                                                </span>
                                            @endif
                                        </span>
                                    </span>
                                @endif
                            </x-admin.td>

                            <x-admin.td numeric>
                                <span class="block"><span class="label-micro text-ink-muted">{{ __('Total') }}</span> <span class="font-medium text-ink">{{ $order->total }}</span></span>

                                <span class="block text-[12px] text-ink-muted"><span class="label-micro">{{ __('Paid') }}</span> {{ $order->paid }}</span>

                                @if ($due > 0)
                                    <span class="block text-[12px] text-danger"><span class="label-micro">{{ __('Due') }}</span> {{ number_format($due, 2, '.', '') }}</span>
                                @else
                                    <span class="block text-[12px] text-ink-muted"><span class="label-micro">{{ __('Due') }}</span> {{ number_format($due, 2, '.', '') }}</span>
                                @endif
                            </x-admin.td>

                            <x-admin.td>
                                <span class="block font-mono text-[13px] tabular-nums text-ink">{{ $order->created_at->format('d M Y') }}</span>
                                <span class="block font-mono text-[12px] tabular-nums text-ink-muted">{{ $order->created_at->format('H:i') }}</span>
                                <span class="block text-[12px] text-ink-muted">{{ $order->admin?->name ?? __('Storefront') }}</span>
                            </x-admin.td>

                            <x-admin.td>
                                <span class="flex flex-wrap items-center gap-1.5">
                                    <x-admin.badge :variant="$order->status === \App\Models\Order::STATUS_NEW ? 'accent' : 'neutral'">
                                        {{ $order->statusLabel() }}
                                    </x-admin.badge>

                                    @if ($order->printed)
                                        <x-admin.badge>{{ __('Printed') }}</x-admin.badge>
                                    @endif
                                </span>

                                {{-- Who carries it, as the courier's own mark when it has one and
                                     its name when it does not, with the id the courier gave. --}}
                                @if ($order->shipment?->isBooked())
                                    <span class="mt-1.5 flex items-center gap-1.5">
                                        @if ($order->shipment->courier?->logoUrl() !== null)
                                            <img
                                                src="{{ $order->shipment->courier->logoUrl() }}"
                                                alt="{{ $order->shipment->courier->name }}"
                                                width="56"
                                                height="19"
                                                loading="lazy"
                                                decoding="async"
                                                class="h-4 w-auto max-w-14 object-contain"
                                            />
                                        @else
                                            <span class="text-[12px] font-medium text-ink-soft">{{ $order->shipment->courier?->name }}</span>
                                        @endif

                                        <span class="font-mono text-[11px] tabular-nums text-ink-muted">{{ $order->shipment->tracking_id }}</span>
                                    </span>
                                @endif

                                @if ($order->shipment?->needsAction())
                                    <a
                                        href="{{ route('admin.orders.edit', $order) }}"
                                        class="mt-1.5 block text-[12px] leading-relaxed font-medium text-danger focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none"
                                    >
                                        {{ __('Courier entry not made — action required') }}
                                    </a>
                                @endif
                            </x-admin.td>

                            <x-admin.td>
                                <x-admin.order-actions :order="$order" :statuses="$statuses" />
                            </x-admin.td>
                        </tr>
                    @endforeach
                </x-admin.table>

                {{--
                 | One order as a card, for the widths a table cannot hold. Everything the
                 | columns carry, stacked: the number and where it stands, what was ordered
                 | and who ordered it, the money, and the same actions the row holds.
                --}}
                <ul class="divide-y divide-line overflow-hidden rounded-admin border border-line bg-surface lg:hidden">
                    @foreach ($orders as $order)
                        @php
                            $item = $order->items->first();
                            $due = (float) $order->total - (float) $order->paid;
                        @endphp

                        <li @class(['space-y-3 p-3 sm:p-4', 'bg-danger-soft/40' => $order->shipment?->needsAction()])>
                            {{-- The same facts the table row carries: the parcel that did not
                                 land, and the one that did. --}}
                            @if ($order->shipment?->needsAction())
                                <a
                                    href="{{ route('admin.orders.edit', $order) }}"
                                    class="block text-[12px] leading-relaxed font-medium text-danger focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none"
                                >
                                    {{ __('Courier entry not made — action required') }}
                                </a>
                            @endif

                            @if ($order->shipment?->isBooked())
                                <span class="flex items-center gap-1.5">
                                    @if ($order->shipment->courier?->logoUrl() !== null)
                                        <img
                                            src="{{ $order->shipment->courier->logoUrl() }}"
                                            alt="{{ $order->shipment->courier->name }}"
                                            width="56"
                                            height="19"
                                            loading="lazy"
                                            decoding="async"
                                            class="h-4 w-auto max-w-14 object-contain"
                                        />
                                    @else
                                        <span class="text-[12px] font-medium text-ink-soft">{{ $order->shipment->courier?->name }}</span>
                                    @endif

                                    <span class="font-mono text-[11px] tabular-nums text-ink-muted">{{ $order->shipment->tracking_id }}</span>
                                </span>
                            @endif

                            <div class="flex items-start justify-between gap-3">
                                <span class="flex items-center gap-3">
                                    <input
                                        type="checkbox"
                                        form="orders-print"
                                        name="ids[]"
                                        value="{{ $order->id }}"
                                        data-order-checkbox
                                        aria-label="{{ __('Print order #:id', ['id' => $order->id]) }}"
                                        class="size-4 shrink-0 rounded-[3px] border border-line-strong [accent-color:var(--color-accent)] focus:ring-2 focus:ring-accent focus:ring-offset-2 focus:ring-offset-canvas focus:outline-none"
                                    />

                                    <span class="font-mono text-[13px] font-semibold tabular-nums text-ink">#{{ $order->id }}</span>
                                </span>

                                <span class="flex flex-wrap items-center justify-end gap-1.5">
                                    <x-admin.badge :variant="$order->status === \App\Models\Order::STATUS_NEW ? 'accent' : 'neutral'">{{ $order->statusLabel() }}</x-admin.badge>

                                    @if ($order->printed)
                                        <x-admin.badge>{{ __('Printed') }}</x-admin.badge>
                                    @endif
                                </span>
                            </div>

                            <div class="flex items-start gap-3">
                                @if (($photo = $item?->product?->thumbnail()) !== null)
                                    <img
                                        src="{{ $photo->thumbUrl() }}"
                                        alt=""
                                        width="400"
                                        height="400"
                                        loading="lazy"
                                        decoding="async"
                                        class="size-10 shrink-0 rounded-admin border border-line bg-canvas object-cover"
                                    />
                                @else
                                    <span class="block size-10 shrink-0 rounded-admin border border-dashed border-line" aria-hidden="true"></span>
                                @endif

                                <span class="min-w-0 flex-1">
                                    @if ($item !== null)
                                        <span class="block font-medium text-ink">{{ $item->name }}</span>

                                        @if ($item->variant_name !== null)
                                            <span class="block text-[12px] text-ink-soft">{{ $item->variant_name }}</span>
                                        @endif

                                        @if ($order->items->count() > 1)
                                            <span class="mt-1 flex">
                                                <x-admin.badge>{{ __('+:count more', ['count' => $order->items->count() - 1]) }}</x-admin.badge>
                                            </span>
                                        @endif
                                    @endif

                                    <span class="mt-1.5 block font-medium text-ink">{{ $order->name }}</span>

                                    {{-- A number on a phone is for tapping. --}}
                                    <a
                                        href="tel:{{ $order->phone }}"
                                        class="mt-0.5 inline-flex items-center gap-1.5 font-mono text-[12px] tabular-nums text-accent transition-colors hover:text-accent-hover focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none"
                                    >
                                        <svg viewBox="0 0 20 20" fill="none" aria-hidden="true" class="size-3.5">
                                            <path d="M6.4 3.5h1.9l1.1 2.9-1.4 1a8.2 8.2 0 0 0 4.1 4.1l1-1.4 2.9 1.1v1.9a1.6 1.6 0 0 1-1.7 1.6A11.4 11.4 0 0 1 4.8 5.2 1.6 1.6 0 0 1 6.4 3.5Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
                                        </svg>

                                        {{ $order->phone }}
                                    </a>

                                    <span class="mt-1 line-clamp-2 block text-[12px] leading-relaxed text-ink-muted">{{ $order->address }}</span>
                                </span>
                            </div>

                            <dl class="flex flex-wrap items-baseline gap-x-4 gap-y-1 border-t border-line pt-3 font-mono text-[13px] tabular-nums">
                                <div class="flex items-baseline gap-1.5">
                                    <dt class="label-micro text-ink-muted">{{ __('Total') }}</dt>
                                    <dd class="text-ink">{{ $order->total }}</dd>
                                </div>

                                <div class="flex items-baseline gap-1.5">
                                    <dt class="label-micro text-ink-muted">{{ __('Paid') }}</dt>
                                    <dd class="text-ink-soft">{{ $order->paid }}</dd>
                                </div>

                                <div class="flex items-baseline gap-1.5">
                                    <dt class="label-micro text-ink-muted">{{ __('Due') }}</dt>
                                    <dd class="{{ $due > 0 ? 'text-danger' : 'text-ink-muted' }}">{{ number_format($due, 2, '.', '') }}</dd>
                                </div>

                                <div class="ml-auto text-[12px] text-ink-muted">{{ $order->created_at->format('d M Y, H:i') }}</div>
                            </dl>

                            <x-admin.order-actions :order="$order" :statuses="$statuses" />
                        </li>
                    @endforeach
                </ul>

                {{--
                 | Add comment. One box serves every row: the row names the order whose record
                 | the line lands in, so a full list does not carry a form per row.
                 --}}
                <dialog
                    data-comment-dialog
                    data-reopen-url="{{ session('comment_order') ? route('admin.orders.comment', session('comment_order')) : '' }}"
                    data-reopen-subject="{{ session('comment_order') ? __('Order #:id', ['id' => session('comment_order')]) : '' }}"
                    aria-labelledby="comment-dialog-title"
                    class="m-auto w-[min(30rem,calc(100vw-2rem))] rounded-admin border border-line bg-surface p-0 text-ink backdrop:bg-ink/40"
                >
                    <form method="POST" action="" data-comment-form>
                        @csrf

                        <div class="border-b border-line px-4 py-3">
                            <h2 id="comment-dialog-title" class="text-[15px] font-semibold tracking-[-0.01em] text-ink">
                                {{ __('Add comment') }}
                                <span data-comment-subject class="text-ink-muted"></span>
                            </h2>
                        </div>

                        <div class="p-4">
                            <x-admin.field :label="__('Comment')" name="comment-dialog" :error="$errors->first('comment') ?: null">
                                <x-admin.textarea
                                    id="comment-dialog"
                                    name="comment"
                                    rows="4"
                                    required
                                    maxlength="1000"
                                    placeholder="{{ __('Called the customer, agreed to deliver tomorrow.') }}"
                                >{{ old('comment') }}</x-admin.textarea>
                            </x-admin.field>
                        </div>

                        <div class="flex justify-end gap-2 border-t border-line px-4 py-3">
                            <x-admin.button type="button" variant="quiet" size="sm" data-comment-close>{{ __('Cancel') }}</x-admin.button>
                            <x-admin.button type="submit" size="sm">{{ __('Add comment') }}</x-admin.button>
                        </div>
                    </form>
                </dialog>

                {{-- Where the order has been. The row hands its steps over when this opens. --}}
                <dialog
                    data-history-dialog
                    aria-labelledby="history-dialog-title"
                    class="m-auto w-[min(32rem,calc(100vw-2rem))] rounded-admin border border-line bg-surface p-0 text-ink backdrop:bg-ink/40"
                >
                    <div class="flex items-center justify-between gap-3 border-b border-line px-4 py-3">
                        <h2 id="history-dialog-title" class="text-[15px] font-semibold tracking-[-0.01em] text-ink">
                            {{ __('Order history') }}
                            <span data-history-subject class="text-ink-muted"></span>
                        </h2>

                        <button
                            type="button"
                            data-history-close
                            class="rounded-admin px-2 py-1 text-[13px] font-semibold text-ink-soft transition-colors hover:bg-canvas hover:text-ink focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none"
                        >
                            {{ __('Done') }}
                        </button>
                    </div>

                    <ol data-history-list class="max-h-[26rem] space-y-4 overflow-y-auto p-4"></ol>

                    <p data-history-empty hidden class="p-4 text-[13px] text-ink-muted">{{ __('No status changes yet.') }}</p>
                </dialog>

                {{ $orders->links('admin.pagination') }}
            </div>
        @endif

        <script>
            (() => {
                const panel = document.querySelector('[data-orders-filters]');

                if (!panel) {
                    return;
                }

                const hasQuery = new URLSearchParams(window.location.search).toString() !== '';
                const desktop = window.matchMedia('(min-width: 1024px)');

                const sync = () => {
                    if (desktop.matches) {
                        panel.open = true;

                        return;
                    }

                    if (!hasQuery) {
                        panel.open = false;
                    }
                };

                sync();
                desktop.addEventListener('change', sync);
            })();
        </script>
    </div>
</x-layouts.admin>
