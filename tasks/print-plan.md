# Implementation Plan: Invoice & sticker printing

## Overview

From the order list, staff tick orders and press **Print invoice** or **Print sticker**.
Both land on a print page that marks the chosen orders printed and opens the browser's
print dialog, with a **Print** button to send it again.

Invoices tile **two to an A4 sheet** with a dashed cut line between them; stickers print
**one 75×100mm label per order**. The shop's own details on both documents come from
General Settings.

## Architecture Decisions

- **The selection cannot wrap the table.** Every order row already holds its own delete
  form, and a form inside a form is dropped by the parser along with everything after it
  (DESIGN.md's own rule). So the tick-boxes and the two buttons reach a **sibling empty
  form** by `form="orders-print"`, and the two buttons differ only by `formaction`.
- **A `printed` flag on the order**, boolean, default false. The model has none today, so
  one is added; the list shows a **Printed** badge so the state is visible where the work
  is.
- **The print page marks on open**, which is the flow the brief describes: the redirect
  lands, the page marks every chosen order printed, then prints. It is a page load that
  writes — accepted deliberately, and idempotent (opening again re-marks what is already
  true).
- **One size per document, set by the page.** `@page` cannot be scoped by a class, and the
  two documents want different sheets (A4 against 75×100mm), so each print view pushes its
  own `@page` into the shared print layout.
- **A bare print sheet.** The print pages use their own layout: no sidebar, no navbar, no
  console chrome — the sheet is the page. They still load `admin.css` so the tokens and
  Instrument Sans apply.
- **Two per sheet by measurement, not by hope.** Each invoice takes half the A4 height, the
  first carries the dashed cut border, and a page break lands after every pair.
- **The label is the shop's own, not a slip.** Rebuilt to the demo: the shop's wordmark and
  contact line, a scannable barcode, the customer block, what to collect, the item lines and
  the totals — a mini invoice, because that is the label the shop already uses.
- **The barcode is rendered server-side**, from `picqer/php-barcode-generator`, for the same
  reason nothing else on these sheets needs script: the bars are in the HTML before the print
  dialog opens, so nothing can race it.
- **Printing is `orders.view`.** Turning a list into paper is part of working the list, so
  no new permission and no seeder change.

## Task List

### Phase 1: Foundation

- [ ] Task 1: `printed` column on `orders` (boolean, default false) + model fillable/cast +
      a factory `printed()` state

### Checkpoint: Foundation
- [ ] `migrate --pretend` prints the alter-table SQL; `php -l` and `pint` clean

### Phase 2: Reachable and selectable

- [ ] Task 2: The two print routes behind `admin.permission:orders.view`
- [ ] Task 3: The order list — a tick-box column with a select-all, the sibling print form,
      a selection bar carrying **Print invoice** and **Print sticker**, and the **Printed**
      badge
- [ ] Task 4: The print layout (`x-layouts.print`) and the marking both pages share

### Checkpoint: Reachable and selectable
- [ ] `route:list --path=admin/orders/print` lists both routes
- [ ] Ticking a row and pressing Print invoice lands on the print page; the order is marked
      printed and its badge appears in the list
- [ ] The page has no sidebar or navbar; the print dialog opens by itself

### Phase 3: The invoice

- [ ] Task 5: The invoice document — shop details from General Settings, the order's number,
      date, customer, items, money and note
- [ ] Task 6: Two per A4 sheet with a dashed cut line and a page break after each pair,
      plus the `@page` size and the print styles

### Checkpoint: The invoice
- [ ] One order prints one invoice on one sheet; two orders print two invoices on one sheet,
      split by a dashed rule

### Phase 4: The sticker

- [x] Task 7: The sticker document — built: one 75×100mm page per order, carrying the
      number, name, phone, address, total and due. **Superseded by Task 10**, which rebuilds
      it to the demo's layout.

### Checkpoint: The sticker
- [x] N orders print N stickers, each its own 75×100mm page

### Phase 5: Prove and finish

- [ ] Task 8: Feature tests (both pages render for chosen orders, marking flips `printed`,
      ids are respected, an empty selection is refused or renders nothing, 403 without the
      permission)
- [ ] Task 9: Finish pass — build, detector, layout check, DESIGN.md check

### Checkpoint: Complete
- [ ] Tests run (or the `pdo_sqlite` gap recorded) · build clean · detector `[]` · user review

### Phase 6: The sticker, rebuilt to the demo

- [ ] Task 10: A barcode of the order's number, from `picqer/php-barcode-generator`,
      rendered **server-side** into the sheet so nothing races the auto-print
- [ ] Task 11: The label's layout — the shop's wordmark (its logo if set, else its name) with
      the phone and email from General Settings, the barcode, a dashed customer box (name,
      phone, address, invoice number, date), a **TOTAL CASH COLLECTION** box holding the due,
      every item line with price, qty and line total, then Subtotal / Delivery / Grand total,
      and the demo's two closing lines
- [ ] Task 12: Overflow measured — a five-line order must still fit 100mm, or the label
      states what happened rather than clipping in silence

### Checkpoint: The sticker, rebuilt
- [ ] A label carries the wordmark, contact line, scannable barcode, customer box, cash box,
      item lines, totals and footer, all inside 75×100mm
- [ ] The demo's numbers checked against a real order: cash collection equals the due,
      grand total equals the order's total

## Risks and Mitigations

| Risk | Impact | Mitigation |
|---|---|---|
| A tick-box form wrapping the table would break every row's delete | High | A sibling form plus `form=` attributes; verified in the browser that deletes still work. |
| `@page` cannot differ per page in one stylesheet | Med | Each print view pushes its own `@page` into the layout. |
| Two invoices drift off the sheet by a pixel or two | Med | Each takes exactly half the printable A4 height with `box-sizing: border-box`, measured in the browser. |
| The browser's print scaling shrinks a 75×100mm label | Med | `@page { size: 75mm 100mm; margin: 0 }` and a mm-sized sticker, so nothing is scaled to fit. |
| A page load that writes | Low | Accepted by the brief; it is idempotent and only sets an already-true flag. |
| The settings are empty when the invoice prints | Low | Blank lines are skipped and the name falls back to `config('app.name')`. |
| An empty selection opens a blank sheet | Low | The routes take `ids[]` and simply render nothing when none are given. |
| A barcode library adds a dependency (LGPL-3.0) | Low | Confirmed with the user; LGPL covers using it unmodified as a library, and SVG output means no GD is needed. |
| A long order outgrows a 75×100mm label | Med | Measured at five lines. The label is fixed at 100mm, so what does not fit must be visible rather than silently cut. |

## Open Questions

- Whether reprinting should clear the flag, or record when it was printed (a timestamp
  instead of a boolean).
- Whether the courier needs anything else on the label, such as a barcode.
- Whether a sticker should carry the shop's own details at the head.
