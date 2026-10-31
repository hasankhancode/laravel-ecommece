@php
    $settings = \App\Models\Setting::current();
    $digits = fn (?string $number): string => preg_replace('/\D+/', '', (string) $number) ?? '';
    $whatsapp = $settings->whatsapp_number ?: $settings->contact_phone;
@endphp

<x-layouts.frontend
    :title="$page->title"
    :description="filled($page->content) ? \Illuminate\Support\Str::limit(strip_tags($page->content), 155) : null"
>
    <section class="mx-auto w-full max-w-[1440px] px-3 pt-4 pb-10 sm:px-5 lg:px-10 lg:pt-6">
        <nav aria-label="{{ __('Breadcrumb') }}" class="flex flex-wrap items-center gap-1 text-[12px] text-ink-muted">
            <a href="{{ route('home') }}" class="transition-colors hover:text-accent">{{ __('Home') }}</a>
            <span aria-hidden="true">›</span>
            <span class="text-ink">{{ $page->title }}</span>
        </nav>

        <article class="mt-3 border border-line bg-white p-5 sm:p-7 lg:p-9">
            <h1 class="text-[26px] font-semibold leading-tight tracking-[-0.01em] text-[var(--store-ink)] sm:text-[30px]">
                {{ $page->title }}
            </h1>

            @if ($page->hasContent())
                <div class="mt-4 max-w-[72ch] text-[14px] leading-[1.8] text-ink-soft [&_a]:text-accent [&_a]:underline [&_a]:underline-offset-2 [&_blockquote]:my-4 [&_blockquote]:border-l-2 [&_blockquote]:border-accent/40 [&_blockquote]:pl-4 [&_blockquote]:text-ink-soft [&_blockquote]:italic [&_div]:mb-2 [&_h1]:mt-6 [&_h1]:mb-2 [&_h1]:text-[22px] [&_h1]:font-semibold [&_h1]:text-ink [&_h2]:mt-6 [&_h2]:mb-2 [&_h2]:text-[17px] [&_h2]:font-semibold [&_h2]:text-ink [&_h3]:mt-5 [&_h3]:mb-2 [&_h3]:text-[15px] [&_h3]:font-semibold [&_h3]:text-ink [&_h4]:mt-4 [&_h4]:mb-2 [&_h4]:text-[14px] [&_h4]:font-semibold [&_h4]:text-ink [&_hr]:my-5 [&_hr]:border-line [&_img]:my-4 [&_img]:h-auto [&_img]:max-w-full [&_img]:rounded-md [&_li]:mb-1.5 [&_ol]:mb-3 [&_ol]:list-decimal [&_ol]:pl-5 [&_p]:mb-3 [&_strong]:font-semibold [&_strong]:text-ink [&_table]:my-4 [&_table]:w-full [&_table]:border-collapse [&_td]:border-b [&_td]:border-line [&_td]:px-3 [&_td]:py-2 [&_th]:border-b [&_th]:border-line [&_th]:px-3 [&_th]:py-2 [&_th]:text-left [&_th]:font-semibold [&_th]:text-ink [&_ul]:mb-3 [&_ul]:list-disc [&_ul]:pl-5">
                    {!! $page->content !!}
                </div>
            @else
                <div class="mt-4 max-w-[60ch]">
                    <p class="text-[14px] leading-relaxed text-ink-soft">
                        {{ __('This page is being prepared. For help right now, message us on WhatsApp or call the shop.') }}
                    </p>

                    <div class="mt-4 flex flex-wrap gap-2.5">
                        @if (filled($whatsapp))
                            <a
                                href="https://wa.me/{{ $digits($whatsapp) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-10 items-center gap-2 bg-accent px-4 text-[12px] font-semibold uppercase tracking-[0.06em] text-white transition-colors hover:bg-accent-hover"
                            >
                                <x-frontend.icon name="whatsapp" :size="16" />
                                {{ __('WhatsApp') }}
                            </a>
                        @endif

                        @if (filled($settings->contact_phone))
                            <a
                                href="tel:{{ $digits($settings->contact_phone) }}"
                                class="inline-flex min-h-10 items-center gap-2 border border-line-strong bg-white px-4 text-[12px] font-semibold uppercase tracking-[0.06em] text-ink transition-colors hover:border-accent hover:text-accent"
                            >
                                <x-frontend.icon name="phone" :size="16" />
                                {{ __('Call us') }}
                            </a>
                        @endif
                    </div>
                </div>
            @endif
        </article>
    </section>
</x-layouts.frontend>
