# Implementation Plan: Tracking Integrations

## Overview

A **Tracking Integrations** item under Settings: a list of tracking integrations, an add
form, an edit form, a per-row switch and a delete. Every row names one platform —
Facebook, TikTok, Google Analytics or Google Tag Manager — and holds the identifiers that
platform needs, an optional server-side credential, and an on/off flag. Several rows may
name the same platform, and the four counters above the list say how many are live.

The module is a **management surface only.** Nothing it stores is rendered on any
customer page. There is no storefront yet, and this plan does not build one: no tag
markup, no consent handling, no event firing, no changes outside `/admin`.

Gated by its own `tracking.*` permissions (view / create / update / delete), seeded like
Slider and Coupons rather than reusing `settings.*`, because these are records with their
own lifecycle rather than settings values.

## Architecture Decisions

- **One table, one form, per-platform labels.** A row is the same shape whatever the
  platform: a display name, an identifier, an optional credential, an optional test code,
  a server-side flag and a switch. What changes is the wording — the identifier field is
  labelled `Pixel ID`, `Measurement ID` or `Container ID`, and the model owns those labels
  (`identifierLabel()`), so the list and the form read the same words.

- **Google rows carry less.** Google Analytics and Google Tag Manager hold a display name,
  their identifier and the switch. They never hold a token, a test code or a server-side
  flag. Facebook and TikTok hold the full set: `Access Token (CAPI)` / `Events API Token`,
  a test event code, and the server-side toggle.

- **Switching platform clears what the new platform cannot hold.** Saving writes the token,
  the test code and the server-side flag only when the platform supports them, and nulls
  them otherwise — so a row moved from Facebook to Google Tag Manager cannot keep a live
  credential nobody can see. This is the same shape as `CouponController::attributes()`,
  which nulls `discount_value` and `max_discount` when the discount type does not use them.

- **The identifier is unique per platform.** Two rows holding the same Pixel ID are the
  same pixel twice, and would double-fire the day a storefront arrives; the second is
  refused under the field. Several rows for one platform are the point of the module and
  are allowed.

- **The access token is encrypted at rest and write-only.** The `access_token` column is
  `text` (ciphertext is far longer than the token) and nullable, cast `encrypted`. It is
  never sent back to the browser: the edit form's field comes back blank with a hint that
  leaving it blank keeps the stored one, the list shows only its last four characters, and
  a `Remove the stored token` row clears it. A token lost this way is reissued in Meta or
  TikTok, not recovered from the console.

- **Status is one flag.** `active` / `inactive`, the console's own vocabulary. The list's
  badge and the list's switch are the same value, and the switch is the markup Slider and
  Coupon already use: a per-row `PATCH` that redirects back with a flash.

- **Platform marks are drawn, not brand-coloured.** DESIGN.md allows exactly one accent
  hue, so a Facebook-blue or TikTok-cyan logo is out. Each row opens with a hairline tile
  holding a monochrome glyph in `currentColor` — the same register as `x-admin.mark`. If a
  glyph does not read at 20px, the tile falls back to the platform's letters.

- **Ordered by platform, then name.** Deliberately not MySQL's `FIELD()` for the
  selector's order: the test database is SQLite, where that function does not exist, and a
  list that only sorts correctly in production is a list nobody can test.

- **A short form, so a plain save row.** Six fields at most, in one card, ending in a
  submit and a cancel — the Delivery Charge precedent rather than the product form's
  sticky save bar.

- **The platform select swaps the form in place.** The identity label and the credential
  block depend on a control on the same page, which HTML and CSS cannot express, so a
  small script in `admin.js` does it. With script off every block renders and the server
  clears what the chosen platform cannot hold, so the form still saves correctly.

- **A factory, no seeder.** Tests need rows. The live console does not: the empty state is
  the honest first-run state, and seeding invented pixels would put fake IDs in front of
  a real shop.

## Task List

Shipped. The evidence for every tick below lives in `tasks/tracking-todo.md`, which is the
state of record; this list is the same work seen from the design side.

### Phase 1: The record

- [x] Task 1: `tracking_integrations` table
- [x] Task 2: `TrackingIntegration` model — platform constants, labels, scopes, casts
- [x] Task 3: `TrackingIntegrationFactory`

### Checkpoint: The record
- [x] `php artisan migrate` runs clean; an encrypted token round-trips

### Phase 2: Reachable

- [x] Task 4: `tracking.*` permissions, the Settings nav leaf, the routes, the controller's
      `index`, and the page with its four counters and empty state

### Checkpoint: Reachable
- [x] `route:list --path=admin/settings/tracking-integrations` lists every route
- [x] The sidebar shows Tracking Integrations under Settings, and only it is current
- [x] An admin without `tracking.view` is refused

### Phase 3: Write path

- [x] Task 5: Add — the platform-aware form, the store, and the list rows
- [x] Task 6: Edit — the filled form, the write-only token, and the platform-change clearing

### Checkpoint: Write path
- [x] A Facebook row saves with a token and appears in the list with its counter raised
- [x] A second row with the same Pixel ID on the same platform is refused
- [x] Leaving the token blank on edit keeps it; ticking Remove clears it
- [x] Moving a row to Google Analytics clears the token, the test code and the server-side flag

### Phase 4: Read path

- [x] Task 7: The per-row switch and the delete

### Checkpoint: Read path
- [x] The switch flips only that row, stays on the list and flashes
- [x] Delete opens the confirm and removes the row with a flash

### Phase 5: Prove and finish

- [x] Task 8: Finish pass — full suite, `npm run build`, design detector, live walk-through

### Checkpoint: Complete
- [x] Tests pass · build clean · detector `[]` · layout measured at 1297px
- [ ] User review

## Risks and Mitigations

| Risk | Impact | Mitigation |
|---|---|---|
| A platform glyph does not read at 20px | Low | The tile falls back to the platform's letters; decided at build time, not shipped broken. |
| Ciphertext overflows a `varchar(255)` token column | High | `access_token` is `text`, sized for the encrypted payload rather than the token. |
| The live database lacks the `tracking.*` permission rows | Med | Task 2 re-runs `RolePermissionSeeder`; the super admin bypasses anyway, so only a store manager would notice. |
| A row moved between platforms keeps a stale credential | High | The platform is the only thing `attributes()` reads; token, test code and server-side are nulled for platforms that do not hold them. |
| Route names collide with the Settings group's `match` patterns | Low | Routes are named `admin.settings.tracking.*`; General Settings is already narrowed to `admin.settings.general*`. |
| Two rows for one pixel double-fire later | Med | Unique per platform on the identifier, refused under the field. |
| The list outgrows one screen | Low | Paginated at 20 with an empty state; a search box is an open question, not a task. |

## Open Questions

- Whether Google Tag Manager gets a fifth counter. The brief lists four; the platform
  selector lists five rows. Deferred, and cheap to add.
- Whether the list needs a search box once it holds more than a screen of rows. Coupons
  has one; this list is expected to stay short.
- Which surfaces read these rows. Out of scope here, and the reason the module is
  write-only from the storefront's point of view rather than wired to a partial nobody
  includes yet.
