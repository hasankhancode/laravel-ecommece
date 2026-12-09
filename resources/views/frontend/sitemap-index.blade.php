{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <sitemap>
        <loc>{{ route('sitemap.pages') }}</loc>
        @if ($lastModified)
            <lastmod>{{ $lastModified->toAtomString() }}</lastmod>
        @endif
    </sitemap>

    @for ($page = 1; $page <= $chunks; $page++)
        <sitemap>
            <loc>{{ route('sitemap.products', ['page' => $page]) }}</loc>
            @if ($lastModified)
                <lastmod>{{ $lastModified->toAtomString() }}</lastmod>
            @endif
        </sitemap>
    @endfor
</sitemapindex>
