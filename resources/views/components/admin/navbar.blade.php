@props(['title' => null])

<header class="flex h-14 shrink-0 items-center justify-between gap-4 border-b border-line bg-canvas px-5 lg:px-8">
    <div class="flex min-w-0 items-center gap-2">
        <button
            type="button"
            data-sidebar-toggle
            aria-controls="admin-sidebar"
            aria-expanded="false"
            aria-label="{{ __('Open navigation') }}"
            class="-ml-2 flex size-9 shrink-0 items-center justify-center rounded-admin text-ink-soft transition-colors hover:bg-accent-soft hover:text-accent-hover focus:outline-none focus-visible:ring-[3px] focus-visible:ring-accent/25 lg:hidden"
        >
            <svg viewBox="0 0 20 20" fill="none" aria-hidden="true" class="size-5">
                <path d="M3 6h14M3 10h14M3 14h14" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
            </svg>
        </button>

        @if ($title !== null)
            <span class="label-micro truncate text-ink-muted">{{ $title }}</span>
        @endif
    </div>

    <x-admin.profile-menu />
</header>
