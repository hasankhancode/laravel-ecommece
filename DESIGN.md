# Design

The admin console design system. Read this before building any console page, table,
form, or state. It is the contract that keeps the back office looking like one
product. The storefront keeps its own system in `resources/css/app.css` and shares
nothing with this file.

Built so far: `/admin/login` and the signed-in console shell (`/admin`). Everything
below is already implemented and reusable.

---

## The world

**Name: Counter.** The console looks like the shop's counter: a cool off-white sheet,
ruled with hairlines, carrying exactly one colour of its own, with the numbers set in
tabular mono because numbers are the job.

Four commitments make it recognisable with all content removed:

1. **One accent field owns the edge.** On signed-in pages, a full-height deep teal rail
   runs down the left. It is not a sidebar of links; it is the console's edge, and it
   carries the mark. The sign in page has no rail: the accent appears only on the
   primary button.
2. **A ruled sheet, not a floating page.** Top rail, hairline, content, hairline,
   bottom rail. No gradients, no illustration, no centred marketing hero.
3. **One accent colour, no second.** Teal marks the primary action, focus, the
   active/selected state, and nothing else. Everything else is ink, line, canvas.
4. **Numbers are mono and tabular.** Clock, IDs, counts, money, SKUs, timestamps.
   Labels are tracked uppercase mono at 11px. Prose is Instrument Sans.

Light-first by decision. Staff read this all day, often next to an invoice or a
packing slip, and it must not glare.

---

## Tokens

Defined once in `resources/css/admin.css` under `@theme`. Add a token there, never a
raw hex in a Blade file.

### Colour

| Token | Value | Job |
|---|---|---|
| `--color-canvas` | `#f3f5f5` | page ground, table header ground, subtle fills |
| `--color-surface` | `#ffffff` | inputs, cards, raised rows |
| `--color-ink` | `#101413` | headings, field text, primary text |
| `--color-ink-soft` | `#3d4644` | body text, secondary text |
| `--color-ink-muted` | `#646f6c` | labels, hints, table headers, footer (4.76:1 on canvas) |
| `--color-line` | `#dce1e0` | hairline rules, table row separators |
| `--color-line-strong` | `#8a9492` | control borders, checkbox border (3.12:1 on white) |
| `--color-accent` | `#0e6b63` | primary button, focus ring, links, active state |
| `--color-accent-hover` | `#0a544e` | primary button and link hover |
| `--color-accent-soft` | `#e4f0ee` | badge ground, quiet hover ground, monogram |
| `--color-accent-deep` | `#0a3833` | the rail ground |
| `--color-accent-ink` | `#a9d3ce` | text on `accent-deep` |
| `--color-danger` | `#b3261e` | errors, invalid borders, destructive actions |
| `--color-danger-soft` | `#fdecea` | error alert ground |
| `--color-success` | `#1b7f4b` | success text and states |
| `--color-warning` | `#8a5a00` | warnings |

Status colours are text and border colours, never large fills, except
`danger-soft` and `accent-soft` alert grounds.

### Geometry

- `--radius-admin: 4px`. Every radius in the console is 4px. The checkbox is 3px.
  Never `rounded-lg`, `rounded-xl`, or a pill except where noted.
- `--shadow-card`. The console has exactly one shadow, and only the auth card uses it.
  Nothing else in the console floats.
- Spacing is the Tailwind 4px scale. Do not invent values.

### Type

| Role | Size / leading / weight | Face |
|---|---|---|
| Page title (h1) | 20px / tight / 600 / tracking -0.01em | sans |
| Card and section title (h2) | 15px / tight / 600 | sans |
| Form label | 13px / 500 | sans |
| Body, field text | 15px / relaxed / 400 | sans |
| Button, table cell | 14px / 600 (button), 13px (cell) | sans |
| Notes, errors, hints | 13px / relaxed | sans |
| Data, clock, IDs | 12–13px, `tabular-nums` | mono |
| Micro label | 11px / 500 / tracking 0.09em / uppercase | mono |

