# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Store staff and administrators. A small internal team that runs the shop day to day:
orders, catalog, stock, and customer accounts. They sign in on desktop machines and
use the console while also working with customers and suppliers.

Customers are a separate audience with a separate surface (the storefront). They are
not console users and never see this UI.

## Product Purpose

A full ecommerce store on top of a fresh Laravel application: a customer-facing
storefront plus a back office where staff run the shop. Success means staff can
complete the daily work (find an order, change a product, check stock) without
leaving the console and without training.

## Positioning

Undecided. No competitive position or differentiating mechanism has been stated.

## Operating Context

- Staff use the console while the shop is live, often mid-task and in a hurry.
- The console is reached directly at `/admin`. It is not linked from the storefront.
- Staff accounts are created by an existing administrator. There is no self sign-up.

## Capabilities and Constraints

Confirmed:

- Laravel 13.36 on PHP 8.3, Blade views, Tailwind CSS v4, Vite. No JS framework, no
  Livewire, no Inertia, no auth starter kit.
- Admin authentication uses a dedicated `admins` table behind a dedicated `admin`
  session guard. Customer accounts (`users`) are a separate table behind the `web`
  guard. Admin and customer auth never share a table or a guard.
- Sign in is rate limited to 5 attempts per email and IP before a lockout.
- The console is server-rendered. JavaScript is added only when HTML and CSS cannot
  do the job.
- Access control is role based: `roles` and `permissions` with the `admin_role` and
  `permission_role` pivots. An admin's abilities come only from the roles they hold.
- Permissions are named `<module>.<action>` and gate routes through an
  `admin.permission:` middleware. The same names answer `Gate` and `can()` checks.
- The `super-admin` role (slug in `config('admin.super_admin_role')`) bypasses every
  check. It cannot be renamed or deleted, and no admin holding it can give it away
  while they are the last one to hold it.
- The seeded permission catalog covers the console modules listed in
  `config/admin.php`; new modules add their own rows.
- The catalog starts with one self-referencing `categories` table, three levels deep:
  category, sub category, sub sub category. A row holds a name, a slug, an uploaded
  icon, and an active or inactive status. Depth is resolved in memory, never stored.
- Uploaded icons are cropped to a 256 by 256 square and stored as WebP on the `public`
  disk. The original upload is never kept.
- Products live in `products`, `product_images` and `product_variants`. A product
  belongs to one category at any level of the tree, and holds a name, slug, sku, short
  and long description, keywords, and three switches: in stock, free delivery and
  published.
- Pricing is `original_price` plus a discount of type `none`, `percent` or `amount` in
  `discount_type` / `discount_value`. The customer-facing `price` is derived from those
  on save and stored; it is never accepted from a form.
- A product's photos are their own rows ordered by `position`; the lowest position is
  the thumbnail. Every upload is oriented, cropped square and stored as WebP, in two
  sizes at once: the display size and a small copy for listings. Photos can be picked or
  dropped onto the field, and each stored photo can be replaced or deleted in place; all
  of it lands with the form's Save.
- A product's description is authored in a rich text editor and stored as a restricted
  subset of HTML. The server rebuilds that HTML from a tag and attribute allowlist
  before storing it, so nothing the editor or a crafted request sends can reach the
  storefront as script.
- Keywords are a tag list, stored as one comma separated string.
- A sku is optional. When the field is left blank one is generated for the product from
  its name, and a variant with no sku of its own is numbered under its product's. A sku
  that has been set — typed or generated — never changes on its own.
