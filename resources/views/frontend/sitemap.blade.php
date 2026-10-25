{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
    <url>
        <loc>{{ route('home') }}</loc>
        @if ($lastModified)
            <lastmod>{{ \Illuminate\Support\Carbon::parse($lastModified)->toAtomString() }}</lastmod>
        @endif
    </url>

    <url>
        <loc>{{ route('frontend.search') }}</loc>
        @if ($lastModified)
            <lastmod>{{ \Illuminate\Support\Carbon::parse($lastModified)->toAtomString() }}</lastmod>
        @endif
    </url>

    @foreach ($categories as $category)
        <url>
            <loc>{{ route('frontend.category', ['category' => $category->slug]) }}</loc>
            <lastmod>{{ $category->updated_at->toAtomString() }}</lastmod>
        </url>
    @endforeach

    @foreach ($products as $product)
        <url>
            <loc>{{ route('frontend.product', $product) }}</loc>
            <lastmod>{{ $product->updated_at->toAtomString() }}</lastmod>
            @foreach ($product->images as $image)
                <image:image>
                    <image:loc>{{ $image->url() }}</image:loc>
                </image:image>
            @endforeach
        </url>
    @endforeach

    @foreach ($pages as $page)
        <url>
            <loc>{{ route('frontend.page', $page->slug) }}</loc>
            <lastmod>{{ $page->updated_at->toAtomString() }}</lastmod>
        </url>
    @endforeach
</urlset>