The micro label is the `label-micro` utility in `admin.css`. Use it for every small
structural label: field hints, group captions, table headers, badges, footer text.
Never above a heading as an eyebrow; the heading carries its own weight.

Fonts: Instrument Sans comes from the Vite bunny font pipeline and is self-hosted
into `public/build/assets`. Mono is the system mono stack. Do not add a hosted font
link.

---

## The shell

Two shells. Do not hand-roll one.

`<x-layouts.admin-auth>` — the sign in shell. No sidebar and no navbar: one centred
card on the sheet, plus a footer line.
`<x-layouts.admin>` — the signed-in shell. Sidebar, navbar, scrolling content column.

Signed-in shell:

```
┌──────────────┬────────────────────────────────────────┐
│ sidebar      │ navbar · page label ·········· profile  │ 56px
│ 264px        ├────────────────────────────────────────┤
│              │                                        │
│ wordmark     │ content (this column scrolls)          │
│              │                                        │
│ nav groups   │                                        │
│              │                                        │
│ environment  │                                        │
└──────────────┴────────────────────────────────────────┘
```

The shell is `fixed inset-0` + `overflow-hidden`. The sidebar holds a fixed height; only
the content column scrolls, and the navbar sits above that column as a flex item of its
own — it does not have to stick, because nothing scrolls under it.

Rules:

- Sidebar is 264px, `bg-accent-deep`, at `lg` and above. Below `lg` it is an off-canvas
  drawer opened by the navbar hamburger: backdrop, and Escape closes it.
- **The drawer's translate exists only below `lg`.** Above it the rail carries no
  transform and no transition at all, so a full-height element is never promoted to a
  composited layer of its own. A promoted layer that fails to re-raster paints as a
  blank rectangle with its text missing, and opening a native file dialog is one of the
  things that invalidates those layers.
- Sidebar order is fixed: wordmark, nav (the only scrolling part), environment badge.
- Nav is driven by `config/admin.php`. A group is `<details>` + `<summary>`; a leaf is
  a link. A group opens itself when it holds the current route.
- Nav states: current = `bg-white/10`, white text, `aria-current="page"`; reachable =
  `text-accent-ink`; not built yet = `text-accent-ink/50`, rendered as a `<span>`.
  Never ship a dead link or a menu entry with no route.
- Navbar is 56px, `bg-canvas`, hairline bottom border. Left: hamburger (small screens
  only) and the section label. Right: `<x-admin.profile-menu>`.
- **The navbar is a sibling of the scroller, not a sticky child of it.** `position:
  sticky` is a composited layer that repaints on every scroll frame; out of the scroller
  it is an ordinary flex item with the same result and no layer.
- Content padding is `px-5` below `lg` and `px-8` at `lg` and above.
- **Content is left-anchored, not centred.** A list page starts at the sheet's left
  margin so the eye lands in the same place on every page. A reading column caps at 26rem.
- **A create or edit page is the exception.** Its single column is centred (`mx-auto`),
  and every card in it shares one width: 42rem for a plain form, up to 64rem once it
  holds a photo grid or repeatable rows. The page title sits inside that column, never
  outside it.
- **The auth shell is the exception**: no sidebar, no navbar, centred card. That is a
  deliberate signal: you are outside the console until you sign in.

---

## Components

All in `resources/views/components/admin/`. Use these instead of writing the same
markup twice on two pages.

