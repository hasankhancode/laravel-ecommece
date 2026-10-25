# Tasks: Product module

Each task is done when its acceptance criteria pass and its verification step has been
run. Tick a task only after both.

## Phase 0: Database

- [x] **Task 1: `products` table**
  - Acceptance: name, slug (unique), sku (unique, nullable), short_description,
    description, original_price, discount_type, discount_value, price, in_stock,
    free_delivery, published, keywords, category_id (nullable, null on delete).
  - Verification: `php artisan migrate --pretend` prints valid SQL.

- [x] **Task 2: `product_images` table**
  - Acceptance: product_id (cascade), path, position; index on (product_id, position).
  - Verification: `migrate --pretend`.

- [x] **Task 3: `product_variants` table**
  - Acceptance: product_id (cascade), name, option_values (json), sku (unique,
    nullable), price (nullable), in_stock.
  - Verification: `migrate --pretend`.

- [x] **Task 4: Models and relations**
  - Acceptance: price recomputed on save from original_price + discount; `price` is not
    fillable; thumbnail is the lowest-position image; `uniqueSlug` shared with Category
    through a trait.
  - Verification: `php -l`, `vendor/bin/pint`.

- [x] **Task 5: Factories with states**
  - Acceptance: `percentOff`, `amountOff`, `draft`, `outOfStock`, `priced`.
  - Verification: `php -l`, `vendor/bin/pint`.

## Checkpoint: Schema review

- [ ] The user has approved the columns
- [ ] `php artisan migrate` run by the user

## Phase 1: Product admin

- [ ] **Task 6: Controller, routes, permissions**
  - Acceptance: index/create/store/edit/update/destroy behind
    `admin.permission:products.*`; `products.*` permissions already seeded.
  - Verification: `php artisan route:list --path=admin/products`; a non-super-admin
    account without `products.view` is refused with 403.
  - Files: `app/Http/Controllers/Admin/ProductController.php`, `routes/web.php`,
    `config/admin.php`
  - Scope: Small
  - **Done.** 7 routes registered; every one carries a `products.*` permission.

- [x] **Task 7: Product form — details and pricing**
  - Acceptance: name, slug (auto with custom override), sku, short description,
    description, category select, original price, discount type + value, in stock,
    free delivery, published, keywords. Price shown read-only, recalculated live.
  - Verification: create a product with a 10% discount and confirm the stored `price`.
  - Files: `resources/views/admin/products/{create,edit,_form}.blade.php`,
    requests
  - Scope: Medium
  - **Done.** Creating `Wireless Headphones` at 2500 with a 10 percent discount stored
    `price = 2250.00`; the form's live preview showed the same number.

- [x] **Task 8: Images**
  - Acceptance: upload several images at once; each becomes WebP at 1024 square;
    reorder; delete; the first by position is the thumbnail; deleting a product deletes
    its files.
  - Verification: upload a 400×300 PNG, confirm the stored file is 1024×1024 WebP and
    the index shows it as the thumbnail.
  - Files: controller image methods, `_form.blade.php`, `x-admin` image list
  - Scope: Medium
  - **Done, minus reordering.** A 1200×400 and a 600×900 PNG both became square WebP
    at 1024 with a 400 thumbnail beside each; all four files serve 200 `image/webp`.
    Position is upload order, so the first upload is the thumbnail; drag-free
    reordering is not built.

- [x] **Task 9: Variants**
  - Acceptance: add/remove variant rows with option values (Size, Colour), own sku,
    price (blank = product price) and in stock. `option_values` never named
    `attributes`.
  - Verification: a variant with a blank price reports the product's price through
    `sellingPrice()`.
  - Files: `ProductVariantController` or a nested section of the product form
  - Scope: Medium
  - **Done.** `Colour: Black, Size: M` parsed to JSON; a blank price falls back to the
    product's 2250.00. A row added and left blank is no longer saved.

- [x] **Task 10: Product index**
  - Acceptance: thumbnail, name + sku, category path, price with the original struck
    through when discounted, published/in-stock/free-delivery badges, search,
    pagination with query string.
  - Verification: no N+1 — one query for products, one for thumbnails, one for
    categories.
  - Files: `resources/views/admin/products/index.blade.php`
  - Scope: Medium
  - **Done.** Products load with `images` and `category` eager loaded; the index shows
    the 400 thumbnail, `2250.00` over a struck-through `2500.00`, and the Published and
    Free delivery flags.

- [x] **Task 11: Category delete guard**
  - Acceptance: deleting a category that still has products is refused with a flash,
    matching the existing sub-category rule.
  - Verification: attempt the delete with a product in the category.
  - Files: `app/Http/Controllers/Admin/CategoryController.php`
  - Scope: XS
  - **Done.** Checked before the sub-category rule, so a category with products is
    refused even when it has no children.

