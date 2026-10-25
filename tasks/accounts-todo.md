# Tasks: Customer accounts

Each task is done when its acceptance criteria pass and its verification step has run.
Tick only after both.

## Phase 1: Identity

- [x] **Task 1: Customer schema and auth wiring**
  - Acceptance: `customers.password` nullable + `remember_token`; `Customer` is
    `Authenticatable` with hashed password cast and hidden secrets; `customer`
    session guard/provider; guests on `account*` redirect to account login while admin
    guests still go to admin login.
  - Verification: feature test — guest `GET /account` redirects to `/account/login`;
    guest `GET /admin` still redirects to `/admin/login`; `auth('customer')` works.
  - Files: migration, `app/Models/Customer.php`, `config/auth.php`,
    `bootstrap/app.php`, test.
  - Scope: Small

- [x] **Task 2: Sign-up, login, logout**
  - Acceptance: register with a new phone creates the customer + password; register with
    an existing passwordless customer claims it and keeps its orders; register on a phone
    that already has a password is refused; login is 5/min per phone + IP with a generic
    error; session regenerates on login and invalidates on logout.
  - Verification: feature tests for all three sign-up paths, wrong password, throttle,
    and logout.
  - Files: account auth controller(s), requests, `routes/web.php`.
  - Scope: Medium

- [x] **Task 3: Auth screens**
  - Acceptance: login (phone, password, remember) and register (name, phone, password,
    confirm) as centered cards; errors under fields; links between them; a note that
    password reset is handled by the shop; no email or forgot-password link.
  - Verification: manual mobile + desktop pass; `npm run build`.
  - Files: `resources/views/frontend/account/login.blade.php`,
    `register.blade.php`.
  - Scope: Small

## Checkpoint: Auth

- [x] New phone registers, logs out, logs in.
- [x] Existing guest customer claims the account and sees past orders.
- [x] Admin login redirect unchanged.

## Phase 2: Account area

- [x] **Task 4: Account shell and entry points**
  - Acceptance: `/account` group behind `auth:customer`; shared tabs Dashboard / Orders /
    Profile + logout; header account icon and bottom-bar Account link resolve by auth
    state.
  - Verification: guest redirect; signed-in dashboard render; links point correctly.
  - Files: `account/_nav.blade.php`, account layout usage, `header.blade.php`,
    `mobile-nav.blade.php`.
  - Scope: Small

- [x] **Task 5: Dashboard**
  - Acceptance: total orders plus confirmed / cancelled / delivered / returned counts for
    that customer; recent 5 orders with invoice, date, status, total, link; empty state
    links to the catalog.
  - Verification: fixture with orders in several statuses proves counts; empty customer
    shows the empty state.
  - Files: `Account\DashboardController`,
    `resources/views/frontend/account/dashboard.blade.php`.
  - Scope: Small

- [x] **Task 6: Orders list**
  - Acceptance: `/account/orders` paginates 10; status tabs all + each status; rows show
    invoice, date, item count, total, status; query string preserved.
  - Verification: tests for filter and pagination; another customer’s order never listed.
  - Files: `Account\OrderController@index`,
    `resources/views/frontend/account/orders.blade.php`.
  - Scope: Medium

- [x] **Task 7: Account order detail**
  - Acceptance: `/account/orders/{order}` shows items, subtotal, delivery, discount, total,
    payment, address, status timeline, courier + tracking; only the owning customer can
    open it; others get 404.
  - Verification: owner 200 + address visible; other customer 404; guest tracking page
    unchanged.
  - Files: `Account\OrderController@show`,
    `resources/views/frontend/account/order.blade.php`.
  - Scope: Medium

- [x] **Task 8: Profile**
  - Acceptance: shows name, read-only phone, joined date; edits name; changes password
    with current + new + confirm; wrong current password is a field error; a crafted phone
    change is ignored.
  - Verification: name save, wrong-password refusal, password login after change, phone
    unchanged.
  - Files: `Account\ProfileController`, requests,
    `resources/views/frontend/account/profile.blade.php`.
  - Scope: Medium

## Phase 3: Storefront integration

- [x] **Task 9: Checkout prefill**
  - Acceptance: signed-in checkout fills name + phone, phone read-only; placed order
    attaches to the account customer and appears in account orders immediately.
  - Verification: signed-in checkout order appears in `/account/orders`; guest checkout
    unchanged.
  - Files: `CheckoutController@index`, `resources/views/frontend/checkout.blade.php`.
  - Scope: Small

- [x] **Task 10: Tests**
  - Acceptance: coverage for register (new/claim/duplicate), login throttle, logout,
    guest redirects, dashboard counts, order list filter/pagination, order ownership 404,
    profile name/password, phone immutability, checkout prefill.
  - Verification: focused PHPUnit files pass; frontend suite remains green.
  - Files: `tests/Feature/FrontendAccountAuthTest.php`,
    `tests/Feature/FrontendAccountAreaTest.php`.
  - Scope: Medium

## Checkpoint: Complete

- [x] Register → dashboard → orders → order detail → profile round trip works.
- [x] Guest checkout order appears after claiming the phone.
- [x] Desktop + 390px mobile pass; no horizontal scroll.
- [x] `npm run build`, `vendor/bin/pint`, focused tests pass.
- [ ] Review with the user before shipping.
