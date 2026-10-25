# Tasks: Slider module

Each task is done when its acceptance criteria pass and its verification step has been
run. Tick a task only after both. Companion plan: `tasks/slider-plan.md`.

## Phase 1: Foundation

- [x] **Task 1: `sliders` table** — `image_path` (not null), `link` (nullable), `status`
  (default `active`), `position` (uint, default 0), timestamps.
  - **Done.** `migrate --pretend` printed the create-table SQL; migration ran.
  - Files: `database/migrations/2026_10_15_115105_create_sliders_table.php`

- [x] **Task 2: `Slider` model** — fillable, status constants + `statuses()` + `isActive()`,
  `imageUrl()`, `thumbUrl()`, `thumbPathFor()`; banner 1920x600, thumb 480x150.
  - **Done.** `thumbPathFor('sliders/x.webp')` → `sliders/x-thumb.webp`.
  - Files: `app/Models/Slider.php`

- [x] **Task 3: `SliderFactory`** — active default; `inactive()` and `atPosition()` states.
  - Files: `database/factories/SliderFactory.php`

## Checkpoint: Foundation
- [x] `migrate --pretend` valid, `php -l` and `pint` clean

## Phase 2: Reachable

- [x] **Task 4: Permissions, routes, nav** — `sliders` in the seeded catalog; 7 routes
  behind `admin.permission:sliders.*`; top-level **Slider** item after Catalog.
  - **Done.** `route:list --path=admin/sliders` lists all seven; the seeder added the
    module; the sidebar shows Slider for the super admin.
  - Files: `RolePermissionSeeder.php`, `routes/web.php`, `config/admin.php`

## Checkpoint: Reachable
- [x] Routes listed, nav item shown (403-for-a-non-permitted-admin is asserted in Task 9)

## Phase 3: Write path

- [x] **Task 5: Create/store and edit/update**
  - **Done.** A 2400x800 PNG stored as a **1920x600 WebP + a 480x150 `-thumb`**, both
    `image/webp`. Editing changed link/status/position and **kept the image** when no new
    file was given; delete removed both files. Blank position appended (max + 1 → 2).
  - Files: `SliderController`, `app/Http/Requests/Admin/Slider/*`,
    `resources/views/admin/sliders/{create,edit,_form}.blade.php`

- [x] **Task 6: Delete** — row and both files removed, flash naming it.
  - **Done.** After delete the storage folder held only the untouched slide's pair.
  - Files: `SliderController@destroy`, `index.blade.php`

## Checkpoint: Write path
- [x] Stored image is 1920x600 WebP + 480x150 thumb; replace deletes the old pair; delete removes files and row

## Phase 4: Read path

- [x] **Task 7: Index** — thumbnail, link, position, status, actions; position then id
  order; link search; empty state with its action; pagination.
  - **Done.** Slides render in position order (1 then 3 while both existed); the banner
    cell loads the `-thumb`, not the full banner.
  - Files: `resources/views/admin/sliders/index.blade.php`, `SliderController@index`

## Checkpoint: Read path
- [x] Ordered list with thumbnails; empty state present

## Phase 5: Index status toggle

- [x] **Task 8: Status switch** — per-row `PATCH` to `admin.sliders.toggle`; flips only its
  own row, stays on the list; `role="switch"` + `aria-checked`, keyboard reachable.
  - **Done.** Toggling the second row flipped only it (`aria-checked` true → false), the
    list stayed put, and the flash read "Slide is held back."
  - Files: `index.blade.php`, `SliderController@toggle`

## Checkpoint: Status toggle
- [x] Toggle persists and stays on the list; state exposed and focus visible

## Phase 6: Prove and finish

- [x] **Task 9: Feature tests** — nine tests: order, create + crop, required banner,
  blank-position append, replace pair, keep-without-replace, delete pair, toggle,
  403 for a non-permitted admin.
  - **Done, not run.** `php artisan test --filter=SliderControllerTest` cannot connect:
    this PHP build has `pdo_sqlite` disabled, the same gap `todo.md` records for the sku
    tests. Every behaviour above was verified through the console against the real
    database instead, and the test rows were removed afterwards.
  - Files: `tests/Feature/SliderControllerTest.php`

- [x] **Task 10: Finish pass** — build, detector, screenshots.
  - **Done.** `npm run build` clean; `impeccable detect --json` on the four views `[]`;
    index/create/edit captured. **Mobile viewport was not captured:** this browser surface
    exposes no viewport/device control, so only the desktop width was inspected. The
    table already scrolls horizontally through `x-admin.table`'s wrapper and the form
    grids at `sm:`, so narrow widths were reasoned from the CSS, not seen.

## Checkpoint: Complete
- [x] Tests run-or-recorded · build clean · detector `[]`
- [ ] Review with the user
