@props([
    'action',
    'subject',
    'inline' => false,
])

<details data-dropdown class="group {{ $inline ? 'block' : 'relative inline-block text-left' }}">
    <summary class="inline-flex h-8 items-center rounded-admin px-3 text-[13px] font-semibold text-danger transition-colors hover:bg-danger-soft focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none">
        {{ __('Delete') }}
    </summary>

    <div class="{{ $inline
        ? 'mt-2 rounded-admin border border-line bg-canvas p-4 text-left'
        : 'absolute right-0 z-50 mt-2 w-64 rounded-admin border border-line bg-surface p-4 text-left shadow-card' }}">
        <p class="text-[13px] leading-relaxed text-ink-soft">
            {{ __('Delete :subject? This cannot be undone.', ['subject' => $subject]) }}
        </p>

        <form method="POST" action="{{ $action }}" class="mt-3 flex justify-end">
            @csrf
            @method('DELETE')

            <x-admin.button type="submit" variant="danger" size="sm">{{ __('Delete') }}</x-admin.button>
        </form>
    </div>
</details>
