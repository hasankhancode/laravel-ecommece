# Order Tracking Intent

Status: confirmed 2026-10-24. Scope: guest order tracking for the storefront.

## Outcome

A guest order-tracking page at `/track-order` that opens one order from an invoice
number and the phone used at checkout.

## User

Customer with an order. No account, no login, no session.

## Inputs

- **Invoice number:** the padded order ID already printed on the thank-you page
  (`#000012`). Accept `#000012`, `000012`, and `12`; strip `#` and leading zeros.
- **Phone:** the number entered at checkout.
- Match requires the numeric order ID and the normalised phone (digits only,
  `+880…` and `880…` reduced) to belong to the same non-deleted order.

## Result

- Current status plus status history (New → Confirmed → Shipped → Delivered, or
  Cancelled / Returned).
- Ordered items with quantity and line total.
- Subtotal, delivery charge, discount, total, payment method.
- Courier name and tracking number when an `order_shipments` row exists.
- Customer address is never shown.

## Privacy and abuse protection

- One generic failure message for every miss; never reveal whether the invoice exists
  or the phone was wrong.
- Throttle lookups to about 10 attempts per minute per IP.
- No session persistence of the lookup; the next submit starts clean.

## Entry points

- Footer Quick Links “Track Order” becomes a real link.
- Nav drawer “Track order” becomes a real link.

## Constraints

- No new invoice column: the padded order ID is the invoice number.
- No live Pathao / Steadfast status calls.
- No customer account, auth, or order history page.

## Out of scope

- SMS or email notifications.
- Cancelling or editing an order from tracking.
- Live courier status polling.
- Showing the delivery address.

## Success test

- Correct invoice + phone shows the order's status, items, totals, and shipment
  tracking number when booked.
- Any wrong pair gives the same generic message.
- Address never appears in the HTML.
- Attempts over the throttle limit are refused.
- Footer and drawer links reach `/track-order`.
