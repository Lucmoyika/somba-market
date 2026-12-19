# Agent instructions

Before changing payment, order-finance, vendor-settlement, refund, or catalog-import code, read [docs/PROJECT_DECISIONS.md](docs/PROJECT_DECISIONS.md). Those decisions govern this repository and must be preserved in code, tests, and documentation.

Never enable live CinetPay payments or automatic seller payouts without a new explicit business decision. Keep imported listings in draft moderation and keep demo catalog data non-purchasable.

Financial invariants:
- Calculate Somba Market commission only from the item subtotal. Seller payable is item subtotal minus that commission; never include delivery fees in seller earnings.
- Track validated delivery fees as a separate payable to the assigned delivery person. Accrue it only after delivery status is delivered and the customer confirms receipt; do not accrue it for pickup.
- If a vendor collects a delivery fee on the delivery person's behalf, keep it in the delivery payable ledger, not the vendor balance.
- Record vendor and delivery-person settlements separately as manual, audited, reference-unique entries. Pending entries reserve availability; mark paid only after the external payment is confirmed, and prevent overpayment or duplicate processing.
- Preserve immutable historical snapshots/refunds. When legacy seller values include delivery fees, derive corrected seller balances from item subtotal less snapshotted commission and item-based refund reversals rather than rewriting the old audit records.
