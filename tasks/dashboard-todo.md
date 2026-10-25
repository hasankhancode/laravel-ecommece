# Tasks: Dashboard

Each task is done when its acceptance criteria pass and its verification step has been
run. Companion plan: `tasks/dashboard-plan.md`.

## Phase 1: The page and its numbers

- [x] **Task 1: The shell, the range picker, and the four summary cards**
  - `app/Http/Controllers/Admin/DashboardController.php`: read `from` / `to` from the URL,
    default to the last 30 days, and work out the previous window of the same length.
  - The four cards: Total Revenue, Total Orders, New Customers, Average Order Value — each
    with an icon, the value, and the delta against the previous window.
  - `resources/views/components/admin/range-picker.blade.php`: the orders list's two-click
    calendar, extracted whole, keeping the `data-range-picker` contract the script keys on.
  - `resources/views/admin/orders/index.blade.php`: swapped onto the component, unchanged
    in behaviour.
  - `resources/views/admin/dashboard.blade.php`: the welcome line, the picker, and the
    four cards.
  - **Done.** Cross-checked against the database: the live shop has two orders (#1 at
    2250.00 and #6 at 2205.00, both `new`; #2–#5 are binned), and the card reads **4455.00**
    with **2227.50** for the average — the sum and the mean of exactly those two.
  - **Done, the range works end to end.** Picking 1–10 October in the calendar closes the
    panel, submits the form itself, and the URL becomes `?from=2026-10-01&to=2026-10-10`
    with every card following it to 0. The picker needed no change: it already applies the
    range when the panel closes.
  - **Done, the fallback.** A window with nothing before it reads
    "no earlier 10 days to compare" on every card rather than an invented percentage.
    Fixed while here: the phrase first read "no orders the previous 10 days", which is
    nonsense on the customers card.
  - **Done, the orders list.** One picker on the page, the calendar renders its 84 day
    buttons, still inside `#orders-filter`, still with its `noscript` fields, and the filter
    row is unchanged.
  - **Also:** `customers.created_at` had no index and the New Customers count would have
    read every row on every load; a migration adds it.
  - Files: `app/Http/Controllers/Admin/DashboardController.php`, `app/Models/Order.php`,
    `resources/views/admin/dashboard.blade.php`,
    `resources/views/components/admin/range-picker.blade.php`,
    `resources/views/admin/orders/index.blade.php`,
    `database/migrations/2026_10_15_184948_add_created_at_index_to_customers_table.php`,
    `tests/Feature/DashboardTest.php`

- [x] **Task 2: The five order-state cards**
  - Delivered, In Transit, Pending, Cancelled or returned, Success Rate — each with an icon
    and its count or percentage.
  - **Done.** The five render with their own glyphs; the live shop reads Delivered 0,
    In transit 0, Pending 2, Cancelled or returned 0, Success rate 0.0%.
  - **Decided while building, and it matters:** the buckets are scoped to the same window as
    every other number, so the doughnut's centre total equals the Total Orders card and the
    two can never drift. The alternative — a live count of every order ever — would put a
    number beside a card it contradicted.
  - **Also fixed:** `Order::scopeEarned()` blew up with `App\Models\Builder` — the class was
    used in a namespaced file without an import, exactly the trap DESIGN.md records.
  - Files: `app/Http/Controllers/Admin/DashboardController.php`,
    `resources/views/admin/dashboard.blade.php`, `tests/Feature/DashboardTest.php`

## Checkpoint: The numbers
- [x] Every card matches a hand-written SQL query for a chosen range
- [x] Changing the range changes every number, and the URL carries it
- [x] An empty shop reads 0 everywhere with no division error
- [x] The orders list still filters by date through the extracted picker

## Phase 2: The charts

- [x] **Task 3: The chart payload**
  - A daily series across the range — revenue and order count per day, including days with
    no orders so the line does not lie about the gaps — and the five slice counts.
  - Written into the page as one JSON payload beside the chart boxes, with no script
    reading it yet.
  - **Done.** The series covers every day in order with its empty days at zero, and the
    slice counts are the same five buckets the state cards read — so the ring's centre total
    is the number the Total orders card carries, and a test asserts they add up to it.
  - **Decided while building.** The slices are New, Confirmed, Shipped, Delivered and
    "Cancelled or returned" — five, as the brief asks, and a partition of every order, so
    nothing is counted twice or left out. The cards roll New and Confirmed into Pending;
    the ring breaks them apart, which is the detail a ring is for.
  - **Also built here:** the axis dates are formatted on the server (`16 Sep`), so the month
    names come from the app's own locale rather than from the browser's.
  - Files: `app/Http/Controllers/Admin/DashboardController.php`,
    `resources/views/admin/_charts.blade.php`, `tests/Feature/DashboardTest.php`

- [x] **Task 4: Chart.js, themed**
  - `package.json`: `chart.js` added to dependencies.
  - `resources/js/admin.js`: a dynamic `import('chart.js')` guarded to the dashboard page,
    reading the payload and drawing both charts.
  - The line/area chart: revenue and order count, two axes, a legend. The doughnut: five
    slices, the total in the centre, the legend as HTML beneath it.
  - Colours, font, ticks, grid and tooltip read from the CSS custom properties; animation
    off under `prefers-reduced-motion`.
  - **Done.** Chart.js 4.5.1 added and imported on demand; every colour, the font and the
    tooltip come from the console's tokens, so no library grey survives. The legend is real
    HTML rather than a second canvas — it carries each state's count and share, readable by
    a screen reader, and cannot drift from the ring because both are painted from the same
    token. The line chart also carries a visually hidden table of its own points.
  - **Also:** the doughnut paints its states from `--color-accent`, `--color-accent-deep`,
    `--color-ink-soft`, `--color-success` and `--color-danger` — status colour used as
    status colour, which is what those tokens are for.
  - Files: `package.json`, `package-lock.json`, `resources/js/admin.js`,
    `resources/views/admin/_charts.blade.php`

## Checkpoint: The charts
- [x] Both charts render and answer to the range picker
- [x] No console errors, no layout shift when the canvas lands
- [x] Both are announced to a screen reader, and the doughnut's numbers are readable text
- [x] With the script blocked, the box still shows the period's totals
  - **Done.** Both charts draw at 1297px — the line with a left money axis and a right order
    axis, the ring with its total in the middle and a text legend beneath carrying each
    state's count and share. Narrowing the range to one with no orders in it swaps both for
    their empty state, and every card above follows. No console error on the page, and the
    canvas boxes measure their full height before the script runs (a wrong-key crash was
    caught this way and fixed, which is why the catch now writes to the console rather than
    swallowing the reason).
  - Chart.js lands in its own 202 kB chunk (69 kB gzipped) that no other page downloads.

## Phase 3: The lists

- [x] **Task 5: Recent orders, top products, top categories**
  - Recent orders: the latest five, each with the product thumbnail and name, the customer,
    the order number, the total and the status badge, and a View All link.
  - Top selling products: the top five by quantity sold in the range, with rank, thumbnail,
    name, category, quantity and price, and a View All link.
  - Top categories: the best-performing categories in the range, with the category image,
    name, quantity sold and a progress bar of its share, and a View All link.
  - **Done.** All three render with their rows, thumbnails and View All links, and each has
    its own empty state on a shop with nothing in the range.
  - **Two real bugs found by measuring, both fixed.**
    - A raw join to `orders` does not carry the order model's soft-delete scope, so a binned
      order's lines were still counted: the category bar read **7.9%** where it should have
      read 100%. The three joined queries now go through one `soldLines()` that excludes
      `orders.deleted_at` by hand, and a test bins an order with 40 units on it to keep it
      that way.
    - `share` and `successRate` came back as `int` whenever the division was exact, because
      PHP returns an int from `4 / 4`. Both are rounded to a float now: a rate that changes
      type with the numbers is a rate nothing can compare reliably.
  - Files: `app/Http/Controllers/Admin/DashboardController.php`,
    `resources/views/admin/_lists.blade.php`, `tests/Feature/DashboardTest.php`

## Checkpoint: The lists
- [x] Five rows each, in the right order, linking to the right pages
- [x] An empty shop renders three real empty states, not three bare headers

## Phase 4: Prove and finish

- [x] **Task 6: Tests and the finish pass**
  - `tests/Feature/DashboardTest.php`: the four cards against known orders, the delta
    maths including the zero previous window, the five buckets partitioning every status,
    success rate, the daily series with its zero fill, the range narrowing everything, the
    two rankings excluding cancelled and returned, the recent five, and the empty shop.
  - The finish pass: the whole suite, `npm run build`, the design detector, and a live
    measurement at 1297px and at a narrow width.
  - **Done.** 21 tests of this module's own, all passing; the whole suite is 138 tests with
    137 passing — the one failure is the pre-existing `ProductSkuTest` `PRD`/`OHO` gap, and
    `CustomerControllerTest`'s flaky delivery charge happened to draw zero this run.
  - **Done.** `npm run build` clean; `impeccable detect --json` reports `[]`.
  - **Done, at 1297px.** The page has no horizontal overflow — document 1297/1297, content
    pane 1023/1023, and not one element past the viewport edge. The four card strips sit at
    4, 5, 3 and 3 columns as intended.
  - **Not measured: a narrow width.** This environment cannot resize the browser viewport,
    so the breakpoints below `xl` are reasoned rather than seen — the state strip was
    widened to `sm:2 / lg:3 / xl:5` so five cards are never three-up at 640px. The same gap
    the earlier modules recorded.

## Checkpoint: Complete
- [x] Tests pass · build clean · detector `[]` · measured at 1297px
- [ ] User review

## Follow-up: the phone pass

Requested after the module shipped: make the console work on a phone, and the order list
work properly on one.

- **A way to measure it, finally.** This environment cannot resize the browser window, which
  is why every module before this one recorded narrow widths as unmeasured. A page loaded
  inside a same-origin `<iframe>` of a fixed width gets its **own** viewport, so media
  queries answer to it and every element can be measured against it. That is how each claim
  below was checked. (An `about:blank` host does not work — its origin is opaque, so the
  frame cannot be read.)
- **The order list, three widths.** Measured 5 filter rows / table hidden / cards shown at
  390; 2 rows / cards at 768; **1 row and the table** at 1297 — the desk layout is unchanged.
  The list now renders one card per order below `lg` and the table above it, fed by the same
  rows and the same actions; the row's actions moved into `x-admin.order-actions` so the two
  cannot drift apart.
- **The filter section.** Every field is full width and 44px tall on a phone, one per row,
  with Filter as a full-width target; from `sm` up it is the packed row it always was.
- **A real bug fixed.** The order form's grid columns had no explicit minimum, so they
  refused to shrink below their content and clipped: the edit page ran 469px wide inside a
  390px viewport. Spelling the column as `minmax(0,1fr)` took it from 70 elements past the
  edge to 5 (the line table, which scrolls), and the create page to 0.
- **Systemic.** The `sm` input and select are 44px tall below `sm` and 36px above it, and
  tables bleed into the page gutter on a phone so the scroll reaches the edges.
- **A reversal, recorded rather than quietly dropped.** That pass also pinned every table's
  last column — the one holding the row's actions — to the right edge with `sticky`, so an
  action would never be a thing you had to scroll sideways to find. It shipped, and it was
  wrong: a `sticky right-0` cell is dragged to the container's right edge **the moment the
  table is wider than it**, so at rest — before anyone has scrolled — it sat on top of the
  column before it and hid that column's data. On the products, categories and sliders lists
  it covered Category, Slug and Status. Reachable actions are not worth covering the status
  beside them, so the pin is gone: the wrapper scrolls, which is the answer the skill's own
  Table Handling rule gives (`overflow-x-auto`), and every table's cells now measure with
  zero overlap at 900 and 1297.
- **The dashboard chart.** Its axis crowded its labels on a phone: four ticks and no axis
  titles below 640px, eight and both titles above. Verified from the canvas pixels — 5
  gridline runs at 390 against 9 at 900.
- **Swept.** Every console page at 390px: no page scrolls the document sideways. The order
  pages, the coupons page and all four settings pages fit entirely; the other list pages keep
  a table that scrolls, with its actions pinned.
- **Still blocked: screenshots.** The desktop window is not visible to the OS again, so this
  pass was verified by measurement rather than by eye.

## Follow-up: the rail

- **The wordmark.** The white tile is gone and the mark sits straight on the rail, grown from
  24px to 40px in a 56px row. The tile had been a hedge against a dark logo vanishing on the
  dark rail; with it gone, a light or white logo is what the rail wants.
- **The nav.** Rows are 44px in the drawer and 36px on the desk, with the gaps between them
  opened to match, so a thumb and a pointer each get the size they need. The scroll region
  got `overscroll-contain` and end padding so the last item is not flush against the edge.
- **The current page is findable.** The white row was always 12.9:1, but nothing around it
  was dimmer, so it had to be found by reading. Reachable links now sit at
  `text-accent-ink/80` — 5.7:1 against the rail, comfortably clear of the 4.5:1 floor, and
  under half the current row's contrast. Group headings stay at full `accent-ink` (7.9:1) so
  the hierarchy reads heading → link → current.
  This is a deliberate step from `DESIGN.md`, which gives reachable links plain
  `text-accent-ink`; the value it does pin, `bg-white/10` for current, is untouched.
- **A measurement trap worth recording.** Tailwind emits `oklab(...)` for an alpha colour,
  not `rgba(...)`. Parsing the computed value as rgb reported a false **1.54:1** on a colour
  that is really 5.7:1. Contrast here is measured by painting the colour over the rail on a
  canvas and reading the pixel back, which resolves whatever colour space it arrives in.

## Follow-up: the quantity field on a phone

- **The bug.** `x-admin.input` sets `w-full`, and a caller's `w-20` loses to it — Tailwind's
  sheet order decides, not the class attribute. In a table whose column is squeezed, `w-full`
  means "as wide as whatever sliver the cell gives you", and the quantity field measured
  **22px** wide on a phone: present, focusable, and impossible to read or type into.
- **The fix.** `min-w-16` on that field. A width loses to `w-full`; a minimum does not, so the
  box stays open at 64px while every other `w-full` field in the console is untouched.
- **Also.** The line table's cells carried `px-4` at every width; below `sm` they are `px-2`,
  which brings the table to **298/298** at 390 — it fits exactly with no sideways scroll, and
  the remove button is no longer half-cut by the wrapper's edge.
- **Measured.** Quantity 64×44 and fully inside its scroll box at 360 and 390; 71×36 at 1297,
  where nothing changed. At 360 the table still needs about 30px of nudge to reach the remove
  button — narrow, but the field itself is always visible.

## Follow-up: the name in the title

- **One answer, asked for in one place.** `Setting::shopName()` returns the shop's own name
  when it has one and the application's name when it has not. The tab title, the rail's
  wordmark, the monogram tile and the printed invoice and sticker all read it, so a shop that
  has named itself is never called by the framework's name anywhere. On this install that is
  **RupShika**, and the tabs now read `Orders · RupShika` rather than `Orders · Laravel`.
- **The monogram was spelling the framework's name.** With a logo it never showed, but a shop
  with a name and no logo drew an `L` beside the word `RupShika`. `x-admin.mark` takes the
  name now.
- **A test caught a real hazard.** Pointing the welcome page at the setting made
  `ExampleTest` fail: that page can be the first thing a broken installation serves, and it
  was now querying a table that need not exist. The welcome page and the 403 page — refusal
  being exactly the moment the database might be the problem — read the name through
  `rescue()`, falling back to the application name instead of turning the front door into a
  500.

## Follow-up: the favicon

- **The uploaded favicon is the tab icon**, on the console shell, the sign-in page, the
  refusal page and the welcome page. It is `Setting::faviconUrl()` — the 512px square the
  settings module already crops and stores — and there is no link at all when nothing has
  been uploaded, so the browser keeps its own default rather than being handed a broken one.
- **The console layouts read the settings once per page** rather than twice, since the name
  and the icon come from the same row.
- **Verified live by borrowing the stored logo** as a favicon: all three page types emitted
  the link and the URL answered `200 image/webp`, 14 kB. The row was then put back to `NULL`,
  because the demo had no favicon and the feature waits on the shop's own upload.
- **Test:** `test_the_tab_wears_the_shops_own_icon_and_only_when_it_has_one` — no upload, no
  link; an upload, the link.
