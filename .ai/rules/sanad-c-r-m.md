---
paths:
  - 'app/Http/Controllers/Sanad/CRM/**'
---

# Sanad C R M

## Platform CRM directory lists tenant roots, not staff
The platform /dashboard/crm-users directory and profiles are explicitly cross-tenant administrative views, gated by crm-users-read. Select primary accounts by tenant_owner_id IS NULL, never by role; reject member IDs as primary-account management targets. Profiles aggregate only the selected tenant, include member-authored sales, and must not expose access tokens, app secrets, or assistant document contents. CRM-side /users remains restricted to the current tenant.