| Component | Props | Notes |
|---|---|---|
| `x-admin.button` | `variant` = `primary`/`secondary`/`quiet`/`quiet-danger`/`danger`, `size` = `md`/`sm`, `type`, `href` | md is 44px tall, sm is 32px. Pass `href` to render a link. One primary action per view. `quiet-danger` is the red text button a row or tile action uses; a filled `danger` is never one. |
| `x-admin.input` | `type`, `invalid`, `size` | md is 44px, sm is 36px. White on the sheet, 1px `line-strong`, 4px radius. Focus = accent border + 3px accent ring at 20%. Placeholder uses full `ink-muted`, never a tint. |
| `x-admin.textarea` | `invalid` | Same treatment as `x-admin.input`. Value goes in the slot. |
| `x-admin.select` | `invalid`, `size` = `md`/`sm` | Native select, same treatment as `x-admin.input`. Keeps the browser arrow; options are written in the page. |
| `x-admin.field` | `label`, `name`, `hint`, `error` | Wraps a control. Owns the label row, the hint, and the error paragraph with `id="{name}-error"`. Errors come from the validation bag automatically. |
| `x-admin.checkbox` | `label`, `name`, `id`, `value`, `checked`, `disabled`, `layout` = `inline`/`row` | Native checkbox, `accent-color: var(--color-accent)`. `checked` is explicit; the caller decides how `old()` reads. Use `name="things[]"` for a multi-select. `layout="row"` makes the whole line the target with the box on the right, for a ruled list of flags. |
| `x-admin.page-header` | `title`, `actions` slot, `description` (state only) | The one `h1` on a page, with right-hand controls. The description is for a state the user is in, never a summary of the page. No eyebrow above it. |
| `x-admin.card` | `title`, `description` | A bordered surface block for a form section or a grouped list. Never nest cards. |
| `x-admin.table` | `headers` = array | Table shell. Owns the header row and the row hover fill. Rows and cells are written in the page. |
| `x-admin.td` | `numeric`, `muted` | Table cell. `numeric` switches to mono + `tabular-nums`. |
| `x-admin.empty-state` | `title`, `description` (state only), `actions` slot | Every empty list renders one, and it carries the action that fills it. |
| `x-admin.delete-action` | `action`, `subject` | A `Delete` trigger that opens an inline confirm with the real submit form. Only the user can open it; Escape or an outside click closes it. |
| `x-admin.alert` | `variant` = `danger`/`info`/`success` | `role="alert"`. Danger for failed sign in, info for neutral notices. |
| `x-admin.badge` | `variant` = `neutral`/`accent`/`onRail` | Micro label in a hairline capsule. Environment, statuses, counts. |
| `x-admin.mark` | — | Monogram tile, first letter of `config('app.name')`. |
| `x-admin.clock` | — | Server-rendered time, updated by `resources/js/admin.js`. |
| `x-admin.sidebar` | — | The console navigation, driven by `config/admin.php`. |
| `x-admin.navbar` | `title` | Top bar: hamburger, section label, profile menu. |
| `x-admin.profile-menu` | — | Avatar, name, position, and a menu holding Profile and Log out. |
| `x-layouts.admin-auth` / `x-layouts.admin` | `title` | See the shell above. |

Always pass label and hint copy through `__()` so translations stay possible.

---

## Rules for pages that do not exist yet

Follow these so the next page matches this one.

**Page title.** Every page opens with `<x-admin.page-header>`: exactly one `h1` at
20px, and any page-level controls in its `actions` slot. No eyebrow, no kicker, no
breadcrumb strip, and no description line — the title and the controls say enough.

**Copy.** The console never explains itself. No subtitle under a heading, no spec text
beside a control, no hint that repeats its own label. Only two kinds of prose belong on
screen: a message about the state the user is in (an error, a refusal, a lock, a
warning that a change breaks something), and a message about what just happened (a
flash). Formats, limits and behaviour live in DESIGN.md and the code, not on the page.

**List pages.** Page header, then either `<x-admin.table>` or `<x-admin.empty-state` —
never a bare header with nothing under it. Search is a GET form so the query lives in
the URL. Paginate with `$items->links('admin.pagination')` and always chain
`->withQueryString()`. A row's last cell holds its actions, right aligned.

**Forms.** One column capped at 42–56rem, fields stacked with `space-y-5`, grouped
into `<x-admin.card>` sections. Submit and Cancel sit at the bottom of the column.
Never put two unrelated inputs on one row; a single `sm:grid-cols-2` pair (name and
slug) is the exception. Pass `:checked` explicitly on every checkbox: read `old()`,
and use the stored value as the default only when `$errors->any()` is false.

