@props(['settings', 'categories'])

@php
    $digits = fn (?string $number): string => preg_replace('/\D+/', '', (string) $number) ?? '';
    $phone = $settings->contact_phone;
    $email = $settings->contact_email;
    $whatsapp = $settings->whatsapp_number ?: $phone;
    $address = $settings->business_address;
    $paymentStrip = public_path('images/payments/pay-with-600.png');
    $hasContact = filled($phone) || filled($email);
    $socialLinks = $settings->socialLinks();
@endphp

<footer class="store-footer">
    <div class="store-footer-inner">
        <div class="store-footer-top">
            <div class="store-footer-masthead">
                @if ($settings->logoUrl())
                    <img
                        src="{{ $settings->logoUrl() }}"
                        alt="{{ $settings->shopName() }}"
                        width="200"
                        height="60"
                        loading="lazy"
                        decoding="async"
                        class="store-footer-logo"
                    >
                @else
                    <p class="store-footer-name">{{ $settings->shopName() }}</p>
                @endif

                @if (filled($settings->site_description))
                    <p class="store-footer-desc">{{ $settings->site_description }}</p>
                @endif

                @if ($hasContact || filled($address))
                    <ul class="mt-1 flex flex-col gap-3.5 text-[13.5px] leading-relaxed text-ink-soft">
                        @if (filled($address))
                            <li class="flex items-start gap-3">
                                <x-frontend.icon name="pin" :size="18" class="mt-[3px] text-accent" />
                                <address class="max-w-[34ch] whitespace-pre-line not-italic">{{ $address }}</address>
                            </li>
                        @endif
                        @if (filled($phone))
                            <li class="flex items-center gap-3">
                                <x-frontend.icon name="phone" :size="17" class="text-accent" />
                                <a href="tel:{{ $digits($phone) }}" class="store-footer-link">{{ $phone }}</a>
                            </li>
                        @endif
                        @if (filled($email))
                            <li class="flex items-center gap-3">
                                <x-frontend.icon name="mail" :size="17" class="text-accent" />
                                <a href="mailto:{{ $email }}" class="store-footer-link">{{ $email }}</a>
                            </li>
                        @endif
                    </ul>
                @endif

                @if ($socialLinks !== [])
                    <ul class="store-footer-social" aria-label="{{ __('Social profiles') }}">
                        @foreach ($socialLinks as $network => $url)
                            <li>
                                <a
                                    href="{{ $url }}"
                                    class="store-footer-social-link"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    aria-label="{{ ucfirst($network) }}"
                                >
                                    <x-frontend.icon :name="$network" :size="18" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <nav aria-labelledby="footer-shop">
                <h2 id="footer-shop" class="store-footer-heading">{{ __('Shop') }}</h2>
                <ul class="store-footer-list">
                    <li>
                        <a href="{{ route('frontend.search') }}" class="store-footer-link">{{ __('All products') }}</a>
                    </li>
                    @foreach ($categories->take(5) as $category)
                        <li>
                            <a
                                href="{{ route('frontend.category', ['category' => $category->slug]) }}"
                                class="store-footer-link"
                            >{{ $category->name }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <nav aria-labelledby="footer-information">
                <h2 id="footer-information" class="store-footer-heading">{{ __('Information') }}</h2>
                <ul class="store-footer-list">
                    @foreach ([
                        __('Delivery Policy') => 'delivery-policy',
                        __('Privacy Policy') => 'privacy-policy',
                        __('Return Policy') => 'return-policy',
                        __('About Us') => 'about-us',
                    ] as $label => $slug)
                        <li>
                            <a
                                href="{{ route('frontend.page', $slug) }}"
                                class="store-footer-link"
                            >{{ $label }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <nav aria-labelledby="footer-quick">
                <h2 id="footer-quick" class="store-footer-heading">{{ __('Quick Links') }}</h2>
                <ul class="store-footer-list">
                    <li>
                        <a href="{{ route('home') }}" class="store-footer-link">{{ __('Home') }}</a>
                    </li>
                    <li>
                        <a href="{{ route('frontend.search') }}" class="store-footer-link">{{ __('Search') }}</a>
                    </li>
                    <li>
                        <a href="{{ route('frontend.track-order') }}" class="store-footer-link">{{ __('Track Order') }}</a>
                    </li>
                    <li>
                        <a href="{{ route('frontend.page', 'about-us') }}" class="store-footer-link">{{ __('About Us') }}</a>
                    </li>
                </ul>
            </nav>
        </div>

        @if (filled($whatsapp) || filled($phone))
            <div class="store-footer-help">
                <div>
                    <p class="text-[13px] font-semibold text-accent">{{ __('Need help with an order?') }}</p>
                    <p class="mt-1 text-[13px] leading-relaxed text-ink-soft">{{ __('Message us on WhatsApp or call during shop hours.') }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    @if (filled($whatsapp))
                        <a
                            href="https://wa.me/{{ $digits($whatsapp) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-10 items-center gap-2 border border-accent bg-accent px-4 text-[12px] font-semibold uppercase tracking-[0.06em] text-white transition-colors hover:bg-accent-hover"
                        >
                            <x-frontend.icon name="whatsapp" :size="16" />
                            {{ __('WhatsApp') }}
                        </a>
                    @endif

                    @if (filled($phone))
                        <a
                            href="tel:{{ $digits($phone) }}"
                            class="inline-flex min-h-10 items-center gap-2 border border-line-strong bg-white px-4 text-[12px] font-semibold uppercase tracking-[0.06em] text-ink transition-colors hover:border-accent hover:text-accent"
                        >
                            <x-frontend.icon name="phone" :size="16" />
                            {{ __('Call us') }}
                        </a>
                    @endif
                </div>
            </div>
        @endif

        <div class="store-footer-base">
            @if (file_exists($paymentStrip))
                <div class="store-footer-pay">
                    <p class="store-footer-secure">{{ __('Secure checkout') }} · SSLCommerz</p>

                    <div class="store-footer-plate">
                        <picture>
                            <source srcset="{{ asset('images/payments/pay-with-600.webp') }}" type="image/webp">
                            <img
                                src="{{ asset('images/payments/pay-with-600.png') }}"
                                alt="{{ __('Payment methods accepted') }}"
                                width="600"
                                height="97"
                                loading="lazy"
                                decoding="async"
                            >
                        </picture>
                    </div>
                </div>
            @endif

            <div class="store-footer-end">
                <p class="text-[12px] text-ink-muted">
                    © {{ date('Y') }} {{ $settings->shopName() }}. {{ __('All rights reserved.') }}
                </p>

                <a href="#main" class="store-footer-toplink">
                    {{ __('Back to top') }}
                    <x-frontend.icon name="arrow" :size="15" />
                </a>
            </div>
        </div>
    </div>
</footer>
