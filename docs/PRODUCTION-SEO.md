# Production SEO Checklist

Last updated: 2026-10-25

Minimal runbook for taking the storefront live and keeping SEO healthy.
Append every future change to the **Change log** at the bottom.

---

## 1. Before deploy

Set production values in `.env`:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com
INDEXNOW_KEY=<32-char-random-hex>
```

Generate an IndexNow key if needed:

```bash
php -r "echo bin2hex(random_bytes(16)), PHP_EOL;"
```

Build:

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan view:cache
```

Clear caches after any `.env` change:

```bash
php artisan optimize:clear
php artisan config:cache
```

---

## 2. SEO endpoints to verify

```bash
curl -I https://your-domain.com/robots.txt
curl -I https://your-domain.com/sitemap.xml
curl -I https://your-domain.com/llms.txt
curl -I https://your-domain.com/sitemap-pages.xml
curl -I https://your-domain.com/sitemap-products-1.xml
```

Expected:

| URL | Result |
|---|---|
| `/robots.txt` | `200`, `text/plain`, sitemap URL absolute |
| `/sitemap.xml` | `200`, valid XML; index when catalog >10k products |
| `/llms.txt` | `200`, `text/plain` |
| `/category/{slug}` | `200`, canonical is itself |
| `/search?category={slug}` | `301` to `/category/{slug}` |
| `/account/*`, `/checkout`, `/track-order`, `/order/*` | `noindex,nofollow` |
| `/{INDEXNOW_KEY}.txt` | `200`, body equals the key |

Category redirect preserves filters:

```text
/search?category=gadgets&sort=price_asc
→ 301 /category/gadgets?sort=price_asc
```

Invalid category and out-of-range pages return `404`.

---

## 3. IndexNow

```bash
php artisan seo:indexnow --dry-run
php artisan seo:indexnow
```

- Key file: `https://your-domain.com/{INDEXNOW_KEY}.txt`
- Endpoint: `https://api.indexnow.org/indexnow`
- Run after product/page/category changes, or daily via cron.
- IndexNow covers Bing/Yandex and partners. It does **not** submit to Google.

Cron example:

```cron
0 3 * * * cd /path/to/app && php artisan seo:indexnow >> storage/logs/indexnow.log 2>&1
```

---

## 4. Google Search Console

1. Add a **Domain** property.
2. Verify by DNS TXT record.
3. Submit `https://your-domain.com/sitemap.xml`.
4. URL Inspection → check home, category, product, policy page.
5. Confirm no unexpected `noindex` or soft 404.
6. Monitor Pages, Sitemaps, Core Web Vitals.

Bing Webmaster Tools:

1. Add site.
2. Submit sitemap.
3. IndexNow uses the same key automatically.

---

## 5. Merchant Center / product feed

**Status: not built yet.**

Before building the feed:

1. Create a Merchant Center account.
2. Check whether **Bangladesh** is selectable as target country. Google's official supported-country table does not currently list it.
3. If BD is unavailable, Merchant Center cannot serve BD Shopping/free listings. Build the feed only after confirming eligibility.

When approved, build:

- Public feed: `https://your-domain.com/feed/google-merchant.xml`
- One item per variant; `g:item_group_id` for the group
- Required: `id`, `title`, `description`, `link`, `image_link`, `availability`, `price`, `brand`, `condition`
- Add `gtin`/`mpn` or `identifier_exists=no`
- Add `google_product_category`, `product_type`, `color`, `size`
- Price/stock must match the product page exactly
- Add feed as **Scheduled fetch** in Merchant Center

---

## 6. Tracking

Admin → Settings → Tracking Integrations:

- Meta Pixel ID + Conversions API token
- TikTok Pixel ID + Events API token
- GA4 measurement ID
- GTM container ID

Then test:

- PageView
- ViewContent
- AddToCart
- InitiateCheckout
- Purchase

Current code supports browser pixels, GA4, GTM, Meta CAPI, TikTok Events API.
No consent banner exists; confirm legal requirements before enabling.

---

## 7. Content + settings checklist

Admin → Settings:

- `meta_title` — currently empty; homepage title is brand only
- `meta_description`
- Contact phone, email, address
- Logo and favicon

Pages:

- About Us
- Privacy Policy
- Return Policy
- Delivery Policy

All four must have real content. Empty pages are `noindex` and excluded from the sitemap.

Products:

- 300+ word unique description
- 3+ images where possible
- Correct category
- SKU / MPN / GTIN where available
- Stock and price accurate

