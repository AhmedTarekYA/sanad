---
paths:
  - app/Services/Sanad/WhatsappBroadcastService.php
---

# Sanad

## Broadcasts select approved account-owned templates
New and edited broadcasts require an approved supported template from the selected active tenant account, with validated stored template parameters. Check catalogs on page entry; distinguish no templates, pending/unsupported templates and API failures and link to standalone template management. Scheduled sends use the template and revalidate approval before sending; preserve legacy broadcast records.
