# Implementation Plan: Delivery Charge

## Overview

A **Delivery Charge** item under Settings: a list of delivery areas, an add form, an edit
form and a delete. Each row is an area with a charge, an optional description, a sort
order and a status. The section is gated by the existing `settings.view` /
`settings.update`, so the permission catalog and the seeder do not change.

The order form is **not** touched: it keeps its free Delivery charge number, and nothing
here writes to an order. This is the management surface only.

## Architecture Decisions

- **The row is an area; the charge is its value.** The table is `delivery_areas`, the model
  `DeliveryArea`, while the nav label is the one the brief names: **Delivery Charge**.
- **The name is unique.** Two rows called "Inside Dhaka" would charge two prices for one
  place; the store request refuses the second.
- **Charge is a decimal column**, `decimal(10,2)`, so it lines up with every other money
  column in the console — bare numbers, two places.
- **`৳` lives in the labels, not the values.** The column heading reads "Charge (৳)" and the
  field label "Delivery charge (৳)"; the cells print `60.00`. This matches the brief's own
  wording and keeps the mono numeric cells to digits. Known wrinkle: the table heading is
  the `label-micro` mono face, and `৳` is not in the system mono stack, so it may fall back
  — the heading wraps it in a sans span if the render looks pasted in.
- **Sort order is a number**, lower first, `sort_order` then `id` so ties stay stable. A
  blank sort order stores 0.
- **Status is the console vocabulary** (`active` / `inactive`) with the list toggle built
  for Slider and Coupon: a per-row `PATCH` that redirects back.
- **The serial number is the row's running position**, not its id, so the list reads 1, 2,
  3… across pages.
- **One form for add and edit**, as Categories does; a short form, so a plain save row
  rather than a save bar.

## Task List

### Phase 1: Foundation

- [ ] Task 1: `delivery_areas` table (name unique, charge, description, sort_order, status)
- [ ] Task 2: `DeliveryArea` model — statuses, casts, `ordered()` scope, `isActive()`
- [ ] Task 3: `DeliveryAreaFactory` (+ `inactive()`, `sorted()` states)

### Checkpoint: Foundation
- [ ] `migrate --pretend` prints valid SQL; `php -l` and `pint` clean

### Phase 2: Reachable

- [ ] Task 4: `DeliveryAreaController` + routes + the Settings nav link, behind
      `admin.permission:settings.view` / `settings.update`

### Checkpoint: Reachable
- [ ] `route:list --path=admin/settings/delivery-areas` lists every route
- [ ] The sidebar shows Delivery Charge under Settings

### Phase 3: Write path

- [ ] Task 5: Add and edit — one form for both, with validation
- [ ] Task 6: Delete

### Checkpoint: Write path
- [ ] An area saves with name, charge, description, sort order and status; editing reloads
      it filled; a second "Inside Dhaka" is refused; an empty charge is refused
- [ ] Delete removes the row and returns to the list with a flash

### Phase 4: Read path

- [ ] Task 7: The list — serial, area name, charge, description, status toggle, Edit and
      Delete, in sort order, with an Add button top right
- [ ] Task 8: The per-row status toggle

### Checkpoint: Read path
- [ ] Rows read in sort order with running serials; the empty state carries the add action
- [ ] Toggling flips only that row and stays on the list

### Phase 5: Prove and finish

- [ ] Task 9: Feature tests (list order and serials, add, edit, delete, duplicate name
      refused, empty charge refused, toggle, 403)
- [ ] Task 10: Finish pass — build, detector, layout check

### Checkpoint: Complete
- [ ] Tests run (or the `pdo_sqlite` gap recorded) · build clean · detector `[]` · user review

## Risks and Mitigations

| Risk | Impact | Mitigation |
|---|---|---|
| `৳` falls back out of the mono heading | Low | `৳` sits only in labels; the heading gets a sans span if the glyph looks wrong. |
| Two areas with one name | Med | `name` is unique; the second is refused with a readable message. |
| A tie in `sort_order` scrambles the order | Low | Also ordered by `id`, so a tie is stable. |
| Deleting an area an order mentioned | Low | Orders carry their own delivery charge; nothing references an area. |
| The order form still asks for a charge by hand | Low | Out of scope by the brief; the areas are for a later wiring. |

## Open Questions

- Whether the order form should later pick an area and fill the charge (and whether it may
  still override it).
- Where currency formatting lives once PRODUCT.md decides a currency.
