# Implementation Plan: Couriers

## Overview

A Couriers area in Settings holds one row per courier. Pathao is a seeded, static row: it
carries a logo, a name, a status, and its own credentials, and it cannot be deleted and its
name and logo are not editable. Every other courier is an ordinary row with a name, an
optional logo and a status. On the order form, choosing **Confirmed** asks for a courier.
Choosing Pathao asks for city and zone (required) and area (optional) from Pathao's own
lists, and saving creates the parcel there and stores the consignment as the order's
tracking id. A booking that fails keeps the order, shows a red row on the order index, and
is resolved by retrying or by typing the tracking id by hand.

## Architecture Decisions

- **One shipment per order.** `order_shipments.order_id` is unique. "Not two couriers" and
  "not twice to the same courier" both fall out of the index, not out of application code.
- **`driver` on the courier row.** `pathao` for the static row, `manual` for rows staff add.
  A future static courier is a new driver plus a seeded row; nothing else changes shape.
- **Credentials live on the courier row, encrypted.** `client_secret` and `password` use the
  `encrypted` cast, are write-only in the form, and never reach the browser.
- **The HTTP call happens after the database transaction.** `store()`/`update()` keep their
  transaction; the shipment step runs after it commits, so a Pathao timeout never rolls back
  an order that the shop already accepted.
- **A booking has states, not a boolean.** `pending` (claimed, before the POST), `created`,
  `manual`, `failed` (explicit rejection — safe to retry), `unknown` (timeout or ambiguous
  response — never retried automatically).
- **Locations are cached, not stored.** City/zone/area lists cache for 24 hours keyed by
  parent id; the shipment stores the three chosen ids.
- **The token is one per courier row**, with `expires_at`, refreshed under a cache lock with
  a 60-second safety margin. A 401 renews once and never loops.

## Assumptions carried from the confirmed intent

- Manual couriers book nothing upstream: the form takes a tracking id typed by staff.
- Pathao needs city and zone; area is optional.
- A failure keeps the order; nothing retries by itself.
- `amount_to_collect` is the amount due; `merchant_order_id` is the order id; `item_type` 2,
  `delivery_type` 48; `item_quantity` 1 (parcels, not lines).
- No weight field exists on products, so each static courier carries a `default_weight`
  (seeded 0.5 kg) used for `item_weight`.

## Task List

### Phase 1 — Foundation

- [ ] **Task 1: `couriers` table and model.** Columns: `name` (unique), `slug`, `driver`,
      `logo_path`, `active`, `is_static`, `api_base_url`, `client_id`, `client_secret`
      (encrypted), `username`, `password` (encrypted), `store_id`, `default_weight`,
      `access_token` (encrypted), `refresh_token` (encrypted), `token_expires_at`.
      Model with casts, `isPathao()`, `isManual()`, `logoUrl()`, and scopes `active()`.
      Factory. Seed one `pathao` row (`is_static`, `driver` pathao, inactive until filled).
- [ ] **Task 2: `order_shipments` table and model.** `order_id` (unique, cascade),
      `courier_id`, `city_id`, `zone_id`, `area_id`, `tracking_id`, `courier_status`,
      `delivery_fee`, `state`, `last_error`, `submitted_at`. Model with casts and helpers
      `isFailed()`, `needsAction()`. Factory.
- [ ] **Task 3: `couriers` permissions.** `couriers.view/create/update/delete` in
      `RolePermissionSeeder`, re-seeded; navigation entry under Settings.

**Checkpoint:** migrations run, models round-trip in tests, nav shows for a super admin only.

### Phase 2 — Couriers settings

- [ ] **Task 4: index.** Table: logo or monogram, name, driver label, status switch,
      actions. Static rows show `Configure` only; manual rows show edit and delete.
- [ ] **Task 5: manual courier create/edit/delete.** Name (unique), optional logo upload
      (WebP plus the PNG twin used by mail, same pipeline as the shop logo), active switch.
- [ ] **Task 6: static courier configure.** Base URL, Client ID, Client Secret, Username,
      Password, Store ID, default weight, status. Secret and password write-only, blank
      keeps, a `remove_*` switch clears. `store_id` must be a positive integer.

