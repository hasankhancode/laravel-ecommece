# Tasks: Delivery Charge

Each task is done when its acceptance criteria pass and its verification step has been
run. Companion plan: `tasks/delivery-plan.md`.

## Phase 1: Foundation

- [x] **Task 1: `delivery_areas` table** — `name` (unique), `charge` (`decimal(10,2)`),
  `description` (nullable), `sort_order` (uint, default 0), `status` (default active);
  index on `sort_order`.
  - **Done.** `migrate --pretend` printed the create-table SQL; migration ran.
  - Files: `database/migrations/2026_10_15_125924_create_delivery_areas_table.php`

- [x] **Task 2: `DeliveryArea` model** — statuses, casts, `isActive()`, `scopeOrdered()`.
  - Files: `app/Models/DeliveryArea.php`

- [x] **Task 3: `DeliveryAreaFactory`** — `inactive()`, `sorted(int)`.
  - Files: `database/factories/DeliveryAreaFactory.php`

## Checkpoint: Foundation
- [x] `migrate --pretend` valid; `php -l` and `pint` clean

## Phase 2: Reachable

- [x] **Task 4: Controller, routes, nav**
  - **Done.** `route:list --path=admin/settings` lists all 7 delivery routes behind
    `settings.view` / `settings.update`; **Delivery Charge** sits under Settings.
  - Fixed on the way: General Settings carried `match => admin.settings.*`, which would
    now light it up on the delivery pages too, so it was narrowed to
    `admin.settings.general*`. Only one nav item is current at a time (verified).
  - Files: `app/Http/Controllers/Admin/DeliveryAreaController.php`, `routes/web.php`,
    `config/admin.php`

## Checkpoint: Reachable
- [x] Routes listed, nav item live, one current item

## Phase 3: Write path

- [x] **Task 5: Add and edit**
  - **Done.** A valid save added "Chattogram" (150, sort 4, with a description); the edit
    page reopened it filled (charge `150.00`, status active, label "Delivery charge (৳)")
    and saved a change to `175.50` + inactive. A second "inside dhaka" was refused
    ("inside dhaka is already charging delivery. Edit that area instead.") and an empty
    charge was refused ("A delivery charge needs an amount."), both keeping the typed input.
  - Files: `app/Http/Requests/Admin/DeliveryArea/{Store,Update}DeliveryAreaRequest.php`,
    `resources/views/admin/settings/delivery-areas/{create,edit,_form}.blade.php`

- [x] **Task 6: Delete**
  - **Done.** "Chattogram deleted." and the row went; three rows remained.
  - Files: `DeliveryAreaController@destroy`, `index.blade.php`

## Checkpoint: Write path
- [x] Areas save and validate; delete works

## Phase 4: Read path

- [x] **Task 7: The list**
  - **Done.** Rows read in sort order with **running serials 1–4**, area, charge, description,
    status and actions; the charge column heading reads "Charge (৳)"; no horizontal overflow
    at 1297px. The empty state carries the add action.
  - Files: `resources/views/admin/settings/delivery-areas/index.blade.php`

- [x] **Task 8: Status toggle**
  - **Done.** Toggling Suburbs flipped only that row (`false → true`), stayed on the list and
    flashed "Suburbs is on."
  - Files: `index.blade.php`, `DeliveryAreaController@toggle`

## Checkpoint: Read path
- [x] Ordered list with serials; toggle verified

## Phase 5: Prove and finish

- [x] **Task 9: Feature tests** — 9 tests: sort order, create, blank sort order → 0,
  duplicate name refused, empty charge refused, update, delete, toggle, 403.
  - **Done, not run.** `php artisan test --filter=DeliveryAreaTest` cannot connect: this PHP
    build has `pdo_sqlite` disabled — the gap `todo.md` already records. Every behaviour was
    proven through the console against the real database instead, and the seeded rows were
    removed afterwards.
  - Files: `tests/Feature/DeliveryAreaTest.php`

- [x] **Task 10: Finish pass**
  - **Done.** `npm run build` clean; `impeccable detect --json` `[]`; layout measured at
    1297px with no overflow; switch 36×20.
  - **The ৳ wrinkle was real and is fixed.** The planned risk landed: measuring the header's
    glyph showed the mono stack is fixed-width (digit = letter = 9.375px) while `৳` measured
    10.52px — proof it was falling back to another face. The fix keeps the symbol out of the
    mono face: a documented `@utility taka` in `admin.css` sets just that glyph in the sans
    face, and the heading wraps it (`Charge (৳)`) via an `HtmlString` header, which Blade's
    `{{ }}` leaves unescaped. The symbol now measures 6.29px in Instrument Sans.
  - **No screenshots captured:** the browser window was not visible to the OS and this
    surface cannot raise it, so `browser.screenshot` refused (the same block recorded in
    `coupon-todo.md` and `settings-todo.md`). Mobile is unmeasured for the same reason;
    layout verified by measurement instead.

## Checkpoint: Complete
- [x] Tests run-or-recorded · build clean · detector `[]`
- [ ] Review with the user
