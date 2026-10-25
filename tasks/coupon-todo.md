# Tasks: Coupon module

Each task is done when its acceptance criteria pass and its verification step has been
run. Companion plan: `tasks/coupon-plan.md`.

## Phase 1: Foundation

- [x] **Task 1: Coupons schema** — `coupons` (code unique, name, description, type, value,
  cap, min, scope, limits, used_count, window, status) + `coupon_product` /
  `coupon_category` pivots with cascading keys.
  - **Done.** `migrate --pretend` printed the three create-table statements; migration ran.
  - Files: `database/migrations/2026_10_15_121246_create_coupons_tables.php`

- [x] **Task 2: `Coupon` model** — constants, casts, `products()`/`categories()`,
  `isActive()`, `hasEnded()`, `isUsable()`, `scopeUsable()`, `scopeExpired()`,
  `discountLabel()`, `scopeLabel()`, `conditionsSummary()`, `usageLabel()`,
  `validityLabel()`.
  - **Done.** One trap found and fixed in the browser: Laravel infers the categories pivot
    as `category_coupon` (alphabetical), so the relation names `coupon_category` outright.
  - Files: `app/Models/Coupon.php`

- [x] **Task 3: `CouponFactory`** — `percentage()`, `flat()`, `freeDelivery()`, `expired()`,
  `inactive()`.
  - Files: `database/factories/CouponFactory.php`

## Checkpoint: Foundation
- [x] `migrate --pretend` valid, `php -l` and `pint` clean

## Phase 2: Reachable

- [x] **Task 4: Permissions, nav, routes** — `coupons` seeded and `promotions` dropped from
  the catalog; Coupons placed where Promotions was; 8 routes behind `admin.permission:coupons.*`.
  - **Done.** `route:list --path=admin/coupons` lists all eight. Note: the nav was
    restructured by the user in parallel (Catalog → Products, Promotions gone); Coupons sits
    between Customers and Settings and reads correctly.
  - Files: `RolePermissionSeeder.php`, `config/admin.php`, `routes/web.php`

## Checkpoint: Reachable
- [x] Routes listed, nav shows Coupons and no Promotions

## Phase 3: Write path

- [x] **Task 5: Create/store and edit/update** — form, conditional fields, generator, scope
  picker, validation.
  - **Done.** Conditional fields verified: percentage shows value + cap + min (label
    "Percentage"), flat hides the cap (label "Discount amount"), free delivery hides all
    three. The generator filled `WD7EYEK3`. The picker searched products, picked one, and
    wrote `<input name="product_ids[]" value="1">` behind a removable chip; the edit page
    reopened with the chip and cap intact. Validation refused a 150% coupon
    ("A percentage must be more than 0 and at most 100.") and a `products` scope with no
    picks ("Pick at least one product this coupon applies to."). A free-delivery coupon
    stored no value or cap.
  - Files: `CouponController`, `app/Http/Requests/Admin/Coupon/*`,
    `resources/views/admin/coupons/{create,edit,_form}.blade.php`, `resources/js/admin.js`

- [x] **Task 6: Delete** — row and its pivot rows removed.
  - **Done.** After delete: `coupons=0 pivots_p=0 pivots_c=0`.
  - Files: `CouponController@destroy`, `index.blade.php`

## Checkpoint: Write path
- [x] Types save and validate correctly; scope picks persist; delete cleans pivots

## Phase 4: Read path

- [x] **Task 7: Index** — stat strip (total/active/expired/used), table of code + name +
  description, discount, conditions, used, validity, switch, edit/delete; search.
  - **Done.** With three demo coupons the strip read `Total 3 · Active 2 · Expired 1 ·
    Used 50`; each row carried every column; no horizontal overflow at 1297px. One copy
    defect fixed on the way: the switch said "Active" while the *stat* "Active" means
    usable-now, so the switch now reads **On/Off** and the expired badge reads **Expired**.
  - Files: `resources/views/admin/coupons/index.blade.php`, `CouponController@index`

## Checkpoint: Read path
- [x] Stats and rows correct; empty state present

## Phase 5: Index status toggle

- [x] **Task 8: Status switch** — per-row `PATCH`, flips only its row, stays on the list.
  - **Done.** Toggling the only coupon flipped `aria-checked` true→false, left the URL on
    `/admin/coupons`, flashed "Coupon CC76FMHC is off.", and moved the stat `Active 1 → 0`.
  - Files: `index.blade.php`, `CouponController@toggle`

## Checkpoint: Status toggle
- [x] Toggle persists, stays on the list, and the stats follow

## Phase 6: Prove and finish

- [x] **Task 9: Feature tests** — 10 tests: stats, percentage with cap + upper-casing,
  free delivery clearing value/cap, >100% refused, products scope needing a pick, scope
  pivots saved and cleared on switch, duplicate code, delete cascading pivots, toggle, 403.
  - **Done, not run.** `php artisan test --filter=CouponControllerTest` cannot connect:
    this PHP build has `pdo_sqlite` disabled — the gap `todo.md` already records. Every
    behaviour above was proven through the console against the real database instead, and
    the test rows were removed afterwards.
  - Files: `tests/Feature/CouponControllerTest.php`

- [x] **Task 10: Finish pass** — build, detector, layout check.
  - **Done, screenshots blocked.** `npm run build` clean; `impeccable detect --json` on the
    four views `[]`. **No screenshots were captured:** the browser window was not visible to
    the OS and this surface has no way to raise it, so `browser.screenshot` refused every
    attempt. Layout, columns and overflow were verified by live measurement instead
    (`overflowX: false`, 4-up stat strip, three rows). Mobile remains unmeasured for the
    same reason. This is recorded, not silently skipped.
  - Files: changed views

## Checkpoint: Complete
- [x] Tests run-or-recorded · build clean · detector `[]`
- [ ] Review with the user
