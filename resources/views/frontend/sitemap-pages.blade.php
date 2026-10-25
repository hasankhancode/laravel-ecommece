{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url>
        <loc>{{ route('home') }}</loc>
        @if ($lastModified)
            <lastmod>{{ $lastModified->toAtomString() }}</lastmod>
        @endif
    </url>

    <url>
        <loc>{{ route('frontend.search') }}</loc>
        @if ($lastModified)
            <lastmod>{{ $lastModified->toAtomString() }}</lastmod>
        @endif
    </url>

    @foreach ($categories as $category)
        <url>
            <loc>{{ route('frontend.category', ['category' => $category->slug]) }}</loc>
            @if ($category->updated_at)
                <lastmod>{{ $category->updated_at->toAtomString() }}</lastmod>
            @endif
        </url>
    @endforeach

    @foreach ($pages as $page)
        <url>
            <loc>{{ route('frontend.page', $page->slug) }}</loc>
            @if ($page->updated_at)
                <lastmod>{{ $page->updated_at->toAtomString() }}</lastmod>
            @endif
        </url>
    @endforeach
</urlset>
