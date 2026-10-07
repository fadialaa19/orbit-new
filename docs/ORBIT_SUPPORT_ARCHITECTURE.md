# Orbit support architecture

The supplied HTML files describe interactions, not a backend. Integrate both modules with Laravel sessions, CSRF, existing Orbit layouts, user permission arrays, localization, notifications, and persistent storage.

## Project support

Applications retain original submissions. Notes, attachments, reviews, contacts, events, rounds, and supported projects have separate records. Draft resume tokens are random, stored hashed, expire, and become unusable after final submission. Submitted applications receive a public UUID/reference. Reviewers only access assigned records; management permission can assign, archive, restore and decide. Settings/deletion/export require explicit permissions. Decisions require a reason. Merging preserves the secondary record and audit history. Supported projects have independent milestones, activities, and outcomes.

States: draft → new → under_review → needs_information/contacted/on_hold → accepted/rejected → archived. Restore returns to the previous state. Accepted applications can become supported projects. Drafts and private files never appear publicly.

## Financial support (implemented; enabled by administration)

All money is stored as integer minor units (2 decimal places), with a currency and exchange-rate snapshot. A donation is an untrusted declaration until independent verification. Posted ledger entries are append-only. Campaign totals derive from posted donations, balanced campaign transfers and refund reversals. Available funds derive from ledger credits minus allocations/refunds. Spent amounts derive from posted allocation expenses. Approval, receipt issuance, allocation, refund and matching transactions use unique references/idempotency constraints and a database transaction with row locks.

```mermaid
erDiagram
    CAMPAIGN ||--o{ DONATION : receives
    DONOR ||--o{ DONATION : submits
    PAYMENT_METHOD ||--o{ RECEIVING_ACCOUNT : owns
    RECEIVING_ACCOUNT ||--o{ DONATION : receives
    DONATION ||--o{ APPROVAL : reviewed
    DONATION ||--o{ LEDGER_ENTRY : posts
    DONATION ||--o{ RECEIPT : versions
    DONATION ||--o{ REFUND : reverses
    DONATION ||--o{ ALLOCATION : funds
    ALLOCATION ||--o{ IMPACT : demonstrates
    CAMPAIGN ||--o{ AMENDMENT : changes
    CAMPAIGN ||--o{ PLEDGE : promises
    CAMPAIGN ||--o{ MATCHING_PROGRAM : matches
```

Donation: pending_review → under_review/needs_update → waiting_second_approval → approved; rejected/cancelled terminal. A hold blocks posting. Duplicate warnings must be resolved before approval. Distinct people approve above the configurable threshold; an actor cannot supply both approvals. Refunds create new records and ledger reversals; receipts are voided/reissued rather than overwritten.

Student campaign: draft → pending_review → needs_changes/rejected/active → suspended/completed/archived. Published edits create amendments; the approved public snapshot remains unchanged until reviewed. Identity, phone, profile, account verification and rate/amount limits are checked on the server.

Receipt: issued (immutable) → voided → replacement with version/reason/actor. Public verification only exposes reference, state, campaign, amount, currency and an explicitly consented display name. Files, email, bank information and internal notes remain private.

Impact: allocated → partially_spent/spent → verified. Evidence is internal unless explicitly redacted and published. Reconciliation compares ledger-backed totals with a statement total; differences are preserved and explained, never corrected by manually editing balances.

## Permissions and API contracts

Super admin owns configuration and permission delegation. Separate permissions control campaign management, review, first approval, second approval, payment accounts, refunds, receipts, allocations, impact, holds, exports and audit. Read access does not imply mutation. Financial actions additionally require password confirmation; TOTP protection is implemented locally; host configuration and recovery verification must be verified before operating the financial module in production.

Public endpoints list published campaigns, submit donations/pledges, verify receipts and submit project applications. Authenticated student endpoints only manage their own campaign proposals/amendments. Admin endpoints validate transitions and return a redirect/422 validation error/403 forbidden; JSON clients receive structured errors. Signed/private file download endpoints recheck record-level authorization on every request.

## Operations

Do not publish sample financial accounts or prototype totals. New modules are disabled until configured by administration. Offline/manual transfer verification is supported; no external gateway is implied. Production email, object storage, backups, virus scanning and provider credentials need environment configuration and must be reported separately from application tests. Automated backups must use the deployed host's persistent encrypted backup facility with restore verification, not a desktop-only schedule.

## Completion additions

Project rounds are bound on submission and resume; a general intake is created only when no rounds have been configured. Private applicant/guest contribution links expire. Kanban transitions require management permission, current-state match and decision reasons, and roll back the optimistic card on failure. Configuration audit omits secrets. Named mentions only notify users authorized to open the application.

Outcome measurements store baseline, result, unit, measurement date and evidence notes. Dashboard aggregation takes one latest metric/unit per project and never mixes currencies. Webhook integrations use encrypted secrets, HMAC, a durable delivery log, bounded retries, no redirects, public-IP validation and DNS pinning; they omit applicant PII and private files.

Overflow transfers post equal debits and credits, keep donation ownership/receipt intact, and support destination-specific allocation and refund. Expiring student overrides change only numeric limits, preserving account/document eligibility. Original financial evidence remains private; a separate redacted copy must be reviewed before publication. XP attachments use the same private encrypted storage and signed, reauthorized download flow.