**A long form.** Sections run in the order the work is done, and two kinds of block are
never mixed in one card: the record's identity, and its copy. On the product form that
is `Details` (name, slug, sku, category), `Content` (short description, description,
keywords), `Pricing`, `Availability`, `Photos`, `Variants`.

**A derived value ends its row.** The product's `price` is computed, so it sits at the
end of the pricing row as a `canvas` readout in mono, under the same label treatment as
the fields beside it, with a micro badge saying what the discount works out to. A
computed number is never presented as another input.

**Flags are a ruled list.** Three or more on/off fields belong in one `divide-y
divide-line` block of `layout="row"` checkboxes, so each line is a large target and the
set reads as one control group rather than a scatter of small boxes.

**The save bar carries the form's state.** The sticky bar holds the primary action, the
way out, and — on the right, in `label-micro` — whether the form holds work that is not
saved yet. It clears on submit. A long form gives the user no other signal.

**The bar reaches the bottom of the pane.** A sticky element rests against the
scroller's content box, so a pane that keeps its own `pb-8` leaves the bar floating 32px
above the bottom edge with a band of live content — the product's photos — showing
underneath it, which reads as a tear in the card. The pane therefore drops its bottom
padding when it holds a save bar:

```
main … pb-8 [&:has([data-save-bar])]:pb-0
```

Every save bar carries `data-save-bar`. A page that does not end in one keeps the pane's
normal bottom gap.

**Slugs.** A slug field is optional. Mark the name input `data-slug-source="slug"` and
the browser fills the slug as the name is typed, stopping the moment the user types
their own. On the server, a blank slug is built from the name and de-duplicated with
`Model::uniqueSlug()`. A slug the record already has counts as the user's, so editing a
record never silently rewrites its URL.

**SKUs.** A sku is optional, and a blank one is generated on the server, never in the
browser: the browser cannot know which numbers are already taken. The shape is the
name's letters and the first free number three digits wide — `Wireless Headphones Pro`
becomes `WHP-001`. The letters are the first letter of up to three words, padded out of
the words themselves when the name is shorter, so `Headphones` is `HEA` and `T-Shirt` is
`TSH`. A name the transliterator cannot read, such as one written in Bengali, falls back
to `PRD`, which is why the generator lives behind `HasGeneratedSku` rather than inline.

A variant has no name of its own to draw a prefix from, so it is numbered under its
product: the product's sku, then the variant's own letters — `WHP-001-BML` for
`Black / M`. `uniqueSku()` appends `-2`, `-3` when two variants would share one.

Generation happens in the controller, next to `resolveSlug()`, and never inside the
model: a sku is a value the form decides, not a side effect of saving. The row being
updated is passed to the generator so a save that clears the field rewrites the same
number instead of taking the next one — the visible signal that the sku is stable.

**Tables.** No outer border and no card wrapper. Header row uses `label-micro` in
`ink-muted`; body rows are separated by a 1px `line` rule; cells are `px-4 py-3`; the
shell gives rows their `canvas` hover fill. Money, IDs, counts and dates use
`x-admin.td numeric` and align right. Empty means a real empty state, never a bare
header.

**Result messages.** A redirect after a write flashes `status` for success or `error`
for a refusal, and the signed-in shell renders both above the page. Never return to a
form with a silent failure.

**States.** An empty block states what is missing and carries the one action that fills
it. Loading uses skeleton rows at the real row height, not a spinner. An error names
the problem and the recovery.

**Uploaded images.** Never store the file the user sent. Crop it to the square the
interface renders, encode it as WebP, and save it to the `public` disk under a folder
named for the module. Controllers do this through the `Image` facade; the old file is
deleted when a new one replaces it and when the row is deleted. Every `<img>` declares
`width` and `height` so nothing shifts, and below-the-fold images add
`loading="lazy" decoding="async"`.

