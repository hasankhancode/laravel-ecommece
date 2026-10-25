@props(['title' => null, 'description' => null])

<section {{ $attributes->class(['rounded-admin border border-line bg-surface']) }}>
    @if ($title !== null)
        <div class="flex items-start justify-between gap-3 border-b border-line px-5 py-4">
            <div class="min-w-0">
                <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink">{{ $title }}</h2>

                @if ($description !== null)
                    <p class="mt-1 max-w-[65ch] text-[13px] leading-relaxed text-ink-muted">{{ $description }}</p>
                @endif
            </div>

            @if (isset($actions))
                <div class="shrink-0">{{ $actions }}</div>
            @endif
        </div>
    @endif

    <div class="p-5">{{ $slot }}</div>
</section>
