@props(['title', 'description' => null])

<div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-4">
    <div class="space-y-1">
        <h1 class="text-[20px] leading-tight font-semibold tracking-[-0.01em] text-ink">{{ $title }}</h1>

        @if ($description !== null)
            <p class="max-w-[65ch] text-[13px] leading-relaxed text-ink-muted">{{ $description }}</p>
        @endif
    </div>

    @if (isset($actions))
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endif
</div>
