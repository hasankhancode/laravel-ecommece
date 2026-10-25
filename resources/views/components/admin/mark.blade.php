@props(['name' => null])

@php
    // The monogram is the first letter of whatever the shop is called, so it agrees with the
    // title and the wordmark beside it rather than spelling the framework's name.
    $initial = str($name ?? config('app.name', 'Laravel'))->squish()->substr(0, 1)->upper();
@endphp

<span {{ $attributes->class([
    'inline-flex size-9 shrink-0 items-center justify-center rounded-admin bg-accent-soft',
    'font-mono text-[13px] font-semibold text-accent-deep',
]) }} aria-hidden="true">
    {{ $initial }}
</span>
