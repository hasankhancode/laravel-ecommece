@props([
    'invalid' => false,
])

<textarea @if ($invalid) aria-invalid="true" @endif {{ $attributes->class([
    'block w-full rounded-admin border bg-surface px-3 py-2.5 text-[15px] text-ink',
    'placeholder:text-ink-muted',
    'transition-colors duration-150',
    'focus:border-accent focus:ring-[3px] focus:ring-accent/20 focus:outline-none',
    'disabled:cursor-not-allowed disabled:bg-canvas disabled:text-ink-muted',
    $invalid ? 'border-danger focus:border-danger focus:ring-danger/20' : 'border-line-strong hover:border-ink-muted',
]) }}>{{ $slot }}</textarea>
