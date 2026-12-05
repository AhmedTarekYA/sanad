---
paths:
  - app/Repositories/CRM/CrmOfferRepository.php
  - app/Repositories/CRM/WhatsappMessageRepository.php
---

# Repositories C R M

## Chat product catalog excludes expired offers without hiding management records
The WhatsApp picker requests available_only=1: include tenant-owned ordinary products and marked offers with an end date today or later, inclusive through end of day. Keep expired offers visible in the ordinary management listing. Return existing price/final_price/has_active_discount fields and never invent a legacy price or currency.

## Message avatars use scoped stored profiles
Load outgoing employee profiles from sent_by_crm_user_id with tenant membership constraints and only public profile fields; legacy messages may fall back to the tenant owner. Customer avatars come from the tenant contact profile_pic, not the WhatsApp webhook profile.name. Supply contact photos on initial chat load and metadata updates; never reuse the previous conversation avatar or fabricate a read receipt from an initial.
