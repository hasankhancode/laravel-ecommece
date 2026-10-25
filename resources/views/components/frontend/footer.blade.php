@props(['settings', 'categories'])

@php
    $digits = fn (?string $number): string => preg_replace('/\D+/', '', (string) $number) ?? '';
    $phone = $settings->contact_phone;
    $email = $settings->contact_email;
    $address = $settings->business_address;
    $paymentStrip = public_path('images/payments/pay-with-600.png');
    $hasContact = filled($phone) || filled($email);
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
                    <ul class="mt-1 flex flex-col gap-3.5 text-[14px] leading-relaxed text-ink-soft">
                        @if (filled($address))
                            <li class="flex items-start gap-3">
                                <x-frontend.icon name="pin" :size="18" class="mt-[3px] text-ink-muted" />
                                <address class="max-w-[32ch] whitespace-pre-line not-italic">{{ $address }}</address>
                            </li>
                        @endif
                        @if (filled($phone))
                            <li class="flex items-center gap-3">
                                <x-frontend.icon name="phone" :size="18" class="text-ink-muted" />
                                <a href="tel:{{ $digits($phone) }}" class="store-footer-link">{{ $phone }}</a>
                            </li>
                        @endif
                        @if (filled($email))
                            <li class="flex items-center gap-3">
                                <x-frontend.icon name="mail" :size="18" class="text-ink-muted" />
                                <a href="mailto:{{ $email }}" class="store-footer-link">{{ $email }}</a>
                            </li>
                        @endif
                    </ul>
                @endif
            </div>

            <nav aria-labelledby="footer-shop">
                <h2 id="footer-shop" class="store-footer-heading">{{ __('Shop') }}</h2>
                <ul class="store-footer-list">
                    <li>
                        <a href="{{ route('frontend.search') }}" class="store-footer-link">{{ __('The catalog') }}</a>
                    </li>
                    @foreach ($categories->take(4) as $category)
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
                <a href="#main" class="store-footer-toplink">
                    {{ __('Back to top') }}
                    <x-frontend.icon name="arrow" :size="15" />
                </a>
            </div>
        </div>
    </div>
</footer>
