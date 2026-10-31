@props(['value' => null])

<form
    {{ $attributes->merge(['class' => 'flex h-10 w-full items-stretch overflow-hidden border border-line-strong bg-white transition-[border-color,box-shadow] focus-within:border-accent focus-within:ring-2 focus-within:ring-accent/15 md:h-11']) }}
    action="{{ route('frontend.search') }}"
    method="GET"
    role="search"
>
    <span class="inline-flex shrink-0 items-center pl-3.5 text-ink-muted" aria-hidden="true">
        <x-frontend.icon name="search" :size="18" />
    </span>

    <input
        type="search"
        name="q"
        value="{{ $value ?? request('q') }}"
        placeholder="{{ __('Search products') }}"
        aria-label="{{ __('Search products') }}"
        maxlength="120"
        autocomplete="off"
        enterkeyhint="search"
        class="h-full w-full min-w-0 appearance-none border-0 bg-transparent px-2.5 text-[13.5px] text-ink outline-none placeholder:text-ink-muted"
    >

    <button
        type="submit"
        aria-label="{{ __('Search') }}"
        class="inline-flex shrink-0 items-center justify-center border-l border-line-strong bg-accent px-4 text-white transition-colors hover:bg-accent-hover md:px-5"
    >
        <x-frontend.icon name="arrow" :size="18" />
    </button>
</form>
