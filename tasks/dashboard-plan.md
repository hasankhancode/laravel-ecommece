# Implementation Plan: Dashboard

## Overview

The console landing page becomes a real overview: a welcome line with the signed-in
administrator's name, a date-range picker that filters everything below it, four summary
cards, five order-state cards, a revenue chart against an order-count chart, a doughnut of
order states, and three lists — the latest five orders, the five best-selling products, and
the best-performing categories.

Everything on the page answers to one range. The range is a `GET` query, exactly as the
order list's filters are, so a dashboard is a URL that can be sent to someone else and the
page needs no endpoint of its own.

The page it replaces is five lines: a welcome header and nothing else.

## Architecture Decisions

- **Chart.js, loaded on demand.** The one page with charts is the one page that downloads
  them: a dynamic `import('chart.js')` inside the existing `if` that guards the dashboard,
  the same shape `admin.js` already uses for Trix. Nothing on any other console page pays
  for it.

- **The charts are drawn from the page, not fetched.** The controller writes one JSON
  payload into the page and the script reads it. The range picker reloads the page, so a
  second endpoint would be a second request for data the response already carried — and a
  second chance for the chart to disagree with the cards above it.

- **Chart.js is dressed from the tokens.** Colours, grid, ticks and tooltip are read from
  the CSS custom properties at runtime rather than written as hexes in JavaScript, so the
  chart cannot drift from the console. Its default greys, fonts and tooltip bubble are
  replaced: an undressed canvas reads as a foreign object in a Counter console.

- **Revenue is what the shop actually earned.** Orders that are `cancelled` or `returned`
  are excluded from the revenue card, the revenue series, average order value, and the
  two rankings. A cancelled order is not money, and a product in it was not sold. The three
  lists of recent orders still show every order, because that list is the shop's activity
  rather than its takings.

- **Five buckets cover six statuses, honestly.** Delivered, In Transit (`shipped`), Pending
  (`new` + `confirmed`), "Cancelled or returned" (`cancelled` + `returned`), and Success
  Rate (`delivered` ÷ all orders). The fourth bucket is two words longer than the others
  rather than quietly counting returns as cancellations.

- **The delta is the previous window of the same length.** "Compared with the previous
  equivalent period" means the same number of days immediately before the chosen range. A
  previous period of zero has no percentage: it reads as a dash, with the new value, rather
  than as an invented `+∞%`.

- **Deltas are SVG, not arrow characters.** `▲` and `↓` are exactly the kind of glyph the
  `৳` episode taught us to check first. A two-path SVG triangle is certain to render, and
  the number beside it is mono and tabular like every other number here.

- **One range picker, extracted.** The orders list already has the two-click calendar the
  brief describes. It becomes `x-admin.range-picker` and both pages use it, rather than a
  second copy drifting from the first. The orders page is swapped over and re-verified —
  that is the one file this work touches outside the dashboard.

- **The charts are not the only copy of their numbers.** The canvas is `role="img"` with a
  label; the doughnut's legend is real HTML listing each state with its count and share;
  and the revenue series carries a visually hidden table. A chart nobody can read with a
  screen reader is a chart that withheld the numbers.

- **Nothing moves while the script loads.** Each chart sits in a fixed-height box, so the
  page does not shift when the canvas arrives, and the box holds the period's totals as
  text — so a reader whose script failed still gets the numbers.

- **An empty shop is a first-class state.** Every card reads 0, both charts say there is
  nothing to plot yet, and the three lists render their empty state with the action that
  fills them. This is a fresh install's first screen, not an edge case.

## Task List

### Phase 1: The page and its numbers

- [x] Task 1: The page shell, the extracted range picker, and the four summary cards with
      their previous-period deltas
- [x] Task 2: The five order-state cards, including success rate

### Checkpoint: The numbers
- [x] Every card matches a hand-written SQL query for a chosen range
- [x] Changing the range changes every number, and the URL carries it
- [x] An empty shop reads 0 everywhere with no division error
- [x] The orders list still filters by date through the extracted picker

### Phase 2: The charts

- [x] Task 3: The chart payload — a daily revenue and order series plus the five slice
      counts, written into the page as JSON
- [x] Task 4: Chart.js wired in and themed: the two-axis revenue chart with a legend, and
      the doughnut with the total in its centre

### Checkpoint: The charts
- [x] Both charts render and answer to the range picker
- [x] No console errors, no layout shift when the canvas lands
- [x] Both are announced to a screen reader, and the doughnut's numbers are readable text
- [x] With the script blocked, the box still shows the period's totals

### Phase 3: The lists

- [x] Task 5: Recent orders, top selling products, and top categories with their progress
      bars, each with a View All link and an empty state

### Checkpoint: The lists
- [x] Five rows each, in the right order, linking to the right pages
- [x] An empty shop renders three real empty states, not three bare headers

### Phase 4: Prove and finish

- [x] Task 6: The feature tests and the finish pass

### Checkpoint: Complete
- [x] Tests pass · build clean · detector `[]` · measured at 1297px
- [ ] User review — a narrow width is reasoned, not measured: this environment cannot
      resize the viewport

The evidence for every tick above lives in `tasks/dashboard-todo.md`, which is the state of
record; this list is the same work seen from the design side.

## Risks and Mitigations

| Risk | Impact | Mitigation |
|---|---|---|
| The canvas lands after paint and shoves the page | Med | Every chart sits in a fixed-height box; the height is set before the script runs. |
| Chart.js reads as a foreign object in the console | High | Tokens only, no library greys; the font, ticks, grid, legend and tooltip are all set from the page's own values, and the result is compared against the console's type scale. |
| The script fails or is blocked | Med | The box keeps its height and shows the period's totals as text; the hidden data table survives either way. |
| Extracting the range picker breaks the orders list | Med | The component keeps the same `data-range-picker` contract the script already keys on; the orders page is re-verified in the same task. |
| A previous period of zero | Low | Division by zero is handled explicitly and reads as a dash, never as an infinite percentage. |
| Revenue and the orders list disagree | Med | They measure different things on purpose — takings versus activity — and the copy says which is which. |
| A line with no product (removed from the catalog) | Low | `order_items.product_id` is nullable; the rankings group by product where one is held and such a line simply falls out of the ranking. |
| Long ranges flood the revenue chart | Low | The series stays daily; the axis thins its ticks rather than the data. |
| Dashboard queries scan the tables | Med | The indexes the queries lean on are checked before the task closes; a migration is added only if a query plan shows a scan. |

## Open Questions

- Whether the dashboard should be gated by its own `dashboard.view`. The permission row
  exists in the catalog, but the route and the nav entry carry no gate today, so every
  signed-in administrator sees it. Left as it is.
- Whether "revenue" should include cancelled and returned orders. Decided: no. One line to
  reverse if you disagree.
- The two screenshots (`image.jpg`, `image-2.jpg`) did not arrive. The layout above follows
  the written brief; the images would settle spacing and density.
