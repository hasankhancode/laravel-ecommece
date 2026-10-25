@props([
    'label',
    'name' => null,
    'id' => null,
    'value' => '1',
    'checked' => false,
    'disabled' => false,
    'layout' => 'inline',
])

@php
    $id ??= $name;
    $row = $layout === 'row';
@endphp

<label
    for="{{ $id }}"
    {{ $attributes->class([
        $row
            ? 'flex w-full flex-row-reverse items-center justify-between gap-3 py-2.5'
            : 'inline-flex items-start gap-2.5',
        'select-none',
        'cursor-pointer' => ! $disabled,
        'cursor-not-allowed opacity-60' => $disabled,
    ]) }}
>
    <input
        type="checkbox"
        id="{{ $id }}"
        @if ($name !== null) name="{{ $name }}" @endif
        value="{{ $value }}"
        @checked($checked)
        @disabled($disabled)
        class="{{ $row ? 'size-[18px]' : 'mt-0.5 size-4' }} shrink-0 rounded-[3px] border border-line-strong [accent-color:var(--color-accent)] focus:ring-2 focus:ring-accent focus:ring-offset-2 focus:ring-offset-canvas focus:outline-none"
    />

    <span class="{{ $row ? 'text-[14px] text-ink' : 'text-[13px] leading-snug text-ink-soft' }}">{{ $label }}</span>
</label>
