<x-layouts.admin :title="$page->title">
    <div class="space-y-6">
        <x-admin.page-header :title="$page->title">
            <x-slot:actions>
                <x-admin.button :href="route('admin.settings.pages.index')" variant="quiet" size="sm">
                    {{ __('All pages') }}
                </x-admin.button>
            </x-slot:actions>
        </x-admin.page-header>

        <form method="POST" action="{{ $action }}" class="mx-auto max-w-[52rem] space-y-6">
            @csrf
            @method('PUT')

            <x-admin.card :title="__('Content')">
                <x-admin.editor
                    id="content"
                    name="content"
                    :value="old('content', $page->content)"
                    :placeholder="__('Write this page')"
                />

                @if ($errors->has('content'))
                    <p class="mt-1 text-[13px] leading-relaxed text-danger">{{ $errors->first('content') }}</p>
                @endif
            </x-admin.card>

            <div class="flex items-center gap-2">
                <x-admin.button type="submit">{{ __('Save page') }}</x-admin.button>
                <x-admin.button :href="route('admin.settings.pages.index')" variant="quiet">{{ __('Cancel') }}</x-admin.button>
            </div>
        </form>
    </div>
</x-layouts.admin>
