---
paths:
  - app/Services/CRM/CrmAiAssistantService.php
---

# C R M

## Assistant documents are private account references
Scope assistant descriptions and document operations to the authenticated CRM user, including administrators. Keep document binaries on the private local disk, with metadata in crm_ai_assistants, and expose downloads only through the account-scoped CRM route. Preserve existing references on failed saves and clean up new uploads. The current page collects references for a later AI integration: its quantity indicator does not parse files, measure accuracy, or mean customer replies already use these references.

## Assistant privacy is scoped to the tenant, not an individual login
Clarification superseding the per-login interpretation above: authorized members share the tenant owner assistant and private documents using CrmUser::tenantId(). Keep the real member identity and permissions, and reject access from every other tenant, including admins. Existing document paths remain valid; newly uploaded documents use the tenant owner directory.
