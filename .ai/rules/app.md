---
paths:
  - 'app/**'
---

# App

## CRM tenant ownership is separate from login identity
CRM users created from /users must receive the authenticated admin tenantId() as tenant_owner_id; a null owner means a standalone tenant root. Use tenantId() for shared CRM data and validation, but retain the real authenticated user for identity, permissions, and authorship. Tenant subscriptions and account activation come from the root; user management and sales must always be tenant scoped, even for admins. Sales and notes retain their employee author; scope them through tenant membership or a verified parent and preserve tenant records when deleting a member. Never infer or merge legacy tenants from roles, emails, or creation order.
