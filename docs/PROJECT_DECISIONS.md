# Somba Market project decisions

This document is the binding MVP reference for payment, order, finance, vendor and catalog-import work.

## CinetPay collection and seller settlement

- CinetPay is configured for Sandbox only and is used only to collect customer order payments.
- A confirmed customer payment is recorded only after server-side provider verification. Browser redirects are not proof of payment.
- Collection does not imply a seller payout. No CinetPay payout endpoint, payout account or automatic seller transfer is configured or permitted in this MVP.
- Seller settlements are manual, administrator-authorized records. Each record captures vendor, amount, currency, date, method, unique reference, status and the responsible administrators.
- Pending settlements reserve available vendor funds. Status changes are transactional, append-only audited and allowed only from pending to paid or cancelled. A paid settlement cannot be edited or paid twice.
- Settlement records document an external manual payment; creating or updating one never contacts a payment provider.

## Commission and order financial snapshots

- The configured administration commission rate applies only to the merchandise subtotal; delivery fees are excluded.
- Seller net is item subtotal minus the snapshotted platform commission. Delivery fees are never seller revenue or part of the seller payable balance.
- Every new order records a versioned financial snapshot containing item subtotal, applied rate, platform commission, seller net, delivery fee, customer total and currency.
- Snapshots are append-only. A later delivery-fee quote creates a new version while retaining the original. A later settings change never recalculates earlier snapshots.
- Commission math uses integer minor units with half-up rounding; floating-point arithmetic is not used for financial calculations.
- A seller's payable balance accrues only for completed orders with a server-verified successful customer payment. The platform commission is reported separately.
- The full delivery fee belongs to the assigned delivery person and is tracked as a separate payable. It accrues only when the delivery is marked delivered and the customer confirms receipt; pickup orders do not create delivery earnings.
- A vendor may exceptionally collect a delivery fee on the delivery person's behalf, but it remains a debt to that delivery person and is never added to seller earnings.
- Delivery-person balances and settlements are tracked separately from vendor balances. Manual settlements capture amount, currency, date, method, unique reference, status and responsible administrators; pending amounts reserve availability and only a confirmed external payment is marked paid.
- Do not automatically backfill pre-ledger delivery fees as unpaid: their prior manual settlement status cannot be verified. Reconcile any known legacy courier balances from documented external evidence before recording a manual settlement.
- Legacy orders are backfilled with their stored subtotal, delivery fee, total and currency. Their unknown historical commission fields remain null rather than being fabricated. A complete current snapshot is created before accepting a new online payment for such an order.

## Refunds, cancellations and auditability

- Refunds are manually processed outside CinetPay. The system records pending, refunded or cancelled refund entries; a refund is marked refunded only after an administrator supplies the completed manual method and unique external reference.
- Refund amount is split into item and delivery portions. Item refunds reverse commission at the order's snapshotted rate and reduce seller payable by the item refund less reversed commission. Delivery refunds do not alter commission or reduce seller payable; a delivery person's validated earning remains due after delivery.
- Refunds are locked to the verified payment amount and remaining item/delivery balances. Pending refunds reserve the item-based seller-reversal portion against new vendor settlement availability.
- A full refund cancels the order. Cancelled or unpaid orders do not create earned commissions or seller payable balances.
- Financial snapshots are immutable records; settlement and refund transitions append actor, action and before/after details to the financial audit log. Duplicate references and overpayments are rejected.
- Legacy snapshots and refund records remain immutable. Current seller balances are derived from item subtotal minus snapshotted commission and item-based refund reversals, so historically included delivery fees cannot inflate seller payables.
- Only users explicitly authorized by `payments.view` or `payments.manage` may inspect or operate the finance workspace.

## Catalog data and moderation

- Demo vendors, stores, services and products are marked and excluded from public sellable listings, checkout and real operational counts.
- Production listings must be based on verified merchant-provided data. Do not invent business identities, contacts, inventory, prices or delivery fees.
- CSV, XLSX and JSON imports are previewed and validated before use. Imported products are created as drafts and remain unavailable to customers until administrator moderation.

## Real-time events

- Reverb and Echo may broadcast private order-status, payment-status and in-app notification events.
- Order-status channels are limited to the owning customer, the store's vendor, an assigned delivery user, support and authorized administrators. Private order conversations exclude assigned delivery users and are limited to the customer, vendor, support and authorized administrators. Service-booking conversations are limited to the customer, service vendor, support and authorized administrators.
- Broadcasting does not replace database notifications, order authorization, server-side payment verification or audit logs.
- Reverb credentials belong in environment configuration only. Email, push notifications, live CinetPay collection and payout transfers are outside the current MVP.

## Required review

Before changing `app/Payments`, `app/Financial`, order finance, vendor settlements, refunds or catalog imports, read and preserve these decisions. Any change to commission scope, delivery-fee ownership, payout automation, refund policy or live-payment operation requires a new explicit business decision and updated tests/documentation.
