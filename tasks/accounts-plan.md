# Implementation Plan: Customer accounts

## Overview

A customer account area on the storefront: sign up, log in, log out, dashboard with
order counts and recent orders, a full order list with status filters, an authenticated
order page, and a profile page. Identity is the phone number, matching the `customers`
row every order already points at. Accounts are self-service; there is no email, no
OTP, and password reset is deliberately paused.

The storefront is server-rendered Blade + Tailwind v4. No JS framework is introduced.

## Architecture Decisions

- **Phone is the account key.** `customers.phone` is already the identity every order
  uses through `customer_id`. Signing up or logging in with a phone finds that row, so
  past guest orders appear automatically.
- **One new guard, one provider.** `customer` session guard → `customers` Eloquent
  provider. `Customer` becomes `Authenticatable`; a nullable `password` and
  `remember_token` are added by migration. Existing rows keep a null password.
- **Claiming a guest row.** Sign-up finds the phone:
  - no row → create customer + password;
  - row without password → set password (claim) and update the name;
  - row with password → refuse with “This number already has an account. Log in.”
- **Guard redirects are route-aware.** `bootstrap/app.php` currently sends every guest
  to the admin login. It must send `/account*` guests to the storefront login and keep
  admin redirects unchanged. Login/sign-up controllers redirect an already-signed-in
  customer themselves instead of relying on `guest:` middleware.
- **Ownership is by `customer_id`.** Every checkout and admin-created order writes it,
  so account queries use `where('customer_id', $customer->id)`; no phone fallback in
  list/detail queries.
- **Phone cannot be self-edited.** Profile edits name and password only. Changing the
  key would orphan order history.
- **Checkout prefill.** A signed-in customer gets name + phone filled and the phone
  field read-only; the order still writes through the same `Checkout::place` path and
  attaches by the account phone.
- **No password reset UI.** Login copy tells the customer to contact the shop. Routes,
  controllers, mail, and tokens for reset are not built.

## Task List

### Phase 1: Identity

- [x] **Task 1: Customer schema and auth wiring**
  - Migration: nullable `password`, `remember_token` on `customers`.
  - `Customer` extends `Authenticatable`, hides password/remember token, casts password
    hashed, fillable password.
  - `config/auth.php`: `customer` guard/provider.
  - `bootstrap/app.php`: guest redirect for `account*` → account login; admin unchanged.
  - Acceptance: `auth('customer')` resolves a customer; a guest on `/account` lands on
    the storefront login, not `/admin/login`.
  - Verification: feature test for the redirect; Pint.
  - Files: migration, `Customer.php`, `config/auth.php`, `bootstrap/app.php`, test.
  - Scope: Small

- [x] **Task 2: Sign-up, login, logout**
  - Routes: `GET/POST account/register`, `GET/POST account/login`, `POST account/logout`.
  - Requests: phone normalised, password min 8 + confirmed, unique rule handled in the
    controller’s claim logic (not a blind `unique` rule).
  - Login throttled 5 attempts / minute per phone + IP with a generic failure.
  - Session regenerate on auth; invalidate on logout.
  - Acceptance: new phone creates an account; guest phone with orders claims the row and
    keeps its orders; a phone with a password refuses sign-up; wrong password is generic.
  - Files: `Account\AuthController` (or two controllers), requests, `routes/web.php`.
  - Scope: Medium

- [x] **Task 3: Auth screens**
  - `frontend/account/login.blade.php`, `register.blade.php`: centered card, phone,
    password, confirm (register), remember (login), links between them, “contact the
    shop to reset” note. No email field, no forgot-password link.
  - Acceptance: works at 390px and desktop; labels tied to inputs; errors under fields;
    password managers see `autocomplete` hints.
  - Files: two Blade views.
  - Scope: Small

### Checkpoint: Auth

- [x] A new phone registers, logs out, logs in.
- [x] An existing guest customer signs up and sees its past orders.

### Phase 2: Account area

