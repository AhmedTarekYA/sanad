---
paths:
  - app/Repositories/CRM/CrmOfferRepository.php
---

# Repositories C R M

## Chat product catalog excludes expired offers without hiding management records
The WhatsApp picker requests available_only=1: include tenant-owned ordinary products and marked offers with an end date today or later, inclusive through end of day. Keep expired offers visible in the ordinary management listing. Return existing price/final_price/has_active_discount fields and never invent a legacy price or currency.
