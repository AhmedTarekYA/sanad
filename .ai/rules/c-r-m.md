---
paths:
  - app/Services/CRM/CrmAiAssistantService.php
---

# C R M

## Assistant documents are private account references
Scope assistant descriptions and document operations to the authenticated CRM user, including administrators. Keep document binaries on the private local disk, with metadata in crm_ai_assistants, and expose downloads only through the account-scoped CRM route. Preserve existing references on failed saves and clean up new uploads. The current page collects references for a later AI integration: its quantity indicator does not parse files, measure accuracy, or mean customer replies already use these references.
