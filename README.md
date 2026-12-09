<p align="center">
  <img src="public/images/surebuybd-logo.webp" alt="SureBuyBD — Full-Stack E-Commerce Platform" width="260" />
</p>

<h1 align="center">SureBuyBD — Full-Stack E-Commerce Platform</h1>

<p align="center">
  A production-ready Laravel e-commerce storefront, phone-order management console, automated courier booking system (Pathao &amp; Steadfast), and Sanctum-authenticated Admin REST API built for Bangladeshi online retail operations.
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel 13" height="22" />
  <img src="https://img.shields.io/badge/PHP-8.3+-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.3+" height="22" />
  <img src="https://img.shields.io/badge/Blade-Templates-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Blade Templates" height="22" />
  <img src="https://img.shields.io/badge/Tailwind_CSS-v4-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white" alt="Tailwind CSS v4" height="22" />
  <img src="https://img.shields.io/badge/Sanctum-REST_API-0E6B63?style=flat-square&logo=laravel&logoColor=white" alt="Laravel Sanctum" height="22" />
  <img src="https://img.shields.io/badge/PHPUnit-364_Tests-4FC08D?style=flat-square&logo=php&logoColor=white" alt="PHPUnit" height="22" />
</p>

<p align="center">
  <strong>Live Storefront:</strong> <a href="https://surebuybd.com/">https://surebuybd.com/</a>
</p>

---

## Overview

**SureBuyBD** is a full-stack e-commerce and order-fulfillment platform engineered for fast cash-on-delivery (COD) retail in Bangladesh. It pairs an editorial, mobile-first storefront with a back-office operations console that handles phone-order entry, coupon rules, Pathao and Steadfast courier dispatching, barcode label/invoice printing, and a Sanctum-powered Admin API.

---

## Key Features &amp; Engineering Highlights

### 1. Storefront, Catalog &amp; Checkout

- **Category Hierarchy &amp; Filtering**: Multi-level category navigation, live search, price-range slider filtering, and sorting across products and variants.
- **Live Cart Drawer &amp; Product Variants**: Slide-out cart drawer with quantity steppers, variant selection, and dynamic delivery-area charge calculation.
- **Concurrency-Safe Coupon Engine**: Supports percentage, fixed-amount, and free-delivery coupons scoped to products or categories, enforced inside `DB::transaction()` with row-level `lockForUpdate()` to prevent race conditions on usage limits.
- **Guest &amp; Customer Account Portal**: COD checkout with Google reCAPTCHA verification, signed order-received tokens, self-service invoice/phone order tracking, and customer order history.

### 2. Automated Courier Dispatch &amp; Batch Printing

- **Pathao &amp; Steadfast Integrations**: Encrypted credential storage, automatic token management, and cascading City → Zone → Area lookups for Pathao parcel booking.
- **Resilient Booking Fallbacks**: Handles timed-out/unknown courier responses with operator-checked retry flows, manual tracking ID entry, and shipment detachment.
- **Batch A4 Invoices &amp; 75×100mm Barcode Stickers**: Generates Code 128 SVG barcodes (`picqer/php-barcode-generator`) and print-ready invoice/label sheets with automatic printed-status tracking.

### 3. Admin Operations Console &amp; Sanctum REST API

- **Phone-Order Entry &amp; Bulk Workflows**: Create/edit orders with customer phone lookup, previous-address recall, status history audit trails, inline stamped comments, and transactional bulk status/delete actions.
- **Role-Based Access Control (RBAC)**: Granular permission middleware (`admin.permission`), roles, staff management, and Laravel Policies (`OrderPolicy`).
- **Media &amp; Analytics**: Automatic square WebP image + thumbnail generation (`intervention/image`), plus Chart.js revenue/order series, status breakdowns, and top-selling products/categories.
- **Sanctum Mobile/Admin API (`/api/v1/admin`)**: Token-authenticated REST endpoints sharing the same `OrderService` and `ProductService` layer as the web console.

### 4. SEO, Tracking &amp; Security

- **Technical SEO &amp; AI Discovery**: Dynamic `sitemap.xml` (index, pages, and chunked product sitemaps with image tags), `robots.txt`, `llms.txt`, `.well-known/security.txt`, and IndexNow submission command.
- **Server &amp; Browser Event Tracking**: Configurable pixel/tracking integrations for page views, add-to-cart, initiate-checkout, and purchase events.

---

## Tech Stack

| Layer                      | Technologies                                                                        |
| -------------------------- | ----------------------------------------------------------------------------------- |
| **Backend**                | Laravel 13, PHP 8.3+, Laravel Sanctum, Intervention Image, Picqer Barcode Generator |
| **Frontend**               | Blade Templates, Tailwind CSS v4, Vanilla JS (Vite 8), Chart.js, Trix, Select2      |
| **Database**               | MySQL / SQLite (30+ migrations across catalog, orders, couriers, RBAC, and tracking)|
| **Code Quality &amp; Testing** | PHPUnit Feature &amp; Unit Tests (364 tests), Laravel Pint                          |

---

## Project Structure Highlights

```text
app/
├── Couriers/                         # PathaoClient, SteadfastClient & ShipmentBooker
├── Enums/                            # OrderStatus, DiscountType, ShipmentState, CourierDriver
├── Frontend/                         # Cart, Checkout (lockForUpdate), OrderToken, StoreCache
├── Http/
│   ├── Controllers/
│   │   ├── Admin/                    # Orders, Products, Dashboard, Couriers, RBAC, Settings
│   │   ├── Api/V1/Admin/             # Sanctum-authenticated Admin REST API
│   │   └── Frontend/                 # Storefront, Search, Cart, Checkout, Account, SEO
│   ├── Middleware/                   # EnsureAdminHasPermission, CanonicalRequests, SecurityHeaders
│   └── Requests/                     # Dedicated FormRequest validation & sanitization
├── Policies/                         # OrderPolicy (Admin RBAC & Customer ownership)
└── Services/                         # OrderService, ProductService, DashboardService
```

---

## Local Setup

### Prerequisites

- PHP 8.3+ (with `pdo_mysql`/`pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `gd`)
- Composer
- Node.js 20+ &amp; npm

### Installation

```bash
# 1. Clone the repository
git clone https://github.com/hasankhancode/laravel-ecommece.git
cd laravel-ecommece

# 2. Install PHP & JS dependencies
composer install
npm install

# 3. Configure environment
cp .env.example .env
php artisan key:generate
```

Update `.env` with your database credentials and app URL, then run:

```bash
# 4. Run migrations & seed roles, permissions, couriers, and policy pages
php artisan migrate --seed
php artisan storage:link

# 5. Build frontend assets
npm run build

# 6. Start the development server
php artisan serve
```

---

## Testing &amp; Code Quality

```bash
# Run the full test suite (364 tests)
php artisan test --compact

# Run Laravel Pint formatter
./vendor/bin/pint --dirty --format agent
```

---

## License

This project is open-sourced under the [MIT License](https://opensource.org/licenses/MIT).
