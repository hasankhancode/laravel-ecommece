@props(['numeric' => false, 'muted' => false])

<td {{ $attributes->class([
    'px-4 py-3 align-top text-[13px]',
    'font-mono tabular-nums' => $numeric,
    'text-ink-muted' => $muted,
    'text-ink-soft' => ! $muted,
]) }}>{{ $slot }}</td>
