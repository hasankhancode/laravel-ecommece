{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
    @foreach ($products as $product)
        <url>
            <loc>{{ route('frontend.product', $product) }}</loc>
            @if ($product->updated_at)
                <lastmod>{{ $product->updated_at->toAtomString() }}</lastmod>
            @endif
            @foreach ($product->images as $image)
                <image:image>
                    <image:loc>{{ $image->url() }}</image:loc>
                </image:image>
            @endforeach
        </url>
    @endforeach
</urlset>
