# Tasks: Tracking Integrations

Each task is done when its acceptance criteria pass and its verification step has been
run. Companion plan: `tasks/tracking-plan.md`.

## Phase 1: The record

- [x] **Task 1: `tracking_integrations` table** — `platform` (string), `name` (string),
  `identifier` (string), `access_token` (`text`, nullable), `test_event_code` (string,
  nullable), `server_side` (bool, default false), `active` (bool, default true),
  timestamps; unique on `(platform, identifier)`.
  - **Done.** `db:table tracking_integrations` printed 10 columns; `access_token` is
    `text, nullable`; the only secondary index is
    `tracking_integrations_platform_identifier_unique` — compound on the pair.
  - Files: `database/migrations/2026_10_15_170632_create_tracking_integrations_table.php`

- [x] **Task 2: `TrackingIntegration` model** — platform constants (`PLATFORM_FACEBOOK`,
  `PLATFORM_TIKTOK`, `PLATFORM_GOOGLE_ANALYTICS`, `PLATFORM_GOOGLE_TAG_MANAGER`),
  `platforms()`, `platformLabel()`, `identifierLabel()`, `supportsServerSide()`,
  `isActive()`, `hasToken()`, `maskedToken()`, `scopeActive()`, `scopeOfPlatform()`,
  `#[Fillable]`, and casts: `access_token => encrypted`, `server_side` and `active` bool.
  - **Done.** Also `serverSidePlatforms()` and `tokenLabel()`: the credential is named for
    its platform (`Access Token (CAPI)` / `Events API Token`), so TikTok's form reads its
    own words rather than Meta's.
  - Files: `app/Models/TrackingIntegration.php`

- [x] **Task 3: `TrackingIntegrationFactory`** — states `forPlatform(string)`, `inactive()`,
  `serverSide()`, `withToken()`.
  - **Done.** `withToken('EAAG-super-secret-value')` stores ciphertext and reads back whole;
    asserted against the raw column.
  - Files: `database/factories/TrackingIntegrationFactory.php`

## Checkpoint: The record
- [x] `php artisan migrate` clean · `vendor/bin/pint` clean · encrypted round-trip proven
  (`tests/Feature/TrackingIntegrationTest.php`, 7 tests, 18 assertions, all passing)

## Phase 2: Reachable

- [x] **Task 4: Permissions, nav, routes, and the page shell**
  - `Database/Seeders/RolePermissionSeeder.php`: add `'tracking' => ['view', 'create',
    'update', 'delete']` to the catalog, and re-run the seeder so the live database gains
    the four rows.
  - `config/admin.php`: a leaf under the Settings group, "Tracking Integrations", route
    `admin.settings.tracking.index`, match `admin.settings.tracking.*`, permission
    `tracking.view`.
  - `routes/web.php`: the seven routes, each behind `admin.permission:tracking.view`
    (index) or `tracking.create` / `tracking.update` / `tracking.delete`.
  - `TrackingIntegrationController@index`: rows ordered by platform then name, paginated at
    20 with `withQueryString()`, plus the four counters.
  - `resources/views/admin/settings/tracking/index.blade.php`: page header with the add
    action, the counter strip, and the empty state.
  - **Done.** `route:list` prints all seven routes; `RolePermissionSeeder` ran and the four
    `tracking.*` rows exist. The page renders at `/admin/settings/tracking-integrations`
    with the four counters at 0 and the empty state carrying "New integration"; the sidebar
    leaf is live and the only `aria-current="page"` on the page; a staff member without
    `tracking.view` is refused.
  - Files: `database/seeders/RolePermissionSeeder.php`, `config/admin.php`,
    `routes/web.php`, `app/Http/Controllers/Admin/TrackingIntegrationController.php`,
    `resources/views/admin/settings/tracking/index.blade.php`

## Checkpoint: Reachable
- [x] Every route listed behind its permission · nav leaf live and alone current · 403 proven

## Phase 3: Write path

- [x] **Task 5: Add an integration**
  - `resources/views/admin/settings/tracking/{create,_form}.blade.php` and
    `resources/views/components/admin/platform-icon.blade.php`.
  - `TrackingIntegrationController@create` / `@store`, with
    `Requests/Admin/Tracking/StoreTrackingIntegrationRequest.php`.
  - `resources/js/admin.js`: the platform select swaps the identity label and reveals the
    credential block.
  - `index.blade.php`: the real rows — platform tile, display name, identifier under its
    platform label, server-side badge where it applies, status badge, switch, Edit, Delete.
  - **Done.** The select drives three things without a page load, measured: Google
    Analytics → **Measurement ID** and `G-XXXXXXXXXX` with the credential block hidden;
    Google Tag Manager → **Container ID** and `GTM-XXXXXXX`, hidden; TikTok → **Pixel ID**
    and `C4A1B2C3D4E5F6G7` with **Events API Token** and the block shown.
  - **Done.** "Main Facebook pixel created." — the row landed with its tile, name,
    `PIXEL ID 123456789012345`, `TOKEN •••• 3f2a`, the SERVER-SIDE badge and the switch on;
    the counters read Total active 1 / Facebook 1.
  - **Done, and the clearing holds.** A Google Analytics row submitted *with* a token, a
    test code and the server-side flag set stored none of them — the row reads
    `NULL / NULL / false`, with no token line and no badge.
  - **Done, refusals.** A second Facebook row with the same Pixel ID was refused under the
    field ("This platform already has an integration with that ID."); a blank name and a
    blank identifier are refused by the same form; the same number on TikTok is accepted.
  - **Deviation from the plan's wording, deliberate.** The status column holds the switch,
    whose On/Off *is* the status, rather than a badge restating it beside the switch.
    DESIGN.md forbids a control that repeats its own state, and the Coupon list settles the
    same question the same way. Say the word and it gets a badge as well.
  - Files: `app/Http/Controllers/Admin/TrackingIntegrationController.php`,
    `app/Http/Requests/Admin/Tracking/StoreTrackingIntegrationRequest.php`,
    `resources/views/admin/settings/tracking/{create,_form,index}.blade.php`,
    `resources/views/components/admin/platform-icon.blade.php`, `resources/js/admin.js`