---

## 8. Security + performance

- HTTPS enforced; `APP_URL` uses `https`.
- Security headers are set by `SecurityHeaders` middleware.
- CSP is enabled in compatibility mode: external script/frame/connect origins are restricted, inline scripts remain allowed until nonces are wired through Vite and tracking tags.
- `X-Powered-By` is removed.
- `/.well-known/security.txt` is served with contact and expiry.
- HSTS is sent only on secure requests.
- Enable gzip/brotli and HTTP/2/3 at the web server or CDN.
- Server examples: `deploy/nginx.conf.example`, `deploy/Caddyfile.example`.
- Confirm `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` are present.
- Run PageSpeed Insights on home, category, product after deploy.

### reCAPTCHA v3

Admin → General Settings → Security tab:

- Enable/disable invisible reCAPTCHA v3
- Site key
- Secret key (encrypted at rest; leave blank to keep the saved one)
- Minimum score (default `0.50`)

Checkout verifies the token server-side. Low score or missing token rejects the order with a visible error.

### DevTools detection

Not implemented on purpose. Redirecting visitors who open DevTools:

- is bypassed in seconds,
- breaks accessibility, support, and QA,
- can look like cloaking or malicious behavior,
- can break browser extensions and privacy tools.

Production JS is minified and `build.sourcemap` is `false`, so source is not shipped. Do not add anti-DevTools packages.


---

## 9. Caching

Single-server setup uses the file cache; no Redis required.

```env
CACHE_STORE=file
```

Cached storefront keys:

| Key | TTL |
|---|---:|
| `settings.current` | 1 hour |
| `nav.categories` | 15 min |
| `home.page.1` | 5 min |
| `listing.all.1` / `listing.{category}.1` | 5 min |
| `tracking.client` | 5 min |

Every change to Product, ProductImage, ProductVariant, Category, Slider, Page, Setting or TrackingIntegration calls `StoreCache::flush()`. The affected keys are forgotten immediately.

- Cart, checkout, account and search/filter pages are not cached.
- Use `php artisan cache:clear` after deploy.
- Multi-server hosting should switch `CACHE_STORE=database` because file cache is per server.

---

## 10. Post-deploy QA

- [ ] `/robots.txt` 200 and points to sitemap
- [ ] `/sitemap.xml` 200, no drafts, no noindex URLs
- [ ] `/llms.txt` 200
- [ ] `/category/{slug}` 200, canonical self
- [ ] old `?category=` URL 301
- [ ] checkout/account/track-order noindex
- [ ] product JSON-LD: `Product` + `Offer`/`AggregateOffer` + `BreadcrumbList`
- [ ] category JSON-LD: `BreadcrumbList` + `ItemList`
- [ ] IndexNow key file 200
- [ ] `php artisan seo:indexnow --dry-run` lists correct URLs
- [ ] Search Console sitemap submitted
- [ ] no 5xx on home/category/product
- [ ] tracking events visible in Meta/TikTok/GA4 debug tools
- [ ] CSP header present, no console CSP errors
- [ ] `/.well-known/security.txt` returns 200
- [ ] `X-Powered-By` absent
- [ ] gzip/brotli active and HTTP/2 or HTTP/3 negotiated
- [ ] checkout rejects a low reCAPTCHA score when enabled

---

## 11. Known gaps

- Merchant Center product feed not implemented.
- Reviews/rating schema not implemented.
- Organization social profiles / `sameAs` not configured.
- `shippingDetails` / return policy schema not implemented.
- CSP is compatibility mode (`'unsafe-inline'`), not nonce-strict.
- Category names/descriptions and product copy are content tasks.
- Tracking IDs are not configured in the current database.

---

## Change log

| Date | Change |
|---|---|
| 2026-10-25 | Initial production SEO checklist. Added category pretty URLs + 301, IndexNow key/command, sitemaps, security headers, schema fixes. |
| 2026-10-25 | Added CSP, `/.well-known/security.txt`, `X-Powered-By` removal, gzip/brotli + HTTP/2/3 server examples (`deploy/`). |
| 2026-10-25 | Added invisible reCAPTCHA v3 settings and checkout verification. Visitor tracking/blocking reverted by request. |
| 2026-10-25 | Disabled production source maps. Anti-DevTools redirect intentionally not added. |
| 2026-10-25 | Added file-cache layer for settings, navigation, home, category listing and tracking config; model saves clear affected keys. |
