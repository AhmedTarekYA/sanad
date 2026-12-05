---
paths:
  - app/Http/Controllers/CRM/WhatsappChatController.php
---

# Controllers C R M

## Chat selection URLs use conversation_id
Chat links and browser history use conversation_id. The server-rendered index must load that tenant-owned thread on direct navigation or refresh; support conversation only as a legacy fallback when conversation_id is absent. Keep both paths tenant scoped.