**Checkpoint:** the Couriers page works end to end; a static row cannot be deleted or
renamed; secrets never appear in the HTML.

### Phase 3 — Pathao client

- [ ] **Task 7: `PathaoTokenManager`.** Issue by password grant, refresh, cache with the
      60-second margin, cache lock, re-read under the lock, one retry after a 401.
- [ ] **Task 8: `PathaoClient`.** `createOrder()`, `cities()`, `zones($city)`,
      `areas($zone)` — timeouts, JSON accept, tokens never logged.
- [ ] **Task 9: location endpoints + cache.** `GET couriers/pathao/cities`,
      `.../cities/{id}/zones`, `.../zones/{id}/areas`, 24-hour cache, `orders.view`.

**Checkpoint:** `Http::fake` tests cover issue, refresh, 401-once, malformed body, timeout,
and the `data.data` unwrapping.

### Phase 4 — Order form

- [ ] **Task 10: courier block.** Shown when status is Confirmed and no successful shipment
      exists: courier select (active rows), Pathao's city → zone → area cascade, manual
      courier's tracking id field.
- [ ] **Task 11: validation.** `courier_id` required on Confirmed; `recipient_city` and
      `recipient_zone` required when the courier is Pathao; area optional; phone must be 11
      characters for Pathao; one shipment per order.
- [ ] **Task 12: submit on save.** After commit, claim the shipment, call Pathao, persist
      `created` with the consignment, or `failed`/`unknown` with a sanitized reason.

**Checkpoint:** mocked booking from the form creates one shipment; a second save does not
post again.

### Phase 5 — Order index

- [ ] **Task 13: status cell.** When a shipment exists: the courier's logo if it has one,
      else its name, plus the tracking id in mono. Otherwise the status as today.
- [ ] **Task 14: action-required row.** `failed`/`unknown` rows get a faint `danger-soft`
      ground, a 2px danger edge, and the line *"Courier entry not made — action required"*
      linking to the order. `created` and `manual` never wear it.

**Checkpoint:** index shows logo/name + tracking; the red line clears the moment a shipment
succeeds.

### Phase 6 — Resolution

- [ ] **Task 15: retry.** `POST orders/{order}/shipment/retry`, `orders.update` permission.
      Clean for `failed`; for `unknown`, a confirmation that names the risk of a second
      parcel.
- [ ] **Task 16: manual tracking id.** `PUT orders/{order}/shipment/tracking` sets
      `tracking_id` and state `manual`; no retry offered afterwards.

**Checkpoint:** both paths clear the index flag and are covered by tests.

### Phase 7 — Finish

- [ ] **Task 17: documentation.** PRODUCT.md (couriers, booking, failure policy), DESIGN.md
      (courier block, index row, settings page).
- [ ] **Task 18: verification pass.** Full suite, Pint, a mocked-booking screenshot round of
      the three surfaces (settings, order form, index) at desktop and 390.

**Checkpoint:** suite green apart from the two known failures; screenshots inspected.

## Risks and Mitigations

| Risk | Impact | Mitigation |
|---|---|---|
| A timeout booked a parcel already | High — double delivery | `unknown` state, no automatic retry, retry behind a confirmation |
| Real Pathao calls during tests | High — real parcels | `Http::fake` everywhere; no live call without credentials in the courier row |
| Credentials leak into HTML or logs | High | `encrypted` casts, write-only form, no token in exceptions or logs |
| Long addresses exceed Pathao's 220 | Medium | Send as-is; the rejection lands in `last_error` verbatim |
| Order save blocked by a slow courier | Medium | HTTP after commit, 10-second timeout, failure recorded not thrown |
| City/zone drift | Low | 24-hour cache, refresh by reloading the list |

## Open Questions

- Pathao credentials and the approved store id are not supplied. The module ships
  configurable and tested against mocks; the operator fills the row before first use.
- Weight has no source in the catalog; `default_weight` per static courier is the v1
  answer. A real weight field would be its own change.
