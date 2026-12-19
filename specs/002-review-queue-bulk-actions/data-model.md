# Data Model: Reference-Style GRC-e-Scholar Bulk Actions

## No persistent schema changes

This feature does not add or change database tables. The durable run/history
entities used by GRC-e-Clearance are intentionally out of scope because Scholar
keeps bulk processing synchronous and bounded.

## Existing Livewire state

The current `ReviewQueue` state remains the temporary selection model for review
queues. Other modules retain their own existing selected-ID properties; the
shared dropdown does not create a second source of truth:

- `selectedItemIds`: explicitly selected row IDs on the current page.
- `selectPage`: visible-page checkbox state.
- `bulkSelectionMode`: `manual` or `filtered`.
- `bulkSelectionTotal`: count captured when filtered selection starts.
- `bulkSelectionCursor`: last processed ID for filtered cursor batches.
- `bulkPendingIds`: remaining explicit IDs for bounded processing.
- `bulkApprovalInProgress`: whether another bounded batch can continue.
- `bulkResult`: requested, processed, pending, approved, and skipped results.

The server reconstructs the active query from the current search, status,
readiness, term, and Renewal view state for every batch. These values are not a
new persistent source of truth.

## Existing persistent entities affected

- `UpdatingApplication` and `RenewalRequest`: existing approval services remain
  responsible for status, reviewer, timestamps, audits, notifications, current
  readiness, immutable snapshot checks, document auto-verification, and Renewal
  voucher issuance.
- `AuditLog`: existing approval and per-record bulk-skip events remain the audit
  record.
- Existing module records affected by already-supported status, deletion,
  export, void, or verification actions remain governed by their current
  component methods and services.

## Invariants

- A record must still be in the current queue’s pending scope at processing time.
- The acting user must retain the existing approval or review permission.
- Updating/Renewal final service checks remain authoritative even if the row was
  previously displayed as ready.
- One stale or ineligible record cannot roll back other successful records.
- Changing search, status, readiness, term, or pending/history view clears the
  selection scope before another action can run.
- The common dropdown is presentation-only and never bypasses a module’s
  existing authorization or protected-record safeguards.
