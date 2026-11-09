# Scholarship operations simplification design

## Intent

Make the existing scholarship workflows easier to operate without creating a second application architecture. The change has three connected outcomes:

1. A short, role-appropriate navigation surface that points at the existing pages.
2. Automatic, read-time application readiness categories built from the existing scoped rule set and `StudentComplianceService`.
3. Safe bulk approval controls that reuse the existing individual approval transactions and authorization rules.

## Constraints and non-goals

- Preserve every existing route, permission, attendance context, document authorization rule, approval policy, and audit event.
- Preserve the current defaults: 60 Gratis hours, 4 Fellowship attendances, 8 Caregroup attendances, 4 verified Devotion months, and GWA less than or equal to 2.50.
- Do not change historical submitted snapshots or recalculate approved applications in place.
- Do not add a dependency, queue worker, production migration, automatic document verification, bulk document deletion, or automatic voucher reissuance.
- Existing pages remain the source of truth; navigation and contextual links are the consolidation layer.

## Navigation

Super Admin keeps the existing grouped tree because technical configuration and access-management tasks benefit from grouping. Other roles receive a flat, visible list of the tasks they can actually perform. For Scholarship Head and Assistant the operational list is:

`Dashboard`, `Scholars`, `Gratis Duty`, `Attendance`, `Requirements`, `Applications`, and `Vouchers`, followed by a small Administration section where the role is authorized to use it.

Each item uses an existing route as its landing page and contextual links/tabs to reach related pages. Filtering remains permission-aware. A shorter list must never be achieved by removing a route or widening access. Student, Employee, Cell Leader, and Pastor lists remain role-specific and flat.

## Readiness and review categories

`ScholarshipApplicationReadinessService` is a read-time composer over the existing scoped `ScholarshipRuleSet` and `StudentComplianceService`. It does not persist a second eligibility result and does not mutate an application snapshot. It returns the category, a display label, blocking reasons, and the current evaluation snapshot:

- `ready`: current verified evidence satisfies the applicable published rules and policy is not pending.
- `needs_attention`: the application or evidence has a correction/rejection condition that needs reviewer action.
- `awaiting_verification`: evidence exists but one or more attendance, devotion, or document records are not yet verified.
- `incomplete`: a required target or document is genuinely missing.

Drafts are excluded from review queues and bulk selection. The queue shows the category and reasons for the current filtered page. Historical submitted snapshots remain visible as historical evidence and are compared with current evidence only for a reviewer decision.

## Bulk approvals

Bulk approval is limited to Updating and final Renewal approval. It is not a bulk document-verification or destructive operation.

- Selection supports individual rows, the current filtered page, or all eligible records in the current filtered result set.
- The server reconstructs the current pending query from the submitted filters/search/term and rejects IDs outside that scope. It never trusts checkbox state as authorization.
- Each record is approved through the existing approval service, which locks the row, rechecks pending state, rule/snapshot integrity, current compliance, purpose, policy, and role authority inside a transaction.
- A concurrent approval becomes a per-record skip rather than a batch failure. Successful records keep the existing audit event; skipped records receive a bulk-skip audit entry with the reason where an auditable target exists.
- Renewal bulk approval is available only to roles already authorized for final Renewal approval. Assistant verification remains a deliberate per-document workflow.
- Results report approved and skipped records individually. A repeated request is idempotent because already-approved records cannot be approved again and existing voucher issuance remains idempotent.

## Rejected approaches

1. **New unified modules** — rejected because they would duplicate the working queue, document, attendance, and voucher surfaces and increase authorization drift.
2. **Queued batch jobs** — deferred because the current deployment target may not have a reliable worker and reviewers need immediate per-record results. Row-level transactions provide the required safety now.
3. **Persisted readiness cache** — rejected because direct evidence updates could make it stale. Read-time evaluation is the correct source of truth until an application-wide event/update contract exists.

## Verification

Focused Pest coverage will cover flat-menu visibility, role preservation, readiness categories and reasons, filtered selection, stale/ineligible skips, concurrent/idempotent approval behavior, assistant/head authority, audit trails, and historical snapshot immutability. The available browser UAT will verify the queue controls and mobile layout against synthetic records only. Live Google Drive, physical camera scanning, and production deployment remain staging requirements.
