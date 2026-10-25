@props(['title'])

@php
    $tab = 'flex shrink-0 items-center border-b-2 px-3 py-2.5 text-[13px] font-medium transition-colors';
    $idle = 'border-transparent text-ink-soft hover:text-accent';
    $active = 'border-accent text-accent';
@endphp

<x-layouts.frontend :title="$title">
    <section class="mx-auto w-full max-w-[1440px] px-3 pt-5 pb-12 sm:px-5 lg:px-10 lg:pt-7">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.1em] text-ink-muted">{{ __('Account') }}</p>
                <h1 class="display mt-1 text-[24px] leading-tight sm:text-[28px]">{{ $title }}</h1>
            </div>

            <form method="POST" action="{{ route('frontend.account.logout') }}">
                @csrf
                <button
                    type="submit"
                    class="inline-flex h-9 items-center rounded-md border border-line bg-white px-3 text-[12.5px] font-medium text-ink-soft transition-colors hover:border-accent hover:text-accent"
                >{{ __('Log out') }}</button>
            </form>
        </div>

        <nav aria-label="{{ __('Account') }}" class="mt-3 flex gap-1 overflow-x-auto border-b border-line">
            <a
                href="{{ route('frontend.account.dashboard') }}"
                @class([$tab, request()->routeIs('frontend.account.dashboard') ? $active : $idle])
                @if (request()->routeIs('frontend.account.dashboard')) aria-current="page" @endif
            >{{ __('Dashboard') }}</a>

            <a
                href="{{ route('frontend.account.orders.index') }}"
                @class([$tab, request()->routeIs('frontend.account.orders.*') ? $active : $idle])
                @if (request()->routeIs('frontend.account.orders.*')) aria-current="page" @endif
            >{{ __('Orders') }}</a>

            <a
                href="{{ route('frontend.account.profile.edit') }}"
                @class([$tab, request()->routeIs('frontend.account.profile.*') ? $active : $idle])
                @if (request()->routeIs('frontend.account.profile.*')) aria-current="page" @endif
            >{{ __('Profile') }}</a>
        </nav>

        <div class="mt-5">
            {{ $slot }}
        </div>
    </section>
</x-layouts.frontend>
