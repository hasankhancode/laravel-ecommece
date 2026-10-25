# Couriers — task list

Plan: `tasks/couriers-plan.md`

## Phase 1 — Foundation

- [x] Task 1 — `couriers` table, model, factory, seeded static `pathao` row
- [x] Task 2 — `order_shipments` table, model, factory
- [x] Task 3 — `couriers.*` permissions + Settings navigation

## Phase 2 — Couriers settings

- [x] Task 4 — settings index (logo/monogram, name, driver, status, actions)
- [x] Task 5 — manual courier create / edit / delete, logo upload
- [x] Task 6 — static courier configure (credentials write-only, store id, weight)

## Phase 3 — Pathao client

- [x] Task 7 — `PathaoTokenManager` (issue, refresh, lock, 401 once)
- [x] Task 8 — `PathaoClient` (create order, cities, zones, areas)
- [x] Task 9 — location endpoints + 24 h cache

## Phase 4 — Order form

- [x] Task 10 — courier block (courier select, city → zone → area, manual tracking id)
- [x] Task 11 — validation (courier on confirmed, city + zone for Pathao, one shipment)
- [x] Task 12 — submit after commit, persist created / failed / unknown

## Phase 5 — Order index

- [x] Task 13 — status cell shows courier logo or name + tracking id
- [x] Task 14 — action-required row (danger-soft, edge, line, link)

## Phase 6 — Resolution

- [x] Task 15 — retry shipment (confirmation when unknown)
- [x] Task 16 — manual tracking id resolves a failed shipment

## Phase 7 — Steadfast (second static courier)

- [x] Task 17 — `steadfast` driver, seeded row, logo, `external_id` on shipments
- [x] Task 18 — `SteadfastClient` (two keys, invoice, COD, tracking code)
- [x] Task 19 — driver dispatch in `ShipmentBooker`, per-driver payloads
- [x] Task 20 — configuration form per driver (two keys, no store or weight)
- [x] Task 21 — per-driver validation (address 490, name 100, note 480)
- [x] Task 22 — mocked tests: success, 401, 422, failing body, timeout, 500

## Phase 8 — Finish

- [x] Task 23 — PRODUCT.md + DESIGN.md
- [x] Task 24 — full suite, Pint (screenshot round pending a console sign-in)

## Open

- Pathao and Steadfast credentials are the shop's to fill; both rows ship switched off.
- Live screenshot round of the three surfaces needs the console password.
