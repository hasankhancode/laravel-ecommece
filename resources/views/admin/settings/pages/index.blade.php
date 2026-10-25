<x-layouts.admin :title="__('Pages')">
    <div class="space-y-6">
        <x-admin.page-header :title="__('Pages')" />

        <x-admin.table :headers="[__('Page'), __('Address'), __('Written'), __('Actions')]">
            @foreach ($pages as $page)
                <tr>
                    <x-admin.td>
                        <span class="block font-medium text-ink">{{ $page->title }}</span>
                    </x-admin.td>

                    <x-admin.td>
                        <span class="font-mono text-[12px] text-ink-muted">/{{ $page->slug }}</span>
                    </x-admin.td>

                    <x-admin.td>
                        @if ($page->hasContent())
                            <span class="font-mono text-[13px] tabular-nums text-ink-soft">{{ $page->updated_at?->format('d M Y') }}</span>
                        @else
                            <span class="text-[13px] text-ink-muted">{{ __('Not written yet') }}</span>
                        @endif
                    </x-admin.td>

                    <x-admin.td>
                        <div class="flex items-center justify-end">
                            @can('settings.update')
                                <x-admin.button :href="route('admin.settings.pages.edit', $page)" variant="quiet" size="sm">
                                    {{ $page->hasContent() ? __('Edit') : __('Write') }}
                                </x-admin.button>
                            @endcan
                        </div>
                    </x-admin.td>
                </tr>
            @endforeach
        </x-admin.table>
    </div>
</x-layouts.admin>
