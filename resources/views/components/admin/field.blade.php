@props([
    'label',
    'name' => null,
    'hint' => null,
    'error' => null,
])

@php
    if ($error === null && $name !== null && $errors->has($name)) {
        $error = $errors->first($name);
    }

    $errorId = $name !== null ? $name.'-error' : null;
@endphp

<div {{ $attributes->class(['space-y-1.5']) }}>
    <div class="flex items-baseline justify-between gap-3">
        <label for="{{ $name }}" class="text-[13px] font-medium text-ink">{{ $label }}</label>

        @if ($hint !== null)
            <span class="label-micro text-ink-muted">{{ $hint }}</span>
        @endif
    </div>

    {{ $slot }}

    @if ($errorId !== null)
        <p id="{{ $errorId }}" @if ($error === null) hidden @endif class="text-[13px] leading-relaxed text-danger">
            {{ $error }}
        </p>
    @endif
</div>
