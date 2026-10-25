# Implementation Plan: Coupon module

## Overview

A Coupon module in the console: a statted index (total / active / expired / used, then a
paginated list with a status toggle), a create page whose fields depend on the discount
type (with a code generator and a product/category scope picker), an edit page, and
delete. The storefront does not redeem coupons yet — that is the storefront plan's job —
so a coupon's usage count exists and stays 0.

**Promotions goes.** The inert Promotions group (Discounts / Campaigns, both unbuilt) is
removed; **Coupons** takes its place as a top-level item with its own `coupons.*`
permissions. The old `promotions` permission rows stay in the database (the seeder is
additive and deletes nothing) and are flagged, not purged.

## Architecture Decisions

- **One coupon table plus two pivots.** `coupons` holds the rule; `coupon_product` and
  `coupon_category` hold the scope. `scope` says which pivot is in play (`all`,
  `products`, `categories`), so the form never has to guess from two lists at once.
- **The discount type chooses the fields.** `flat` needs an amount; `percentage` needs a
  percent and may take a maximum-off cap; `free_delivery` needs neither. The rules are
  conditional in the request, so a flat coupon cannot store a percent.
- **Validity is a window, not a switch.** `starts_at` and `ends_at` are both nullable;
  null means open on that end. Status (`active`/`inactive`) is the switch.
- **The headline numbers are defined, not guessed.** *Active* = switch on AND now inside
  the window AND under `usage_limit`. *Expired* = `ends_at` in the past. *Used* = the sum
  of `used_count`. A coupon is at most one of active or expired.
- **`used_count` is a stored column with no writer yet.** A later redemption path
  increments it; the console only reads it. Redemptions are not modelled here.
- **The scope picker is a searchable dialog.** Products are searched through a small JSON
  endpoint; categories are handed to the page (there are few). Picked ids ride as hidden
  inputs and show as removable chips.
- **Reuses the console's parts.** `x-admin.card`, `x-admin.table`, `x-admin.badge`,
  `x-admin.delete-action`, the `[data-dropdown]` dialog behaviour, and the status switch
  shape built for Slider.

## Task List

### Phase 1: Foundation

- [ ] Task 1: `coupons` table + `coupon_product` / `coupon_category` pivots
- [ ] Task 2: `Coupon` model — type/scope/status constants, casts, relations, helpers
- [ ] Task 3: `CouponFactory` (+ `expired()` / `inactive()` states)

### Checkpoint: Foundation
- [ ] `migrate --pretend` prints valid SQL for all three tables
- [ ] `php -l` and `vendor/bin/pint` clean

### Phase 2: Reachable

- [ ] Task 4: `coupons` permission module seeded, `promotions` removed from the catalog;
      Promotions nav group removed and a top-level **Coupons** item added; routes
      (`coupons.*` + the picker's `options` endpoint) behind `admin.permission:coupons.*`

### Checkpoint: Reachable
- [ ] `route:list --path=admin/coupons` lists every route
- [ ] The sidebar shows Coupons where Promotions was, and no Promotions group
- [ ] A staff member without `coupons.view` is refused with 403

### Phase 3: Write path

- [ ] Task 5: Create/store and edit/update — the form, conditional fields per type, the
      code generator, the scope picker, and validation
- [ ] Task 6: Delete

### Checkpoint: Write path
- [ ] A percentage coupon saves percent + optional cap; a flat coupon saves an amount; a
      free-delivery coupon saves neither, and each is refused if the wrong field is sent
- [ ] The generator fills a code; the scope picker saves product ids (or category ids)
      and the coupon keeps them on re-edit
- [ ] Delete removes the coupon and its pivot rows

### Phase 4: Read path

- [ ] Task 7: Index — the four stats, the paginated list (code, truncated description,
      discount, conditions, usage count, validity, status toggle, edit/delete), search

### Checkpoint: Read path
- [ ] Stats match the seeded data (total, active, expired, used)
- [ ] Each row summarises its discount and conditions; the empty state carries the action

### Phase 5: Index status toggle

- [ ] Task 8: A per-row switch flipping `status` and redirecting back, as on Slider

### Checkpoint: Status toggle
- [ ] Toggling flips only that row, stays on the list, and moves the active/expired stats

### Phase 6: Prove and finish

- [ ] Task 9: Feature tests (create per type, conditional validation, scope pivots, edit,
      delete, toggle, stats, 403)
- [ ] Task 10: Finish pass — build, detector, screenshots, DESIGN.md check

### Checkpoint: Complete
- [ ] Tests run (or the `pdo_sqlite` gap recorded, as the repo already does)
- [ ] `npm run build` clean · `impeccable detect` `[]` · user review

## Risks and Mitigations

| Risk | Impact | Med |
|---|---|---|
| `used_count` has no writer | Low | Stored and read only; a later redemption path increments it. Documented, not faked. |
| `per_user_limit` has no user in the console | Low | Stored as a rule for the later checkout; the console only edits it. |
| A wrong field sent for the type (percent on a flat coupon) | Med | Conditional request rules null out fields that do not belong to the type. |
| Scope says `products` but no products picked | Med | `required_if` on the picks; the coupon cannot save in that state. |
| Duplicate codes | Med | Unique index on `code`; codes are upper-cased on save. |
| A large catalog in the picker | Low | Products are searched through the endpoint, capped per query; categories are few and render whole. |
| Removing Promotions leaves old permission rows | Low | Seeder is additive; rows are left and reported. A purge is a separate, confirmed step. |

## Open Questions

- Whether the leftover `promotions.*` permission rows should be purged.
- Whether redemption (and a `coupon_redemptions` table) lands in the storefront plan.
- Whether Campaigns returns as a module of its own later.
