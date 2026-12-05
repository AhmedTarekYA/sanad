---
paths:
  - app/Services/Sanad/WhatsappBroadcastService.php
  - app/Services/Sanad/WhatsappContactService.php
---

# Sanad

## Broadcasts select approved account-owned templates
New and edited broadcasts require an approved supported template from the selected active tenant account, with validated stored template parameters. Check catalogs on page entry; distinguish no templates, pending/unsupported templates and API failures and link to standalone template management. Scheduled sends use the template and revalidate approval before sending; preserve legacy broadcast records.

## Save conversation contacts without duplicate records or replacing existing details
Saving a contact from chat requires whatsapp_chat and whatsapp_contacts access, derives the wa_id from the tenant-owned conversation and updates or creates that tenant contact. Change only the name and missing registration metadata, preserving notes, email, avatar, source and custom fields. Update matching tenant conversation names; later inbound profile data must only fill blank names, not replace saved names.
