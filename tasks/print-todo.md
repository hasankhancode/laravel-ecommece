# Tasks: Invoice & sticker printing

Each task is done when its acceptance criteria pass and its verification step has been
run. Companion plan: `tasks/print-plan.md`.

## Phase 1: Foundation

- [x] **Task 1: `printed` on orders**
  - Acceptance: an `orders.printed` boolean column, default false; `printed` fillable and
    cast to boolean; a factory `printed()` state.
  - **Done.** Column added and read back (`printed_col=yes`); the list shows a **Printed**
    badge on printed rows.
  - Files: `database/migrations/2026_10_15_141126_add_printed_to_orders_table.php`,
    `app/Models/Order.php`, `database/factories/OrderFactory.php`
  - Scope: XS

## Checkpoint: Foundation
- [x] `migrate --pretend` valid; `php -l` and `pint` clean

## Phase 2: Reachable and selectable

- [x] **Task 2: Print routes**
  - **Done.** `route:list --path=admin/orders/print` lists both, behind `orders.view`.
  - Files: `routes/web.php`, `OrderController`
  - Scope: S

- [x] **Task 3: The order list selection**
  - **Done.** Three tick-boxes and both buttons reach `#orders-print` by `form=`; select-all
    toggled the label to "Clear selection"; the count read "1 selected" / "3 selected"; the
    invoice button was disabled at zero. **`nestedForms: 0`** — the trap is avoided.
  - Files: `resources/views/admin/orders/index.blade.php`, `resources/js/admin.js`
  - Scope: M

- [x] **Task 4: The print layout and the marking**
  - **Done.** The print page has no sidebar and no navbar. After loading the invoice, orders
    3 and 4 read `printed = true` and order 1 stayed `false`; after the sticker page, all
    three chose `true`.
  - Files: `resources/views/components/layouts/print.blade.php`, `OrderController`
  - Scope: M

## Checkpoint: Reachable and selectable
- [x] Routes listed; selection works and no nested forms; the print page is bare and marks

## Phase 3: The invoice

- [x] **Task 5: The invoice document**
  - **Done.** Rendered for the chosen orders with the shop header (falling back with empty
    settings), customer, items and money.
  - Files: `resources/views/admin/orders/print/invoice.blade.php`
  - Scope: M

- [x] **Task 6: Two per sheet**
  - **Done.** Each invoice measures **138mm** (522px); two to an A4 sheet (2×138 ≤ 277mm
    printable). Three orders gave `breakAfter: ["auto","page","auto"]` — 2 + 1 across two
    sheets.
  - Fixed on the way: the cut rule first sat on every invoice after the first, which drew a
    stray dashed line at the top of a fresh sheet; it is now `:nth-child(2n)`, so it only
    lands **between** the two on a sheet.
  - Files: `invoice.blade.php`, `resources/css/admin.css` (print section)
  - Scope: M

## Checkpoint: The invoice
- [x] One and two orders measured on the sheet; the cut line only between the pair

## Phase 4: The sticker

- [x] **Task 7: The sticker document** *(superseded by Task 10)*
  - **Done.** Three orders printed three labels; each measured **283×378px = exactly
    75×100mm**, `@page { size: 75mm 100mm; margin: 0 }`, `break-after: page` on every label
    but the last, and the shop name falling back to `config('app.name')`.
  - Files: `resources/views/admin/orders/print/sticker.blade.php`, `resources/css/admin.css`
  - Scope: M

## Checkpoint: The sticker
- [x] N orders, N labels, each a 75×100mm page

## Phase 5: Prove and finish

- [x] **Task 8: Feature tests**
  - Acceptance: the invoice page renders the chosen orders and only those; the sticker page
    likewise; both mark the chosen orders printed; an order not chosen stays unprinted; a
    staff member without `orders.view` is refused.
  - **Done, not run.** Five tests written (chosen-orders-only, marking both ways, the barcode
    in the markup, the empty sheet, 403). `php artisan test --filter=OrderPrintTest` cannot
    connect — the `pdo_sqlite` gap this repo already records — so the behaviour was proven in
    the console instead.
  - Files: `tests/Feature/OrderPrintTest.php`
  - Scope: M

- [x] **Task 9: Finish pass**
  - **Done.** `npm run build` clean; `impeccable detect --json` `[]` on the four changed
    views; sheet sizes measured live (invoice 138mm, label 75×100mm).
  - Files: changed files
  - Scope: S

## Checkpoint: Complete
- [ ] Tests run-or-recorded · build clean · detector `[]` · user review

## Phase 6: The sticker, rebuilt to the demo

- [x] **Task 10: A barcode for the order's number** *(candidate 3)*
  - **Done.** `picqer/php-barcode-generator` v3.3.0 installed and confirmed loading
    (`class_exists` true, `TYPE_CODE_128` true); the sticker renders a Code128 as inline SVG,
    server-side — nothing races the auto-print. Measured 28px tall on the sheet.
  - Files: `composer.json`, `OrderController`, `sticker.blade.php`
  - Scope: S

- [x] **Task 11: The label's layout**
  - **Done.** Wordmark (the logo, or the name when there is none), phone and email from
    General Settings, the barcode, the dashed customer box (name, phone, address, invoice,
    date), the **TOTAL CASH COLLECTION** box holding the due, every item line with price, qty
    and total, Subtotal / Delivery / Grand total, and the demo's two closing lines. The number
    under the bars was removed on request — it is already inside the barcode and beside
    "Invoice:".
  - Files: `sticker.blade.php`, `resources/css/admin.css`
  - Scope: M

- [x] **Task 12: Overflow measured**
  - **Done, with a stated limit.** The label's type was far too large at first — content
    measured 451px against a 378px (100mm) box, so `overflow: hidden` would have cut the
    footer. Type and spacing were tightened to the demo's own scale and the item rows fixed to
    one line each (truncated, with the full name in a `title`). Now: **1 line 320px, 2 → 323,
    3 → 339, 5 → 370** against 378 — five lines fit with 8px to spare, and **six would clip
    the footer**. That is the limit; it is stated here rather than hidden.
  - Files: `sticker.blade.php`, `admin.css`
  - Scope: S

## Checkpoint: The sticker, rebuilt
- [x] Wordmark, contact, barcode, customer box, cash box, lines, totals and footer inside one
      75×100mm label; the cash box equals the due and the grand total equals the order's total
- [ ] Six-or-more-line orders: either accepted as clipped, or the label says so

## Also fixed while here
- [x] The invoice printed the shop's **logo and its name**. It now shows the logo, or the name
      when there is no logo — never both.
