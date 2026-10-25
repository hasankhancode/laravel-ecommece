# Implementation Plan: General Settings

## Overview

One General Settings page at `/admin/settings/general`, under Settings, with four tab
panels — Website Info, Contact Info, Theme, SEO — and a single Save that writes all four.
The page fills the inert **General Settings** nav item and the already-seeded
`settings.view` / `settings.update` permissions.

The storefront does not exist yet, so nothing reads these values today; they are stored
for it. The console's own wordmark stays on `config('app.name')`, which PRODUCT.md pins.

## Architecture Decisions

- **One `settings` row, a column per field.** The fields are fixed, so a column each; the
  controller reads and writes a single row. `Setting::current()` first-or-creates it, so
  the page works on a fresh database.
- **One form, four panels.** All four tabs are panels of one `<form>`; a single Save
  therefore writes everything. A hidden panel's inputs still submit, so nothing is lost by
  being on another tab. Every field is **optional**, so a hidden field can never block the
  save with an error the user cannot see.
- **The tab is URL state.** `?tab=theme` selects a panel, updated with `history.replaceState`
  so a tab is linkable and Back still leaves the page. Tabs are a `tablist` with arrow-key
  movement.
- **Two colours, two inputs each.** A native `<input type="color">` and a HEX text field
  kept in sync, so the picker is convenient and the HEX is exact. The panel previews them
  on a swatch pair and a sample button.
- **The logo keeps its shape; the favicon is squared.** The logo goes through
  `Image::fromUpload()->orient()->scale(max, max)` (aspect preserved, fit to a box); the
  favicon through `cover(square, square)`. Both WebP. An empty field on save keeps the
  stored file.
- **Every value is nullable.** Nothing is required, so a half-filled page saves.

## Task List

### Phase 1: Foundation

- [ ] Task 1: `settings` table (one row: identity, contact, theme, SEO columns)
- [ ] Task 2: `Setting` model — `current()`, url helpers, casts

### Checkpoint: Foundation
- [ ] `migrate --pretend` prints valid SQL; `php -l` and `pint` clean
- [ ] `Setting::current()` returns a row on an empty table

### Phase 2: Reachable

- [ ] Task 3: `GeneralSettingsController` (edit/update) + routes + the nav link, behind
      `settings.view` / `settings.update`

### Checkpoint: Reachable
- [ ] `route:list --path=admin/settings` lists both routes
- [ ] The sidebar's General Settings is a link under Settings

### Phase 3: The page

- [ ] Task 4: The four tab panels and every field, plus the one Save
- [ ] Task 5: Logo and favicon uploads (aspect-kept logo, square favicon, keep-on-empty)

### Checkpoint: The page
- [ ] All four panels render with their fields; Save writes the row
- [ ] A logo uploads as an aspect-kept WebP; a favicon as a square WebP; saving again
      without a file keeps both

### Phase 4: The interactions

- [ ] Task 6: Tabs (URL state, keyboard), colour picker ↔ HEX sync, live preview, SEO
      character counters

### Checkpoint: Interactions
- [ ] Clicking a tab shows its panel and writes `?tab=`; arrow keys move between tabs
- [ ] Typing a HEX moves the picker and the preview; the counters track the two meta fields

### Phase 5: Prove and finish

- [ ] Task 7: Feature tests (the page loads, one save writes every tab, uploads store both
      files and keep them on a second save, an invalid HEX is refused, 403 without the
      permission)
- [ ] Task 8: Finish pass — build, detector, layout check, DESIGN.md check

### Checkpoint: Complete
- [ ] Tests run (or the `pdo_sqlite` gap recorded) · build clean · detector `[]` · user review

## Risks and Mitigations

| Risk | Impact | Mitigation |
|---|---|---|
| A hidden tab's field blocks Save with an unseen error | Med | Every field is optional; nothing is `required`. |
| `scale()` might upscale a small logo | Low | Confirm against the driver; if it upscales, guard with the source dimensions. |
| A free-text HEX is not a colour | Low | Validated as `#rrggbb`; the picker only ever emits that shape. |
| A logo is not a square, so `cover()` would crop it | Med | The logo uses `scale()`; only the favicon is squared. |
| The settings row grows one column per future field | Low | Accepted — the fields are fixed and few; a key/value table is a later migration if it grows. |

## Open Questions

- The exact default-language list (the app ships English only, so it is short).
- Whether the storefront plan reads these keys, and under what names.
- Whether the console shell should ever show the uploaded logo (PRODUCT.md keeps it on
  `config('app.name')` today).