Anything a listing renders gets **two sizes in one upload**: the display size, and a
smaller copy beside it with `-thumb` before the extension. A 48 pixel cell loads the
small one and never the full file; the path is derived, never stored as a column.
Replacing a photo rewrites its path and deletes the pair it replaced, keeping the
photo's position so the gallery order never shifts under the user.

Picking photos **adds** to the pending set instead of replacing it, so a second trip to
the picker never throws away the first one. Each pending tile can be dropped, and the
set is capped at what the server accepts.

**One gallery, one drop target.** Stored photos and newly picked ones are the same grid;
a pending tile is cloned from a `<template>` so it has the tile's real shape, carries a
`New` badge on the accent, and holds a `Remove` where a stored tile holds `Replace` and
`Delete`. The last cell is a dashed `Add photos` tile, and the whole grid is the drop
target — a drop lands wherever the eye already is. The `New` badge is what tells the
user which tiles the save would actually write.

**The tile is the picker.** The add tile is not a label wrapping a hidden input: the
native `<input type="file">` lies over the tile at zero opacity with `peer` on it and the
drawn tile beside it, styled through `peer-hover` and `peer-focus-visible`. The field
therefore still works with script off, the target is the tile the user sees, and no
clipped one-pixel control is left for the browser to scroll to when the file dialog
opens. A `sr-only` file input is a 1×1 clipped box on the dialog's path — the one place a
native dialog can move the page under the user.

**Nothing in a form saves on its own.** A stored row's delete is a button that hides its
tile and enables the id for removal; a replacement is a file the same save picks up.
Save is the only request the form makes — a per-row form or an immediate submit is a
second save the user did not ask for.

A pending change shows itself the moment it is made: a removed tile disappears, a
replacement swaps the tile's picture for the chosen file. A change that waits for the
save in silence reads as a control that did nothing.

**Repeated rows.** When a form holds a list the user can grow (product variants), the
rows are cloned in the browser from a `<template>` and each carries an index. A row
the user removed is simply absent from the payload, and the server reads that as
"delete it". A row that was added and left blank is not saved.

The rows are ruled, not boxed: `divide-y divide-line`, no border, each opening with a
`VARIANT 01` micro label on the left and `Remove` on the right, so a row reads as one
record in a list instead of a card inside a card. The number is the row's position and
is rewritten after every add or remove. A field inside a row is `x-admin.field` with the
dotted name (`variants.0.sku`), which is what puts that row's error under that row — a
repeatable row that shows no error is a save that fails in silence.

**Rich text.** A description is authored in Trix, imported on demand so its chunk only
loads on the pages that have one. Trix's own stylesheet is not loaded: the surface and
the toolbar are dressed from this system, and the toolbar is our markup driven by
Trix's data attributes. Nothing the editor produces is trusted — the server rebuilds
the HTML from a tag and attribute allowlist before it is stored.

The toolbar is grouped inline marks / block types / lists, with a hairline between the
groups and history on the far right: a row of nine equal words reads as a word list,
three groups read as a toolbar. The surface grows with the text instead of scrolling
inside the page — a form that scrolls its own field gives the user two scrollbars and
buries the end of a long description.

Trix applies a toolbar attribute on **mousedown**, not on click, and its own buttons
carry `tabindex="-1"` so the press never takes the caret off the surface. Our buttons
stay reachable by Tab, so the same guarantee is made explicitly: `preventDefault` on
mousedown, and Enter or Space dispatches the mousedown Trix is listening for. A toolbar
wired only to `click` looks finished and does nothing.

**Tags.** A comma separated field (keywords) becomes a chip editor when script is on:
the plain input stays the form's value and the chips write back to it. The field is
usable as a plain input with script off, and the value never changes shape.

Two traps in this area, both silent: a class used with `instanceof` in a namespaced
file must be imported, because an unknown class makes `instanceof` return false rather
than fail; and a `<form>` inside a `<form>` is dropped by the parser along with every
control after it.