- [x] **Task 6: Edit an integration**
  - `resources/views/admin/settings/tracking/{edit,_form}.blade.php`,
    `TrackingIntegrationController@edit` / `@update`, with
    `Requests/Admin/Tracking/UpdateTrackingIntegrationRequest.php`.
  - **Done.** The page opens filled — platform, name, Pixel ID, test event code and both
    flags — with the credential field **blank**, the line "A token is stored. Leave the
    field blank to keep it, or remove it here." and the Remove control beneath it.
  - **Done, all three credential paths against the database.** Saving with the field blank
    kept the stored token; typing a new one replaced it; ticking Remove cleared it to
    `NULL`.
  - **Done.** Moving the row to Google Tag Manager cleared the token, the test event code
    and the server-side flag even though the form still carried all three.
  - **Fixed on the way — the edit page 500'd first.** The controller's parameter was
    `$integration`, which never matches the route's `{tracking_integration}`, so implicit
    route-model binding handed the method an empty model and `route()` then failed with
    "Missing required parameter". Renamed to `$trackingIntegration` — the shape
    `{delivery_area}` with `$deliveryArea` already uses.
  - **Security note.** `access_token` is in the request's `$dontFlash`, so a refused save
    does not put the credential in the session and render it back into the field. That is
    the one thing the write-only decision promised; a test asserts it.
  - Files: `app/Http/Requests/Admin/Tracking/UpdateTrackingIntegrationRequest.php`,
    `app/Http/Controllers/Admin/TrackingIntegrationController.php`,
    `resources/views/admin/settings/tracking/edit.blade.php`

## Checkpoint: Write path
- [x] A row saves, appears in the list, and its counter moves
- [x] Duplicate identifier refused · blank name and blank identifier refused
- [x] Token kept when blank · replaced when typed · cleared when removed
- [x] Platform change clears what the new platform cannot hold

## Phase 4: Read path

- [x] **Task 7: The switch and the delete**
  - `TrackingIntegrationController@toggle` and `@destroy`; the row's switch form and
    `x-admin.delete-action` in `index.blade.php`.
  - **Done.** The switch flipped one row — "Main Facebook pixel (renamed) is off." — stayed
    on the list, and left the other row untouched. Delete opened the inline confirm
    ("Delete …? This cannot be undone.") and the row went with ":name deleted."; removing
    the last row left the empty state and four counters at 0. All seven routes refuse a
    staff member without the permission.
  - Files: `app/Http/Controllers/Admin/TrackingIntegrationController.php`,
    `resources/views/admin/settings/tracking/index.blade.php`

## Checkpoint: Read path
- [x] Toggle flips one row and stays on the list · delete confirms first and flashes

## Phase 5: Prove and finish

- [x] **Task 8: Finish pass**
  - **Done, suite.** 117 tests, 115 passing, 479 assertions. All 23 of this module's pass;
    the same 2 pre-existing failures remain (`CustomerControllerTest`'s flaky delivery
    charge and `ProductSkuTest`'s `PRD`/`OHO`), untouched by this work.
  - **Done, build and detector.** `npm run build` clean; `impeccable detect --json` `[]`.
  - **Done, layout.** At a 1297px viewport the list measures 969/969 — no horizontal
    overflow — the row sits inside the viewport, and the switch is the house 36×20.
  - **Done, and the mask glyph was measured rather than assumed.** `·` and `•` each advance
    exactly one mono character (7.03125px, the same as a digit), so neither falls back out
    of the face the way `৳` did. The mask was still switched from `·` to `•`: `·` is this
    console's separator, and "TOKEN ···· 3f2a" could read as "token … and 3f2a".
  - **Done, no leftovers.** The rows created to prove the module were removed; the console
    is back to its honest empty state.
  - **One deviation recorded.** `UpdateTrackingIntegrationRequest extends
    StoreTrackingIntegrationRequest` and overrides only the identifier rule, where Coupon
    and DeliveryArea write two standalone classes. The only difference between this
    module's two requests is the rule that ignores the row's own identifier.

## Checkpoint: Complete
- [x] Tests pass · build clean · detector `[]` · layout measured
- [ ] **User review** — the last box is the user's to tick