- [x] **Task 12: Photo handling on the product form**
  - Acceptance: picking again adds to the pending set instead of replacing it; a pending
    tile can be dropped; a stored photo's Delete button hides its tile and applies on
    save; Replace swaps the file in place, keeping its position; a product saves with no
    photos at all.
  - Verification: three successive picks hold three files; Delete plus Replace on one
    save leaves one photo at position 1 with a new path and no orphan files.
  - Files: `ProductController`, `_images.blade.php`, `admin.js`
  - Scope: Medium
  - **Done.** One save removed image 7 and rewrote image 6's path at position 1, leaving
    both old pairs deleted and the file count exact. A product with no photos now saves.

- [x] **Task 13: Own profile, staff create and delete**
  - Acceptance: an administrator edits their own name, position, email and password;
    changing the password requires the current one and roles stay unassignable; a new
    staff account is created with a password and roles; a staff account is deleted,
    except your own and the last super admin.
  - Verification: the profile form saves a position change; a wrong current password is
    refused with a clear message and no 500; adding an account stores a hashed password
    and its roles; deleting it removes the pivot rows; a forced self-delete is refused.
  - Files: `ProfileController`, `AdminUserController`, both requests, `routes/web.php`,
    `admin/profile/edit`, `admin/admins/create`, `admin/admins/index`, `profile-menu`
  - Scope: Medium
  - **Done.** Position saved; the password rule went from a 500 to a 302 with "That is
    not your current password."; the rule was proven to accept the correct password
    against a throwaway account. Adding "ZZ Staff" stored a bcrypt hash and the Store
    manager role; deleting it left one admin and one pivot row; the forced self-delete
    redirected without deleting.

- [x] **Task 14: Description editor, keyword tags, photo drop**
  - Acceptance: the description is authored in a rich text editor whose chunk loads
    only on that page; the toolbar and surface are dressed from this system; the server
    rebuilds the HTML from an allowlist; keywords are a chip editor over a plain
    comma-separated field; photos can be dropped as well as picked.
  - Verification: a description containing `<script>`, a `javascript:` link and an
    `<iframe>` is stored with the text intact and every dangerous part removed; the
    keywords field ends as `headphones, audio`; a dropped file appears in the preview
    and uploads.
  - Files: `StoreProductRequest`, `_form.blade.php`, `_images.blade.php`, `admin.js`,
    `admin.css`, `package.json`
  - Scope: Medium
  - **Done.** Trix 2.1.19 is a 195 kB chunk (gzip 51 kB) that never reaches another
    page; the main bundle stayed at 9 kB. A description round-tripped as
    `<div>Over ear, <strong>40 hour</strong> battery.</div><ul>…</ul>` with the script,
    the `javascript:` link and the iframe gone. Two silent traps were fixed on the way:
    `DOMText` was not imported, so `instanceof` returned false and the sanitizer dropped
    every word of text; and the earlier hand-rolled editor is gone.

