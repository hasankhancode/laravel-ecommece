# RupShika Store

Laravel storefront + admin console for a small ecommerce shop.

- Storefront: `/`
- Admin console: `/admin`
- PHP 8.3, Laravel 13, MySQL, Tailwind CSS 4, Vite
- No Redis required — cache uses the file store
- Checkout is cash on delivery

---

## 1. Requirements

| Tool | Version |
|---|---|
| PHP | 8.3+ |
| Composer | 2.x |
| Node.js | 22 LTS |
| npm | 10+ |
| MySQL | 8.0+ |
| Web server | Nginx / Apache / Laravel Herd |

Required PHP extensions:

```text
bcmath, ctype, curl, dom, fileinfo, gd, mbstring, openssl,
pdo, pdo_mysql, tokenizer, xml, zip
```

SQLite is optional for tests:

```text
pdo_sqlite, sqlite3
```

---

## 2. Install

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Windows PowerShell:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```

---

## 3. Configure `.env`

Create the database first, then update:

```sql
CREATE DATABASE ecom CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```env
APP_NAME=RupShika
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ecom
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=file

MAIL_MAILER=log
MAIL_FROM_ADDRESS=hello@example.com
```

Optional for Bing/Yandex:

```env
INDEXNOW_KEY=
```

Generate a key:

```bash
php -r "echo bin2hex(random_bytes(16)), PHP_EOL;"
```

---

## 4. Database

```bash
php artisan migrate
```

Seed local data:

```bash
php artisan db:seed
```

This creates the permission catalog, roles, couriers, and the four policy pages. It also creates a test `users` row — do not run `db:seed` on production.

Production seed only:

```bash
php artisan migrate --force
php artisan db:seed --class=RolePermissionSeeder --force
php artisan db:seed --class=CourierSeeder --force
php artisan db:seed --class=PageSeeder --force
```

---

## 5. Storage

```bash
php artisan storage:link
```

Windows symlink fails if Developer Mode is off. Enable Developer Mode or run the terminal as Administrator.

Uploaded product images are stored on the `public` disk and served from `/storage`.

---

## 6. Frontend assets

Development:

```bash
npm install
npm run dev
```

Production build:

```bash
npm ci
npm run build
```

If you see **“Unable to locate file in Vite manifest”**, run `npm run build` or `npm run dev`.

---

## 7. Create the first admin

Seeding does not create an admin account. Create one:

```bash
php artisan tinker
```

```php
$admin = App\Models\Admin::create([
    'name' => 'Store Admin',
    'email' => 'admin@example.com',
    'password' => 'change-this-password',
]);

$admin->roles()->attach(
    App\Models\Role::where('slug', 'super-admin')->first()
);
```

Sign in at:

```text
http://localhost:8000/admin/login
```

Change the password immediately.

---

## 8. Run locally

Recommended:

```bash
composer run dev
```

That starts the PHP server, queue listener, and Vite.

Or separately:

```bash
php artisan serve
npm run dev
```

Open `http://localhost:8000`.

---

## 9. First admin setup

After signing in:

1. **Settings → General Settings**
   - Shop name
   - Contact phone, email, address
   - Logo and favicon
   - Primary and secondary colours
   - Meta title, description, keywords

2. **Settings → Security**
   - Enable reCAPTCHA v3 if needed
   - Site key, secret key, minimum score

3. **Settings → Delivery Charge**
   - Add delivery areas and charges

4. **Settings → Couriers**
   - Add Pathao / Steadfast credentials

5. **Settings → Tracking Integrations**
   - Meta Pixel + conversions token
   - TikTok Pixel + events token
   - GA4 and GTM IDs

6. **Settings → Pages**
   - Write About, Privacy, Return, and Delivery pages

7. **Products / Categories / Slider**
   - Add categories first
   - Add products with images, price, stock and variants
   - Upload slider images

---

## 10. Cache

The storefront uses file cache. No Redis needed.

```env
CACHE_STORE=file
```

Cached:

- Settings
- Navigation categories
- Home page data
- Category listing first page
- Tracking config

Product, image, variant, category, slider, page, setting, or tracking change clears the affected cache automatically.

Clear manually:

```bash
php artisan cache:clear
```

For multiple servers or a load balancer, use `CACHE_STORE=database` because the file cache is per server.

---

## 11. Production checklist

`.env`:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true
CACHE_STORE=file
```

Deploy:

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan cache:clear
```

Required:

- Web server document root points to `public/`
- HTTPS enabled
- `storage/` and `bootstrap/cache/` writable
- Remove `public/hot` and `public/_cascade-probe.html` if present
- Create the admin account
- Seed roles, couriers and pages
- Configure tracking and reCAPTCHA
- Submit `https://your-domain.com/sitemap.xml` to Search Console

Full production notes: [docs/PRODUCTION-SEO.md](docs/PRODUCTION-SEO.md)

---

## 12. Tests

```bash
php artisan test
```

Focused:

```bash
php artisan test tests/Feature/FrontendProductPageTest.php
vendor/bin/pint --dirty --format agent
```

Tests use SQLite in memory. Ensure `pdo_sqlite` and `sqlite3` are enabled.

---

## 13. Common issues

| Problem | Fix |
|---|---|
| Vite manifest missing | `npm run build` or `npm run dev` |
| Images 404 | `php artisan storage:link` |
| 419 Page Expired | clear cookies/session; check `APP_KEY` |
| Admin login fails | create an admin and attach `super-admin` |
| Assets still point to `localhost:5173` | remove `public/hot`, then rebuild |
| Cache stale | `php artisan cache:clear` |
| Permission denied | make `storage/` and `bootstrap/cache/` writable |
| CSS changes missing | `npm run build` |
| `pdo_sqlite` missing during tests | enable the PHP extension |

---

## 14. Useful commands

```bash
php artisan route:list
php artisan migrate:status
php artisan optimize:clear
php artisan cache:clear
php artisan config:show cache
composer run dev
composer run test
```
