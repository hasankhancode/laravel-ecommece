# Implementation Plan: Slider module

## Overview

A Slider module in the console: the storefront's home-page banners, managed by staff.
Each slide holds one wide image, an optional link and an active/inactive status, and sits
at a chosen position in the run. This plan covers the **back-office module only** — the
storefront carousel that will show these slides is a later plan, on the storefront's own
surface.

The module follows the Categories module closely (single image, status, list/form/delete)
with two differences: the image is cropped to a wide banner, not a square, and the index
carries a per-row status switch.

## Architecture Decisions

- **One table, one image.** `sliders` holds `image_path`, `link`, `status`, `position`.
  The image is intrinsic to the slide (unlike a product, which has many photos in their
  own table), so it is a column, not a child row.
- **The image is required.** A slide with no image is not a slide; the create form
  requires it and the column is non-nullable. Only an update may leave it in place.
- **Cropped to a wide banner on upload**, through the same `Image` facade the product
  photos use: EXIF orient, `cover(1920, 600)`, WebP. Two files are written together —
  the banner and a `-thumb` (480x150) for the list — and the pair is deleted together
  when the slide is deleted or its image replaced. The original upload is never stored.
- **Position is a number, not a drag.** `position` is an unsigned integer the form sets;
  the list orders by `position` then `id`, so equal positions are still deterministic. A
  blank position on create appends (max + 1).
- **Status is the Categories vocabulary** (`active` / `inactive`) and is the same string
  the module's status column stores, so the console has one notion of "on/off".
- **The toggle is server-rendered.** The index switch is a per-row `PATCH` that redirects
  back to the list, exactly like `x-admin.delete-action`. No page-less JS.
- **Own permission module.** `sliders.view/create/update/delete` join the seeded catalog;
  the toggle reuses `sliders.update`. A top-level **Slider** nav item.

## Task List

### Phase 1: Foundation

- [ ] Task 1: `sliders` table
- [ ] Task 2: `Slider` model — statuses, banner/thumb url helpers
- [ ] Task 3: `SliderFactory`

### Checkpoint: Foundation
- [ ] `php artisan migrate --pretend` prints valid SQL for the new table
- [ ] `php -l` and `vendor/bin/pint` clean on the new model and factory

### Phase 2: Reachable

- [ ] Task 4: `sliders.*` permission module (seeder), routes + `admin.permission` middleware, top-level nav item

### Checkpoint: Reachable
- [ ] `php artisan route:list --path=admin/sliders` lists all routes
- [ ] The Slider item shows in the sidebar for a super admin
- [ ] A non-super-admin without `sliders.view` gets 403

### Phase 3: Write path

- [ ] Task 5: Create/store and Edit/update, with the banner upload pipeline
- [ ] Task 6: Delete, removing the image pair

### Checkpoint: Write path
- [ ] A 2400x800 PNG uploads, is stored as a 1920x600 WebP and a 480x150 `-thumb`, both serving 200 `image/webp`
- [ ] Replacing the image rewrites the pair and deletes the old two files; position is unchanged
- [ ] Delete removes both files and the row

### Phase 4: Read path

- [ ] Task 7: Index — thumbnail, link, status, position; ordered by position; search; paginated

### Checkpoint: Read path
- [ ] The index lists slides in position order with their thumbnail, link and status
- [ ] An empty list renders the empty state with the action that fills it

### Phase 5: Index status toggle

- [ ] Task 8: A per-row status switch that flips active/inactive and redirects back

### Checkpoint: Status toggle
- [ ] Flipping the switch changes the stored status and keeps you on the list
- [ ] The switch has a visible focus ring and a state a screen reader can read

### Phase 6: Prove and finish

- [ ] Task 9: Feature tests for the module
- [ ] Task 10: Finish pass — build, detector, screenshots, DESIGN.md check

### Checkpoint: Complete
- [ ] Tests pass (or the driver gap is recorded, as the repo already does)
- [ ] `npm run build` clean, `impeccable detect` `[]`
- [ ] Review with the user

## Risks and Mitigations

| Risk | Impact | Mitigation |
|---|---|---|
| A tall upload loses most of its frame in a 16:5 crop | Med | `cover()` crops from the centre; the form says the target shape. A focal-point control is a later, additive change. |
| Two slides can share a position | Low | Order by `position` then `id`; no unique constraint, so a tie is stable, not a 500. |
| No alt text on slides | Low | Out of scope by the user's choice; the storefront plan must add it before the carousel ships. |
| The toggle reloads the page | Low | Accepted — it matches the console's row delete. Optimistic JS is an additive change if it is wanted. |
| `link` may be relative or absolute | Low | Validated loosely (`string`, `max:2048`), not `url`, so `/category/phones` is allowed. |

## Open Questions

- Where exactly the top-level **Slider** item sits in the nav (planned: after Catalog).
- Whether the storefront carousel ships in the next plan, and its alt-text rule.
- Whether slides ever need scheduling (start/end dates) — not in this build.
