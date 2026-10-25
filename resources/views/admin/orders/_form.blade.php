{{--
 | The order form, shared by a new order and an existing one.
 |
 | Two columns: the customer and the order's own state on the left, what the order holds
 | and what it costs on the right. The catalog is not a column of its own — it is summoned
 | in a dialog when the order needs another product.
 |
 | The filter form is a sibling of the order form: a <form> inside a <form> is dropped by
 | the HTML parser along with every control after it. The filter's controls therefore reach
 | this empty form with `form="product-filter"`, and the query it carries stays in the URL.
--}}
<form id="product-filter" method="GET" action="{{ url()->current() }}"></form>

{{-- The failed-shipment actions belong to forms of their own: a <form> inside the order
     form is dropped by the HTML parser along with every control after it. Their fields
     reach these empty forms with `form="…"`. --}}
@if ($shipment !== null && ! $shipment->isBooked() && $order !== null)
    <form id="shipment-retry" method="POST" action="{{ route('admin.orders.shipment.retry', $order) }}">
        @csrf
    </form>

    <form id="shipment-tracking" method="POST" action="{{ route('admin.orders.shipment.tracking', $order) }}">
        @csrf
        @method('PUT')
    </form>
@endif

@if ($shipment?->isBooked() && $order !== null)
    <form id="shipment-remove" method="POST" action="{{ route('admin.orders.shipment.remove', $order) }}">
        @csrf
        @method('DELETE')
    </form>
@endif

<form id="order-form" method="POST" action="{{ $action }}" class="space-y-6">
    @csrf

    @if ($method !== 'POST')
        @method($method)
    @endif

    @if ($errors->has('items'))
        <x-admin.alert variant="danger">{{ $errors->first('items') }}</x-admin.alert>
    @endif

    {{--
     | Two columns from `lg` up. The single-column case is spelled out as `minmax(0,1fr)`
     | rather than left to `auto`, because a grid item's automatic minimum is its content:
     | without it the form refuses to shrink below the widest thing in it and runs off a
     | phone screen instead of wrapping.
    --}}
    <div class="grid grid-cols-[minmax(0,1fr)] gap-6 lg:grid-cols-[minmax(0,24rem)_minmax(0,1fr)]">
        <div class="min-w-0 space-y-6">
            @include('admin.orders._customer')

            @include('admin.orders._details')
        </div>

        <div class="min-w-0 space-y-6">
            @include('admin.orders._lines')
        </div>
    </div>

    <div data-save-bar class="sticky bottom-0 z-10 flex flex-wrap items-center gap-3 border-t border-line bg-canvas py-4">
        <x-admin.button type="submit">{{ $submitLabel }}</x-admin.button>
        <x-admin.button :href="route('admin.orders.index')" variant="quiet">{{ __('Cancel') }}</x-admin.button>

        <span data-dirty-note hidden class="label-micro ml-auto text-warning">{{ __('Unsaved changes') }}</span>
    </div>
</form>

@include('admin.orders._products')
