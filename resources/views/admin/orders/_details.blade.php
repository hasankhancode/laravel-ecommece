<x-admin.card :title="__('Order')">
    <div class="space-y-5">
        <x-admin.field :label="__('Status')" name="status">
            <x-admin.select
                id="status"
                name="status"
                :invalid="$errors->has('status')"
                aria-describedby="status-error"
            >
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected(old('status', $order?->status ?? \App\Models\Order::STATUS_NEW) === $status)>
                        {{ \Illuminate\Support\Str::headline($status) }}
                    </option>
                @endforeach
            </x-admin.select>
        </x-admin.field>

        @include('admin.orders._courier')

        @if ($order?->coupon_id !== null)
            <x-admin.field :label="__('Coupon')" name="coupon">
                <p class="text-[13.5px] text-ink">
                    <span class="font-mono font-semibold">{{ $order->coupon?->code ?? '—' }}</span>
                    @if ($order->coupon !== null)
                        <span class="text-ink-muted">· {{ $order->coupon->discountLabel() }}</span>
                    @endif
                </p>
            </x-admin.field>
        @endif

        <x-admin.field :label="__('Note')" name="note">
            <x-admin.textarea
                id="note"
                name="note"
                rows="3"
                :invalid="$errors->has('note')"
                aria-describedby="note-error"
                placeholder="{{ __('Anything the delivery needs to know') }}"
            >{{ old('note', $order?->note) }}</x-admin.textarea>
        </x-admin.field>
    </div>
</x-admin.card>