**Never a form inside a form.** The HTML parser drops the inner `<form>` and closes the
outer one, which silently moves every control after it — the Save button included —
outside the form. A control that must post somewhere else is a
`<button type="submit" formaction="…" formmethod="POST">`, and the file picker it needs
is one hidden input shared by every tile.

**Destructive actions.** `x-admin.delete-action`, which puts the real `DELETE` form
inside a confirm the user has to open. A filled `danger` button is never the default
action on a page.

**A page that both filters and submits.** The order form is a `POST` form whose list is
filtered with a `GET` query. A `<form>` inside a `<form>` is dropped by the parser, so
the two never nest: an empty `<form id="product-filter" method="GET">` sits beside the
order form, and every filter control reaches it with `form="product-filter"`. The query
then lives in the URL exactly as it does on a list page.

**The picker answers where it stands.** The product picker is a fixed-height box that
scrolls its own cards, three to a row. The filter's query goes to
the picker's own endpoint and comes back as the cards to swap in plus the page after them;
reaching the end of the box asks for that page, so a long catalog is walked and never
paged. Filtering and scrolling therefore cost no page load, and the query is written back
into the URL so a reload returns to the same list. The form's own action stays as the
answer for a browser without script — the controls are a working `GET` form, not
decoration. A box that scrolls is reachable by keyboard and labelled, because a scroll
region nothing can focus is a region no keyboard user can read.

**Loading is the shape of the answer.** While the picker waits, it holds skeleton cards at
the card's own height and the box is `aria-busy`; nothing moves when the answer lands. A
spinner is never the answer, and neither is the word *Loading*. What changed is announced
instead of focused: the filter says how many products it found, and adding a line says
what the order now holds. Both are `role="status"` regions written in full sentences, never
a bare number.

**A failed save comes back to the field.** A save that is refused returns to the form with
its work intact, and every message sits under the field it is about. Only a message that
belongs to no single field — an order with no items — is raised above the form. There is no
summary block at the top: the error is where the work is.

**What just happened is said where the user is looking.** Adding a product, or raising its
count, shows one toast: a hairline box with the accent edge, a micro label (`Added` or
`Quantity`) and one sentence, sitting at the top right under the navbar for a moment and
then leaving. It is the announcement too — `role="status"` — so the notice is not
duplicated by a second hidden region, and a second add replaces the first rather than
stacking. A toast is for what went right; anything refused is still an alert in the page,
where it stays until it is dealt with. The console still owns exactly one shadow, and the
toast is not the one.

**A card holds one product and one action.** Fixed height, so the grid stays a grid while
the box scrolls: the photo takes 70% of the card's height, then the name, then the price,
then the `Add` button at the foot. Hairline border, 4px radius, no shadow — a card in the
console is a hairline box, not a floating tile. A card that is sold out says so over the
photo, where the badge cannot be mistaken for a field.

**A choice that does not fit the row opens a dialog.** A product sold in more than one
version carries a small glyph over its photo saying how many, and its `Add` opens the
page's own `<dialog>` — the browser's modal, so focus, Escape and the backdrop come for
free. One dialog serves every card: each card holds its own options in a `<template>`, and
the button that opened it decides which card an option belongs to. Choosing an option adds
the line and closes; nothing else about the order is asked twice.

**A line carries ids, not money.** What an order form sends for a line is the product,
the variant and the quantity. The name, the sku and the price are read from the catalog
when the order is written, so a crafted request cannot price what it sells. The quantity
sits on the product's own line: the count and the thing being counted are one thought, and
the price closes the row on the right. The stored
money — `subtotal`, `total` — is derived from the lines on every save and never accepted
from a form; the form's own readout is a preview, like the product's price.

**One phone number is one customer.** The console has no address book: the addresses
offered on an order are the ones that customer's past orders were delivered to, newest
first, and picking one writes it into the field rather than around it. The number is
reduced to its digits before it is stored or looked up, so `+8801…`, `8801…` and `01…`
are one person. A lookup may only ever add to what the user typed: an empty name is
filled, a name already written is kept.

