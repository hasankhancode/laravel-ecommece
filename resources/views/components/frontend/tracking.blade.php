@php
    $tracking = app(\App\Tracking\TrackingManager::class);
    $trackingConfig = $tracking->clientConfig();
    $trackingEvents = $trackingEvents ?? [];
    $hasTracking = $tracking->hasBrowserTags() || $trackingEvents !== [];
@endphp

@if ($hasTracking)
    @if (filled($trackingConfig['facebook']))
        <link rel="preconnect" href="https://connect.facebook.net" crossorigin>
    @endif
    @if (filled($trackingConfig['tiktok']))
        <link rel="preconnect" href="https://analytics.tiktok.com" crossorigin>
    @endif
    @if (filled($trackingConfig['ga4']) || filled($trackingConfig['gtm']))
        <link rel="preconnect" href="https://www.googletagmanager.com" crossorigin>
    @endif
    <script>
        window.StoreTrackingConfig = @json($trackingConfig);
        window.StoreTrackingEvents = @json($trackingEvents);
    </script>
@endif

@if (filled($trackingConfig['gtm']))
    @foreach ($trackingConfig['gtm'] as $container)
        <script>
            (function (w, d, s, l, i) {
                w[l] = w[l] || [];
                w[l].push({ 'gtm.start': new Date().getTime(), event: 'gtm.js' });
                var f = d.getElementsByTagName(s)[0],
                    j = d.createElement(s),
                    dl = l !== 'dataLayer' ? '&l=' + l : '';
                j.async = true;
                j.src = 'https://www.googletagmanager.com/gtm.js?id=' + i + dl;
                f.parentNode.insertBefore(j, f);
            })(window, document, 'script', 'dataLayer', '{{ $container }}');
        </script>
    @endforeach
@endif

@if (filled($trackingConfig['ga4']))
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $trackingConfig['ga4'][0] }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag() { dataLayer.push(arguments); }
        gtag('js', new Date());
        @foreach ($trackingConfig['ga4'] as $measurement)
            gtag('config', '{{ $measurement }}');
        @endforeach
    </script>
@endif

@if (filled($trackingConfig['facebook']))
    <script>
        !function (f, b, e, v, n, t, s) {
            if (f.fbq) return;
            n = f.fbq = function () { n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments); };
            if (!f._fbq) f._fbq = n;
            n.push = n;
            n.loaded = true;
            n.version = '2.0';
            n.queue = [];
            t = b.createElement(e);
            t.async = true;
            t.src = v;
            s = b.getElementsByTagName(e)[0];
            s.parentNode.insertBefore(t, s);
        }(window, document, 'script', 'https://connect.facebook.net/en_US/fbevents.js');

        @foreach ($trackingConfig['facebook'] as $pixel)
            fbq('init', '{{ $pixel }}');
        @endforeach
        fbq('track', 'PageView');
    </script>
    <noscript>
        @foreach ($trackingConfig['facebook'] as $pixel)
            <img height="1" width="1" style="display:none" alt="" src="https://www.facebook.com/tr?id={{ $pixel }}&ev=PageView&noscript=1">
        @endforeach
    </noscript>
@endif

@if (filled($trackingConfig['tiktok']))
    <script>
        !function (w, d, t) {
            w.TiktokAnalyticsObject = t;
            var ttq = w[t] = w[t] || [];
            ttq.methods = ['page', 'track', 'identify', 'instances', 'debug', 'on', 'off', 'once', 'ready', 'alias', 'group', 'enableCookie', 'disableCookie'];
            ttq.setAndDefer = function (t, e) {
                t[e] = function () { t.push([e].concat(Array.prototype.slice.call(arguments, 0))); };
            };
            for (var i = 0; i < ttq.methods.length; i++) ttq.setAndDefer(ttq, ttq.methods[i]);
            ttq.instance = function (t) {
                for (var e = ttq._i[t] || [], n = 0; n < ttq.methods.length; n++) ttq.setAndDefer(e, ttq.methods[n]);
                return e;
            };
            ttq.load = function (e, n) {
                var i = 'https://analytics.tiktok.com/i18n/pixel/events.js';
                ttq._i = ttq._i || {};
                ttq._i[e] = [];
                ttq._i[e]._u = i;
                ttq._t = ttq._t || {};
                ttq._t[e] = +new Date();
                ttq._o = ttq._o || {};
                ttq._o[e] = n || {};
                var o = document.createElement('script');
                o.type = 'text/javascript';
                o.async = true;
                o.src = i + '?sdkid=' + e + '&lib=' + t;
                var a = document.getElementsByTagName('script')[0];
                a.parentNode.insertBefore(o, a);
            };
        }(window, document, 'ttq');

        @foreach ($trackingConfig['tiktok'] as $pixel)
            ttq.load('{{ $pixel }}');
        @endforeach
        ttq.page();
    </script>
@endif