- A variant is one row with a JSON `option_values` object (`{"Size": "M", "Colour":
  "Red"}`), its own sku, its own price (blank means the product's) and its own in-stock
  flag. Options are not normalised into their own tables.
- A staff account is created by an administrator with a name, an optional position, an
  email and a password. The password is required at creation and hashed on save; roles
  are granted at the same time.
- Every administrator can edit their own name, position, email and password. Changing
  the password requires the current one, and roles are never self-assignable.
- A password can be reset by email when nobody is signed in. The link works once, lives
  five minutes, and carries the address it was sent to. Staff tokens live in
  `admin_password_reset_tokens`, apart from a customer's, and the form answers every
  request the same way so it never says which addresses are staff. Sending is throttled
  three times a minute per address that asked, and once every two minutes per recipient.
- The reset form shows the address it will change but offers no field for it: the address
  is held by the session and read from there on submit, so a link cannot be turned on
  another account. A link that is spent, expired, or invented says so instead of asking
  for a password.
- A staff account can be deleted, except the one you are signed in with and the last
  account holding the super admin role.
- Couriers live in `couriers`, one row each, under Settings. A static row is seeded, not
  created: its name and mark belong to the application and only its credentials, its store
  id, its default parcel weight and its switch belong to the shop. A row the shop adds
  carries a name, an optional logo and a switch, and is booked by hand.
- Pathao is the first static courier. Its credentials — base URL, client id, secret,
  username, password, store id — are encrypted at rest, write-only in the form, and the
  access token is kept with its expiry and refreshed under a lock. A static courier starts
  switched off and cannot be switched on until every credential is filled.
- Steadfast is the second. It takes an API key and a secret key as headers — no login, no
  token, no store, no weight, no location ids — and books from the address with the amount
  to collect. Its invoice is the order id and never changes between attempts, so the courier
  refuses a second parcel under one it has already seen. Both drivers share one shipment
  table: `external_id` keeps the provider's own id, `tracking_id` keeps the number the
  customer quotes.
- Choosing Confirmed on an order asks for a courier. Pathao also asks for a city and a
  zone, from its own lists cached for a day, and an area only if one is wanted. The booking
  carries the order id as `merchant_order_id`, the amount due as `amount_to_collect`, the
  courier's default weight, `delivery_type` 48 and `item_type` 2.
- One order holds at most one shipment: `order_shipments.order_id` is unique, so "not two
  couriers" and "not twice to the same courier" are the same rule. A booked order cannot
  change courier.
- A shipment is `pending`, `created`, `manual`, `failed` or `unknown`. A refusal is
  `failed` and may be retried; a timeout or server fault is `unknown`, which is retried only
  after the operator says they checked the courier panel, because a second POST may book a
  second parcel. A typed tracking id settles either one as `manual`.
- A booking that did not land keeps the order and marks the row on the order index: a faint
  `danger-soft` ground, a 2px danger edge, and "Courier entry not made — action required"
  linking to the order. The status cell shows the courier's logo when it has one, else its
  name, with the tracking id beside it.
- Four pages live in `pages`: Delivery Policy, Privacy Policy, Return Policy and About Us.
  They are seeded, not created — the set is fixed and the console only writes a body. Each
  body is authored in the same rich text editor as a product description and rebuilt from
  the same tag and attribute allowlist before it is stored, so nothing the editor could not
  have produced survives a save.

Undecided (do not invent):

- Payment and shipping providers.
- Whether staff need per-module data scopes (for example an admin who sees only their
  own orders). Roles currently grant whole modules.
- Whether the storefront needs filtering by size and colour in its first version. If it
  does, variant options are normalised before the storefront is built, not after.
- Currency, tax, and price formatting.
- Store name. `APP_NAME` is still `Laravel`, so every wordmark currently reads
  "Laravel" and the monogram reads "L".

## Brand Commitments

None stated. The application name is the only identity input, and it is read from
`config('app.name')` everywhere rather than hard-coded.

## Evidence on Hand

No logo, imagery, product data, pricing, or customer material exists yet. Nothing in
the console may display invented prices, customers, order counts, or benchmarks.

## Product Principles

1. One console, one door. Everything staff can do sits behind a single staff sign in.
2. Staff and customers are different people with different accounts. Never merge them.
3. Server-rendered first. Add client script only when the browser cannot do it alone.
4. Consistent components over per-page invention. A table on one page must read like a
   table on every other page.
5. No dead ends, no empty screens. Every state that can be empty says what to do next.

## Accessibility & Inclusion

Keyboard reachable controls with a visible focus ring, labelled form inputs, and
`role="alert"` on messages. Targeted standard: WCAG 2.1 AA.
