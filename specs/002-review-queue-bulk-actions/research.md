# Research: Reference-Style Scholarship Bulk Actions

## Reference system findings

Verified in `/mnt/storage/GRC-e-Clearance`:

- `app/Livewire/Approvals/MyApprovals.php` keeps manual selection, full filtered
  selection, selected totals, and exclusion state in the component.
- The reference view places bulk actions beside the table, distinguishes the
  selected count, offers a follow-up Select all matching affordance, confirms
  rejection, and explains progress/results.
- `BulkActionRunService`, `BulkActionRun`/`BulkActionRunItem`, and queued jobs
  persist runs and item-level completed/skipped/failed state. This is a larger
  architecture that requires new tables and a worker.

## Current Scholar findings

Verified in the current repository:

- `app/Livewire/ReviewQueues/ReviewQueue.php` already owns selection state,
  filter-reset behavior, bounded 25-record Updating/Renewal approval, skip
  auditing, and bulk rejection.
- Updating and Renewal views already expose page selection, filtered selection,
  confirmation, loading feedback, continuation, and partial results, but their
  presentation can be closer to the reference’s explicit selection-scope
  messaging.
- The existing filtered bulk approval path counts and scans the pending query,
  then checks readiness per item. It does not consistently apply a non-`all`
  readiness filter to the filtered batch candidate set and remaining count.
- `ScholarshipReviewService` remains authoritative for Updating/Renewal locking,
  snapshots, live compliance, audit, notifications, and Renewal voucher
  issuance. Renewal also has queue-specific pending-document auto-verification.
- Existing project documentation explicitly rejects a new queue-worker batch
  architecture and migrations for this workflow.
- Existing non-review bulk surfaces were verified in Academic Terms,
  Administrators, Departments, Permissions, Roles, Teams, User Access, managed
  role users, Scholars, Vouchers, Attendance Logs, and Devotion. Their current
  actions are deletion, status change, export, void, or approval/rejection;
  these actions remain unchanged.
- Fellowship/Caregroup selection fields are assignment forms, not row-level bulk
  actions, so they remain outside this presentation change.

## Decisions

1. Reuse the current synchronous cursor/batch mechanism rather than adding
   durable run/history tables, jobs, or retry infrastructure.
2. Keep Updating/Renewal approval routed through the existing service paths.
3. Improve the selection/progress presentation for every existing bulk-action
   surface; do not broaden approval, deletion, export, void, or assignment
   capabilities beyond actions already implemented by each module.
4. Keep the current one-record backend behavior where existing tests and
   services support it, but copy the reference’s minimum-two presentation rule:
   the Bulk action dropdown is hidden for zero or one selected record, and one
   selection receives a plain-language reminder.
5. Keep the server-side pending query and final service validation authoritative;
   checkbox state never grants permission or bypasses scope.

## Risks and mitigations

| Risk | Mitigation |
|---|---|
| A record changes after selection | Requery the current pending scope per batch and report missing/finalized records as skipped. |
| A readiness filter is only visual | Apply the active readiness filter to selection totals, batch candidates, and remaining counts; cover it with a focused test. |
| Existing specialized flow regresses | Keep the readiness branch and existing service calls intact; run current scholarship bulk tests. |
| Reference history/progress is expected literally | Document that persistent history/retry is intentionally out of scope because it requires schema and worker changes. |