**Never do:** a second accent hue, a gradient, a coloured full-width banner, a
rounded-2xl surface, a shadow other than `shadow-card` on the auth card, emoji in the
interface, a hosted web font, or an eyebrow above a heading.

**Translator trap.** `__()` on a single word that matches a framework language file
returns that whole file as an array — `Pagination`, `Auth`, `Passwords`,
`Validation`. Use a two-word key (`Pagination navigation`) or a dotted one.

---

## Mail

The console's mail wears the same world. A full-width band of `accent-deep` carries
the uploaded logo — the mark is light, so it needs the deep ground — and the shop's
name in `accent-ink` stands in when nothing is uploaded. Below it: the canvas ground, a
white card ruled with `line` at a 4px radius, `accent` on the primary action and
nothing else, and a footer set as a micro label.

Laravel inlines the theme's CSS into the message and drops its `@media` rules, so phone
behaviour comes from the framework's own layout, not the theme. Colours are literals in
the theme: a mail client never loads `admin.css` or the webfonts, so both fall back to
the system stacks.

---

## Couriers

Settings → Couriers holds one row per courier. A seeded row — Pathao — is the application's:
its mark is a static SVG kept under `public/images/couriers` and copied onto the public disk,
its name and mark are not editable, and its credentials are the shop's to fill in. A row with
no mark draws the same monogram the tracking list uses.

On the order form the courier block sits under Status and exists only on Confirmed: a
courier select, then Pathao's city → zone → area (city and zone required, area optional) or
a tracking id for a courier the shop books by hand. The failed-booking actions live in forms
of their own, because a `<form>` inside the order form is dropped by the parser; their
fields reach those forms with `form="shipment-retry"` and `form="shipment-tracking"`.

On the order index the status cell carries the courier's mark or name and the tracking id.
A booking that did not land tints the row `danger-soft` at 40%, draws a 2px danger edge on
the first cell, and prints "Courier entry not made — action required" as a link.

---

## Pages

Settings → Pages holds the four seeded policy pages and nothing else: no create, no delete,
and the title is not editable — only the body is written. The list says which pages are
still unwritten rather than showing an empty date.

The body is `x-admin.editor`, the same Trix surface the product description uses: the
console's own toolbar over a hairline frame, a hidden input Trix keeps in step, and one
save path through the allowlist shared by both requests. Trix is imported only where an
editor exists, so a page with no editor never downloads it.

---

## Files

```
config/admin.php                                 sidebar navigation + super admin slug
resources/css/admin.css                          tokens, base, label-micro utility
resources/js/admin.js                            clock, mobile sidebar, menus, group toggle
resources/views/components/admin/*.blade.php     console components
resources/views/components/layouts/admin-auth.blade.php  signed-out shell
resources/views/components/layouts/admin.blade.php       signed-in shell
resources/views/vendor/mail/                     the reset mail: frame, header, Counter theme
resources/views/admin/pagination.blade.php       console pagination
resources/views/admin/auth/login.blade.php       sign in page
resources/views/admin/dashboard.blade.php        console landing page
resources/views/admin/roles/                     roles index, create, edit, _form
resources/views/admin/permissions/               permissions index, create, edit, _form
resources/views/admin/admins/                    staff index, create, edit, role assignment
resources/views/admin/profile/                   own account
resources/views/admin/categories/                category tree index, create, edit, _form
resources/views/admin/products/                  product index, create, edit, _form, _images, _variants
resources/views/admin/orders/create.blade.php    order create form, product picker, lines, customer, details
resources/views/errors/403.blade.php             refusal page
```

Authorization lives in one place: an `admin.permission:<slug>` middleware per route,
fed by `Admin::hasPermission()`, with a super admin bypass configured in
`config('admin.super_admin_role')`. Add the same middleware as each new module ships.

Build assets with `npm run build` after any class change. Admin pages load
`resources/css/admin.css` and `resources/js/admin.js` through Vite.
