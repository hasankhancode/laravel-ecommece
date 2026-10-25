@props([])

<span {{ $attributes->class(['font-mono text-[12px] tabular-nums text-ink-muted']) }}>
    <time datetime="{{ now()->toIso8601String() }}" data-local-clock>{{ now()->format('H:i:s') }}</time>
</span>