- [x] **Task 4: Account shell and entry points**
  - `/account` group behind `auth:customer`.
  - Shared account header: page title, tabs Dashboard / Orders / Profile, logout.
  - Header Account icon and bottom-bar Account link point to `/account` when signed in,
    `/account/login` otherwise.
  - Acceptance: guests redirected to login; signed-in customers land on the dashboard.
  - Files: `account/_nav.blade.php`, layout usage, `header.blade.php`,
    `mobile-nav.blade.php`.
  - Scope: Small

- [x] **Task 5: Dashboard**
  - Total orders, and counts for confirmed / cancelled / delivered / returned.
  - Recent 5 orders with invoice, date, status, total, link.
  - Empty state with a link to the catalog.
  - Acceptance: counts match orders for that `customer_id` only.
  - Files: `Account\DashboardController`, `account/dashboard.blade.php`.
  - Scope: Small

- [x] **Task 6: Orders list**
  - `/account/orders?status=…`; tabs all + each status; paginate 10 with query string.
  - Row: invoice (`#000012`), placed date, item count, total, status pill.
  - Acceptance: filter only shows that status; other customers’ orders never appear.
  - Files: `Account\OrderController@index`, `account/orders.blade.php`.
  - Scope: Medium

- [x] **Task 7: Account order detail**
  - `/account/orders/{order}` with ownership check; 404 for another customer’s order.
  - Items, subtotal, delivery, discount, total, payment method, address, status
    timeline, courier + tracking.
  - Acceptance: address is visible only to the owning account; guest tracking page stays
    unchanged.
  - Files: `Account\OrderController@show`, `account/order.blade.php`.
  - Scope: Medium

- [x] **Task 8: Profile**
  - View name, phone (read-only), account created date.
  - Edit name; change password with current + new + confirm.
  - Acceptance: wrong current password refused with a field error; phone cannot be
    changed by a crafted request; new password logs in next time.
  - Files: `Account\ProfileController`, requests, `account/profile.blade.php`.
  - Scope: Medium

### Phase 3: Storefront integration

- [x] **Task 9: Checkout prefill**
  - Logged-in checkout fills name and phone; phone field read-only.
  - Order still writes through `Checkout::place` and attaches to the account customer.
  - Acceptance: signed-in checkout places an order that appears immediately in account
    orders.
  - Files: `CheckoutController@index`, `frontend/checkout.blade.php`.
  - Scope: Small

- [x] **Task 10: Tests**
  - Registration (new, claim, already registered), login throttle, logout.
  - Guest redirect, signed-in redirect away from auth pages.
  - Dashboard counts, order list filter + pagination, order detail ownership 404.
  - Profile name/password, phone immutability.
  - Checkout prefill + account attachment.
  - Verification: focused PHPUnit files; full frontend suite green except known
    environment gaps.
  - Files: `tests/Feature/FrontendAccountAuthTest.php`,
    `tests/Feature/FrontendAccountAreaTest.php`.
  - Scope: Medium

### Checkpoint: Complete

- [x] Register → dashboard → orders → order detail → profile round trip.
- [x] Guest checkout order appears after claiming the phone.
- [x] Desktop + mobile pass; no horizontal scroll.
- [x] `npm run build`, `vendor/bin/pint`, focused tests pass.

## Risks and Mitigations

| Risk | Impact | Mitigation |
|---|---|---|
| Anyone registering an unclaimed phone can see its past orders and addresses | High | Explicitly accepted by the user for this pass; kept visible in docs. A later OTP/claim code can gate the merge. |
| Existing guest customers have no password | Med | Nullable column; sign-up claims the row rather than creating a duplicate. |
| Global guest redirects currently point to the admin login | Med | Route-aware redirect in `bootstrap/app.php`; test both storefront and admin. |
| Sequential invoice IDs aid guessing | Low | Account area requires password; public tracking keeps invoice + phone and throttling. |
| Editing phone would split identity | Med | Phone read-only in profile and checkout when signed in. |
| `guest:customer` middleware redirects to the admin dashboard | Med | Controllers redirect signed-in customers themselves; no `guest:` middleware. |

## Open Questions

None for this pass. Password reset is intentionally deferred until an SMS or email
provider exists.
