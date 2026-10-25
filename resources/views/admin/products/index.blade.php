<x-layouts.admin :title="__('Products')">
    <div class="space-y-6">
        <x-admin.page-header :title="__('Products')">
            <x-slot:actions>
                <form method="GET" action="{{ route('admin.products.index') }}" class="flex items-center gap-2">
                    <x-admin.input
                        name="search"
                        type="search"
                        size="sm"
                        class="w-52"
                        :value="$search"
                        placeholder="{{ __('Search products') }}"
                        :aria-label="__('Search products')"
                    />

                    <x-admin.button type="submit" variant="secondary" size="sm">{{ __('Search') }}</x-admin.button>
                </form>

                <x-admin.button :href="route('admin.products.create')" size="sm">{{ __('Add product') }}</x-admin.button>
            </x-slot:actions>
        </x-admin.page-header>

        @if ($products->isEmpty())
            <x-admin.empty-state
                :title="$search !== '' ? __('No products match this search.') : __('No products yet.')"
            >
                <x-slot:actions>
                    @if ($search !== '')
                        <x-admin.button :href="route('admin.products.index')" variant="secondary" size="sm">{{ __('Clear search') }}</x-admin.button>
                    @else
                        <x-admin.button :href="route('admin.products.create')" size="sm">{{ __('Add product') }}</x-admin.button>
                    @endif
                </x-slot:actions>
            </x-admin.empty-state>
        @else
            <div class="space-y-4">
                <x-admin.table :headers="[__('Product'), __('Category'), __('Price'), __('Flags'), __('Actions')]">
                    @foreach ($products as $product)
                        <tr>
                            <x-admin.td>
                                <span class="flex items-start gap-3">
                                    @if (($thumbnail = $product->thumbnail()) !== null)
                                        <img
                                            src="{{ $thumbnail->thumbUrl() }}"
                                            alt=""
                                            width="400"
                                            height="400"
                                            loading="lazy"
                                            decoding="async"
                                            class="size-12 shrink-0 rounded-admin border border-line bg-canvas object-cover"
                                        />
                                    @else
                                        <span class="block size-12 shrink-0 rounded-admin border border-dashed border-line" aria-hidden="true"></span>
                                        <span class="sr-only">{{ __('No photo') }}</span>
                                    @endif

                                    <span class="min-w-0">
                                        <span class="block font-medium text-ink">{{ $product->name }}</span>

                                        @if ($product->sku !== null)
                                            <span class="block font-mono text-[12px] text-ink-muted">{{ $product->sku }}</span>
                                        @endif
                                    </span>
                                </span>
                            </x-admin.td>

                            <x-admin.td muted>{{ $product->category?->name ?? __('Uncategorised') }}</x-admin.td>

                            <x-admin.td numeric>
                                <span class="block">{{ $product->price }}</span>

                                @if ($product->isDiscounted())
                                    <span class="block font-mono text-[12px] text-ink-muted line-through">{{ $product->original_price }}</span>
                                @endif
                            </x-admin.td>

                            <x-admin.td>
                                <span class="flex flex-wrap gap-1.5">
                                    <x-admin.badge :variant="$product->published ? 'accent' : 'neutral'">
                                        {{ $product->published ? __('Published') : __('Draft') }}
                                    </x-admin.badge>

                                    @unless ($product->in_stock)
                                        <x-admin.badge>{{ __('Out of stock') }}</x-admin.badge>
                                    @endunless

                                    @if ($product->free_delivery)
                                        <x-admin.badge>{{ __('Free delivery') }}</x-admin.badge>
                                    @endif
                                </span>
                            </x-admin.td>

                            <x-admin.td>
                                <div class="flex items-center justify-end gap-1">
                                    <x-admin.button :href="route('admin.products.edit', $product)" variant="quiet" size="sm">{{ __('Edit') }}</x-admin.button>

                                    <x-admin.delete-action :action="route('admin.products.destroy', $product)" :subject="$product->name" />
                                </div>
                            </x-admin.td>
                        </tr>
                    @endforeach
                </x-admin.table>

                {{ $products->links('admin.pagination') }}
            </div>
        @endif
    </div>
</x-layouts.admin>
