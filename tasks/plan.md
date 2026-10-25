# Implementation Plan: Product module

## Overview

Products are the centre of the shop: orders, stock, promotions and the storefront all
point at them. This plan covers the back-office module only — the storefront is a
later plan. The database layer is already written and awaiting review; nothing else
starts until the schema is approved.

## Architecture Decisions

- **Three tables.** `products`, `product_images`, `product_variants`. No fourth table:
  variant options are a JSON object on the variant (`{"Size": "M", "Colour": "Red"}`),
  which keeps one variant to one row and leaves a clear path to normalising options
  later if the storefront needs facets.
- **Price is derived and stored.** `original_price`, `discount_type`
  (`none`/`percent`/`amount`) and `discount_value` are the inputs; `price` is computed
  in a `saving` hook in minor units and is not fillable. Storing it keeps sorting and
  filtering cheap without letting a form set it.
- **One category per product,** pointing into the existing three-level `categories`
  tree at whichever level the staff member picks.
- **Images are their own rows** ordered by `position`. The lowest position is the
  thumbnail, so reordering is the only way to change it.
- **The category tree is reused, not extended.** Sub category and sub sub category are
  already one table with `parent_id`; products do not duplicate that.
- **Every image is optimised on upload** through the `Image` facade: EXIF orient,
  square crop, WebP. The original upload is never stored. Same rule as category icons.

## Task List

### Phase 0: Database (done, awaiting review)

- [x] Task 1: `products` table
- [x] Task 2: `product_images` table
- [x] Task 3: `product_variants` table
- [x] Task 4: Models, relations, price calculation, slug trait
- [x] Task 5: Factories with states

### Checkpoint: Schema review

- [ ] The user has read `migrate --pretend` output and approved the columns
- [ ] `php artisan migrate` run by the user

### Phase 1: Product admin

- [ ] Task 6: Product controller, routes, permission middleware (`products.*`)
- [ ] Task 7: Product form — details, pricing, flags, category, keywords
- [ ] Task 8: Image upload, list, reorder, delete, thumbnail rule
- [ ] Task 9: Variant rows — add, edit, remove, own sku/price/stock
- [ ] Task 10: Product index — thumbnail, price with discount, category, badges, search
- [ ] Task 11: Block deleting a category that still has products

### Checkpoint: Product admin

- [ ] A product can be created with images and variants and appears in the index
- [ ] The storefront query shape works: published + category, thumbnail without N+1

### Phase 2: Out of scope for this plan

Storefront listing, product page, cart, checkout, and the variant-facet question all
belong to their own plan.

## Risks and Mitigations

| Risk | Impact | Mitigation |
|---|---|---|
| Currency and formatting are still undecided | Med | Prices are stored as `decimal(10,2)` with no currency; formatting stays in the view layer until decided |
| `in_stock` is a boolean, so "3 left" is impossible | Med | Accepted for v1 by the user's brief; a quantity column is an additive migration later |
| JSON variant options cannot be faceted | Med | Structured enough to normalise; decide before the storefront filters ship |
| Large uploads cost memory during resize | Med | Upload is capped at 4 MB and 6000×6000; anything larger is rejected before decoding |
| A category delete silently detaches products | Low | `nullOnDelete` avoids a 500; Task 11 replaces it with a refusal |

## Open Questions

- Which currency, and where does formatting live?
- Does the storefront need size/colour filters in its first version? If yes, variants
  are normalised before the storefront is built, not after.
- Is there a cap on images per product?
