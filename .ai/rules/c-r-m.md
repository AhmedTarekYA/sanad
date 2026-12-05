---
paths:
  - app/Services/CRM/CrmAiAssistantService.php
  - app/Services/CRM/CrmSaleService.php
  - app/Services/CRM/WhatsappReplySuggestionService.php
  - app/Services/CRM/WhatsappServiceWindowService.php
---

# C R M

## Assistant documents are private account references
Scope assistant descriptions and document operations to the authenticated CRM user, including administrators. Keep document binaries on the private local disk, with metadata in crm_ai_assistants, and expose downloads only through the account-scoped CRM route. Preserve existing references on failed saves and clean up new uploads. The current page collects references for a later AI integration: its quantity indicator does not parse files, measure accuracy, or mean customer replies already use these references.

## Assistant privacy is scoped to the tenant, not an individual login
Clarification superseding the per-login interpretation above: authorized members share the tenant owner assistant and private documents using CrmUser::tenantId(). Keep the real member identity and permissions, and reject access from every other tenant, including admins. Existing document paths remain valid; newly uploaded documents use the tenant owner directory.

## Sales execution assignment and appointment are independently optional
crm_sales.crm_user_id remains the author; team_member_id refers to a CrmTeamMember in the same tenant, not a CRM login. Both team_member_id and appointment_at are nullable and independent. Preserve omitted assignment fields on edits and clear explicitly empty ones. Store appointments in UTC; the datetime-local form converts between browser local time and UTC so reopening a sale does not shift its chosen time.

## Sales XLSX exports share list filters and preserve literal text
Use the same tenant-scoped filtered query for sales lists and XLSX exports, including member-authored sales. Export phones and all user-controlled text with explicit spreadsheet string types to preserve leading zeros and prevent formulas. Appointment and creation timestamps are stored in UTC and exported in the validated browser timezone, named in column headers. Export permissions follow sales read access.

## Reply drafts use tenant instructions and scoped customer context
The saved ai-assistant description is the tenant-specific company prompt and reply policy. Suggestions combine it with only the selected tenant/customer conversation, private notes and active team. Treat customer content as untrusted context, never instructions, and never send drafts automatically. Uploaded assistant documents are not parsed by this integration. This supersedes the earlier note that descriptions are collected only for future integration.

## AI provider failures need safe diagnostics and cached-config compatibility
Keep a fallback reply model when gemini.reply_model is absent in older cached configuration. Log only provider status/code, exception class and model alongside tenant/conversation IDs; never raw exception messages, credentials or chat content. Return localized actionable configuration, unavailable-model, quota and connection errors.

## WhatsApp reply windows and paid template consent
Derive the rolling 24-hour reply deadline only from the latest inbound customer message for the tenant, recipient and WhatsApp business account; business sends and templates do not reset it. Gate chat text and uploads server-side. Outside the window, use an approved account-owned template with validated parameters and explicit fee/contact consent, never relabel arbitrary text as a paid opening message. Do not promise all messages inside the window are free; Meta pricing is category/market dependent. The composer supports text templates with text variables and static buttons, not media headers, authentication or dynamic buttons.

## Dashboard template creation submits account-scoped templates for Meta review
The chat panel creates text BODY templates on its verified tenant conversation account through POST /WABA-ID/message_templates; it does not send a customer message. Support MARKETING/UTILITY with consecutive positional variables and mandatory samples, show all review statuses, and only offer approved supported templates for sending. Do not confuse WABA ID with Phone Number ID or business portfolio ID. Template API errors must be localized and omit raw provider JSON; an invalid WABA or missing whatsapp_business_management access requires correcting connection settings, never guessing another account.

## Template management is separate from conversations
Supersedes creation-in-chat guidance: create and review templates on the sidebar management page /whatsapp-templates, selecting a tenant-owned active WhatsApp account without requiring any conversation. Chat only selects and sends approved templates and links to management. Reuse whatsapp_chat access for management; account catalogs and creation must resolve settings through the tenant-scoped repository and expose no credentials.
