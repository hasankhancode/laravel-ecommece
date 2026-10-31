@props(['id', 'title', 'subtitle' => null, 'href' => null, 'linkLabel' => null])

<div {{ $attributes->merge(['class' => 'relative flex flex-col items-center pb-1 text-center']) }}>
    <div class="relative inline-block">
        <h2 id="{{ $id }}" class="font-display text-[19px] font-medium leading-tight tracking-[-0.01em] text-[var(--store-ink)] sm:text-[23px] lg:text-[26px]">
            {{ $title }}
        </h2>
        <span
            class="absolute -bottom-2 left-1/2 h-[3px] w-10 -translate-x-1/2 rounded-full bg-accent sm:w-14"
            aria-hidden="true"
        ></span>
    </div>

    @if (filled($subtitle))
        <p class="mt-4 max-w-[54ch] text-[13px] leading-relaxed text-ink-soft sm:text-[14px]">
            {{ $subtitle }}
        </p>
    @endif

    @if (filled($href))
        <a
            href="{{ $href }}"
            class="mt-3.5 inline-flex items-center gap-1.5 text-[12px] font-semibold text-accent transition-colors hover:text-accent-hover hover:underline hover:underline-offset-4 sm:absolute sm:right-0 sm:top-1/2 sm:mt-0 sm:-translate-y-1/2 sm:text-[12.5px]"
        >
            {{ $linkLabel ?? __('View all') }}
            <x-frontend.icon name="arrow" :size="14" />
        </a>
    @endif
</div>
