@php
    $admin = auth('admin')->user();

    $position = $admin?->position ?: __('Administrator');

    $initial = str($admin?->name ?? 'A')->squish()->substr(0, 1)->upper();
@endphp

<details data-dropdown class="group relative">
    <summary class="flex cursor-pointer items-center gap-2.5 rounded-admin py-1.5 pr-2 pl-1.5 transition-colors hover:bg-accent-soft focus:outline-none focus-visible:ring-[3px] focus-visible:ring-accent/25">
        <span class="flex size-8 shrink-0 items-center justify-center rounded-admin bg-accent-soft font-mono text-[12px] font-semibold text-accent-deep" aria-hidden="true">
            {{ $initial }}
        </span>

        <span class="text-left">
            <span class="block max-w-[9rem] truncate text-[13px] leading-tight font-medium text-ink sm:max-w-[12rem]">{{ $admin?->name }}</span>
            <span class="block max-w-[9rem] truncate text-[12px] leading-tight text-ink-muted sm:max-w-[12rem]">{{ $position }}</span>
        </span>

        <svg viewBox="0 0 20 20" fill="none" aria-hidden="true" class="size-3.5 shrink-0 text-ink-muted transition-transform duration-150 group-open:rotate-180">
            <path d="M5 7.5 10 12.5 15 7.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
    </summary>

    <div class="absolute right-0 z-50 mt-2 w-56 rounded-admin border border-line bg-surface p-1 shadow-card">
        <a href="{{ route('admin.profile.edit') }}" class="block rounded-admin px-3 py-2 text-[13px] text-ink-soft transition-colors hover:bg-canvas focus:outline-none focus-visible:ring-[3px] focus-visible:ring-accent/25">
            {{ __('Profile') }}
        </a>

        <div class="my-1 h-px bg-line"></div>

        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf

            <button type="submit" class="block w-full rounded-admin px-3 py-2 text-left text-[13px] text-ink-soft transition-colors hover:bg-canvas focus:outline-none focus-visible:ring-[3px] focus-visible:ring-accent/25">
                {{ __('Log out') }}
            </button>
        </form>
    </div>
</details>
