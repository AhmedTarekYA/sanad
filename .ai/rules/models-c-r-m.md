---
paths:
  - app/Models/CRM/CrmOffer.php
---

# Models C R M

## Product prices and expiring discounts preserve unknown legacy prices
New product writes require a base price with at most two decimal places. Legacy prices remain nullable rather than inventing zero. Marked offers require a percentage or fixed discount and end date; discount cannot exceed 100 percent or base price. Unmarking clears discount fields. Effective prices use integer minor units with half-up rounding and stop discounting after the offer end date, inclusive through end of day. Preserve omitted discount fields on edits when the offer flag is omitted.
