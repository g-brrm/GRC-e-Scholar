# Quickstart: Reference-Style Scholarship Bulk Actions

## Implementation checks

Run from `/home/trinity/Projects/GRC-e-Scholar`:

```bash
php artisan test --compact tests/Feature/ScholarshipBulkApprovalTest.php tests/Feature/RenewalApprovalQuickWorkflowTest.php tests/Feature/SuperAdminBulkActionsTest.php
php artisan test --compact tests/Feature/ScholarshipReviewWorkspaceTest.php tests/Feature/ScholarshipRolesAccessTest.php
php artisan view:cache
./vendor/bin/pint --test
git diff --check
npm run build
```

If a focused test exposes a pre-existing environment issue, capture the exact
failure and continue with static checks; do not reset unrelated worktree edits.

## Manual acceptance path

1. Open any in-scope module with row selection and confirm that zero selected
   rows show no Bulk action dropdown.
2. Select one row and confirm the module asks for one more record instead of
   showing bulk actions.
3. Select two or more rows and confirm one Bulk action dropdown shows only that
   module’s existing actions plus Deselect all.
4. In Updating or pending Renewal, select the ready rows on the current page
   and confirm the selection-scope message and Select all matching affordance.
5. Select all matching records, process one batch, and confirm the processed and
   remaining counts plus the Continue action.
6. Change search or readiness before continuing and confirm selection state is
   cleared.
7. Repeat with a mixed ready/incomplete result and confirm skip reasons are
   visible while eligible records continue.
8. Repeat the approval flow in the pending Renewal view and confirm history view
   has no bulk approval controls.

## Out of scope for this feature

- No `bulk_action_runs` tables or migrations.
- No queued jobs, retry history, or queue-worker requirement.
- No changes to individual review rules, role assignments, routes, or other
  module actions.
- No new bulk behavior for Fellowship/Caregroup assignment checkboxes.
