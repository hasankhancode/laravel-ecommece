# Checkout Intent

Status: confirmed 2026-10-24. Scope: cash-on-delivery checkout for the storefront.

## Outcome

A single-page cash-on-delivery checkout that turns the session cart into a real order.

## User

Guest customer. No account, no login, no order history.

## Layout

- **Left column:** name, phone, full address, optional note, required delivery area (active areas only).
- **Right column:** subtotal, delivery charge, coupon field with Apply/Remove, discount, total, Place Order.
- Mobile: one stacked column, summary directly above Place Order.

## Coupon engine

- Types: flat, percentage with `max_discount`, free delivery.
- Scopes: all, specific products, specific categories.
- Conditions: `min_order_value`, start/end window, `usage_limit`, `per_user_limit`.
- Per-user identity: normalized phone number, because there are no customer accounts yet.
- `coupon_id` (nullable, `nullOnDelete`) added to `orders` so limits and reporting survive future accounts.
- `used_count` increments when an order is placed.
- Apply/Remove works over AJAX and updates the summary in place; submit revalidates everything server-side.
- Free delivery zeroes the delivery charge; it does not discount items.

## Success

- Order and items saved, visible in admin orders with the coupon code.
- Cart clears after placement.
- Redirect to a thank-you page at an encrypted-id slug. Refresh and re-sharing the link work; an invalid or tampered slug returns 404.

## Constraints

- Payment: cash on delivery only.
- Stock: no stock management, no decrement, no auto sold-out.
- Order stores the delivery charge only, not the delivery area name or id.
- No new order-number column; the id is the reference.

## Out of scope

- Online payment / SSLCommerz.
- Customer accounts, login, per-account coupon limits.
- Stock quantity tracking.
- Order status automation, invoices, emails.

## Success test

- Order + items visible in admin with coupon attached.
- Order totals equal what the customer saw before submitting.
- Every coupon limit is enforced server-side on submit, not just in the browser.