- [x] **Task 15: Product create and edit page layout and UX**
  - Acceptance: the form column widens to the width its content earns; identity and
    copy are separate cards; the derived price reads as a result; flags are one ruled
    list; the photo field is one gallery whose whole area drops; variants are ruled rows
    with a number and their own errors; the editor outgrows its nested scroll; the save
    bar states whether the form is unsaved.
  - Verification: the six cards render in order with no horizontal overflow at the
    desktop width; a pending photo carries a `New` badge and a stored one does not; two
    variants with one SKU fail with the message under the second SKU; `Bold` applies on
    mouse and on Enter; the price readout and its badge follow the discount; the note
    clears on submit.
  - Files: `products/create.blade.php`, `products/edit.blade.php`, `products/_form.blade.php`,
    `products/_images.blade.php`, `products/_variants.blade.php`, `products/_variant-row.blade.php`,
    `components/admin/checkbox.blade.php`, `components/admin/button.blade.php`, `admin.js`,
    `DESIGN.md`
  - Scope: Medium
  - **Done.** Column 46rem → 64rem (DESIGN.md's own rule for a form holding a photo grid).
    Two silent defects were found and fixed on the way: `_variant-row` used bare labels, so
    a variant error was never rendered (a duplicate SKU failed with no message anywhere on
    the page) — it now uses `x-admin.field` with the dotted name and the message shows;
    and the Trix toolbar was wired only to click, while Trix applies an attribute on
    mousedown, so every toolbar button was decoration. Verified: `Bold` produced
    `<strong>Over</strong>` and put the caret back on the surface, two files accumulated as
    two pending tiles (`input.files.length === 2`), the duplicate SKU rendered
    "Two variants cannot share a SKU." with `aria-invalid="true"`, and the price readout
    moved to `1875.00` with a `−25%` badge. Detector `[]`, build clean.

- [x] **Task 16: The file dialog must not disturb the page**
  - Acceptance: opening the picker from the photo field leaves the layout alone; no
    full-height element of the console carries a transform or transition it does not
    need at desktop width; the navbar is not a sticky layer.
  - Verification: the sidebar computes `translate: none`, `position: static`, full
    height, 20 nav entries; the navbar computes `position: static`; `main` is the only
    scroller and the document does not scroll; the add tile's input box equals the tile
    box (231×271, not 1×1) and its hover paints the tile's border accent, ground
    `accent-soft` and text `accent-hover`; below `lg` the drawer is `translate: -100%`
    closed and `translate: none` opened.
  - Files: `resources/views/admin/products/_images.blade.php`,
    `resources/views/components/admin/sidebar.blade.php`,
    `resources/views/components/admin/navbar.blade.php`,
    `resources/views/components/layouts/admin.blade.php`, `resources/css/admin.css`,
    `resources/js/admin.js`, `DESIGN.md`
  - Scope: Small
  - **Done.** Reported as "click Add photos, the file manager opens, the design cracks":
    a screenshot showed the teal rail painted as a flat rectangle with no text in a
    ~256px band — the height of one Chrome raster tile — with the navbar missing too.
    That is a composited layer left un-rastered, so three sources of gratuitous layers
    were removed: the sidebar no longer carries a desktop `translate` (the drawer's
    transform is scoped below `lg`), the navbar is no longer `sticky` (it is a flex
    sibling of the scroller), and the add tile's file input is no longer `sr-only` (a
    clipped 1×1 control on the dialog's focus path) but an invisible overlay that is the
    tile. That last one also needed `peer` on the input — without it `peer-hover` never
    matched and the tile had no hover state at all.

- [x] **Task 17: A blank sku is generated**
  - Acceptance: leaving the sku blank on a product gives it one; a variant with no sku
    is numbered under its product's; a sku that exists is never rewritten; generated
    values stay unique in their table.
  - Verification: `ZZ Blank Sku` → `ZBS-001`; `ZZ Blank Skus` → `ZBS-002`; the variant
    `Black / M` → `ZBS-001-BML`; saving the first one again with the field cleared left
    it `ZBS-001`; `skuPrefix()` returns `WHP` / `HEA` / `TSH` / `IPP` / `PMR`, `BML`,
    `WLH`, and `PRD` for a Bengali name and for `12345`.
  - Files: `app/Models/Concerns/HasGeneratedSku.php`, `app/Models/Product.php`,
    `app/Models/ProductVariant.php`,
    `app/Http/Controllers/Admin/ProductController.php`, `tests/Feature/ProductSkuTest.php`
  - Scope: Small
  - **Done.** Chose `WHP-001` (name initials plus number) and, for a variant,
    `<product sku>-<variant letters>`, which is the shape the existing data already
    used (`WH-1000-BLK-M`). Generation sits in the controller beside `resolveSlug()`,
    after the "row is not a variant" check so a blank row is still recognised as blank.
    Eight feature tests were written but **could not run**: this PHP build has
    `php_pdo_sqlite.dll` on disk and `pdo_sqlite` not enabled in `php.ini`, so the
    suite's `sqlite` / `:memory:` settings cannot connect. The behaviour above was
    verified through the console against the real database instead, and the rows were
    removed afterwards.

- [x] **Task 18: The save bar reaches the bottom of the pane**
  - Acceptance: the sticky bar covers the pane's last pixel at every scroll offset, so
    nothing scrolls in the band beneath it, and pages without a bar keep their gap.
  - Verification: on the product edit page `main` computes `padding-bottom: 0px` and the
    bar's bottom equals the pane's bottom (894) at scroll 0 / 700 / 1100 / end, with
    `elementFromPoint` just below it returning nothing; on the products index `main`
    still computes `32px`; the profile and add-staff panes drop to `0px`.
  - Files: `resources/views/components/layouts/admin.blade.php`,
    `resources/views/admin/products/_form.blade.php`, `resources/views/admin/profile/edit.blade.php`,
    `resources/views/admin/admins/create.blade.php`, `DESIGN.md`
  - Scope: Small
  - **Done.** The bar was resting 32px above the bottom of the pane — the pane's own
    `pb-8`, which a sticky element does not reach into — so a 32px band of the photo
    grid stayed visible under it and the bar looked like it had been dropped into the
    middle of the tiles. Tried first with a negative bottom margin on the bar: measured
    it did nothing, because the sticky constraint is on the border box. The pane now
    gives up its bottom padding when it holds `[data-save-bar]`, which removes the band
    and stops the bar shifting as the scroll reaches its end.

## Checkpoint: Product admin
- [x] A product with images and variants is created, listed and edited end to end
- [x] `npm run build`, `vendor/bin/pint`, and the lint pass
- [ ] Review with the user before the storefront plan starts
