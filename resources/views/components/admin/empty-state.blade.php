@props(['title', 'description' => null])

<div class="rounded-admin border border-line bg-surface px-6 py-12 text-center">
    <p class="text-[15px] font-medium text-ink">{{ $title }}</p>

    @if ($description !== null)
        <p class="mx-auto mt-1 max-w-[46ch] text-[13px] leading-relaxed text-ink-muted">{{ $description }}</p>
    @endif

    @if (isset($actions))
        <div class="mt-4 flex justify-center gap-2">{{ $actions }}</div>
    @endif
</div>
