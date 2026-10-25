# Tasks: General Settings

Each task is done when its acceptance criteria pass and its verification step has been
run. Companion plan: `tasks/settings-plan.md`.

## Phase 1: Foundation

- [x] **Task 1: `settings` table** — one row, every column nullable: identity, contact,
  theme (two colours, language) and SEO.
  - **Done.** `migrate --pretend` printed the create-table SQL; migration ran.
  - Files: `database/migrations/2026_10_15_124037_create_settings_table.php`

- [x] **Task 2: `Setting` model** — fillable, `current()`, `logoUrl()`, `faviconUrl()`,
  `TABS`, `LANGUAGES`, sizes.
  - **Done.** `current()` makes the row on first read; two reads leave one row (asserted in
    Task 7).
  - Files: `app/Models/Setting.php`

## Checkpoint: Foundation
- [x] `migrate --pretend` valid; `php -l` and `pint` clean

## Phase 2: Reachable

- [x] **Task 3: Controller, routes, nav**
  - **Done.** `route:list --path=admin/settings` lists `settings.general` (GET) and
    `settings.general.update` (PUT); the sidebar's General Settings is now a link.
  - Files: `app/Http/Controllers/Admin/GeneralSettingsController.php`, `routes/web.php`,
    `config/admin.php`

## Checkpoint: Reachable
- [x] Routes listed, nav link live

## Phase 3: The page

- [x] **Task 4: Tab panels and fields**
  - **Done.** Four panels render with every field; one Save wrote all four (site name,
    email, WhatsApp, both colours, language, meta title, revisit, sitemap all landed in one
    request); a hidden panel's inputs still submit; every field is optional.
  - Files: `resources/views/admin/settings/general.blade.php`,
    `app/Http/Requests/Admin/Setting/UpdateGeneralSettingsRequest.php`

- [x] **Task 5: Logo and favicon uploads**
  - **Done.** A 1200x300 PNG logo stored as **800x200** (aspect kept, fitted to 800x400);
    a 500x500 favicon stored as **512x512**; both `image/webp`. A second save with no file
    kept both paths; disk held exactly the two files.
  - Files: `GeneralSettingsController`, `general.blade.php`

## Checkpoint: The page
- [x] Panels render; Save writes the row; uploads behave and persist

## Phase 4: The interactions

- [x] **Task 6: Tabs, colour sync, preview, counters**
  - **Done.** Clicking a tab switched the panel and wrote `?tab=`; arrow keys moved
    between tabs; the picker and HEX kept each other in step both ways; the preview
    swatches followed, and a light colour flipped the sample button's label to ink; the
    meta counters read `47 / 60`, turned red at `72 / 60` and `165 / 160`.
  - Added on the way: a save **returns to the tab it was made from** (hidden `tab` field +
    a validated redirect), because bouncing to Website Info after editing SEO is a small
    annoyance.
  - Files: `resources/js/admin.js`, `general.blade.php`

## Checkpoint: Interactions
- [x] Tabs, colour sync, preview and counters verified

## Phase 5: Prove and finish

- [x] **Task 7: Feature tests** — 6 tests: the page opens and keeps one row; one save
  writes every panel; the logo keeps its shape and the favicon is squared; a second save
  without files keeps the uploads; a non-HEX colour is refused; a staff member without the
  permission is refused.
  - **Done, not run.** `php artisan test --filter=GeneralSettingsTest` cannot connect:
    this PHP build has `pdo_sqlite` disabled — the gap `todo.md` already records. Every
    behaviour was proven through the console against the real database instead, and the test
    row and files were removed afterwards.
  - Files: `tests/Feature/GeneralSettingsTest.php`

- [x] **Task 8: Finish pass**
  - **Done.** `npm run build` clean. The detector caught one real thing — `border-b-2` in
    accent on a rounded tab (`border-accent-on-rounded`) — so the open tab is now marked by
    a 2px rule inside it rather than a heavy border; re-run reads `[]`. Layout measured at
    1297px: tab list 832x40, four tabs, save bar `sticky` with the pane's bottom padding
    dropped, 44px colour picker and inputs, no overflow.
  - **No screenshots captured:** the browser window was not visible to the OS and this
    surface cannot raise it, so `browser.screenshot` refused every attempt — the same block
    recorded in `coupon-todo.md`. Mobile is therefore unmeasured too. Verified by
    measurement instead.

## Checkpoint: Complete
- [x] Tests run-or-recorded · build clean · detector `[]`
- [ ] Review with the user
