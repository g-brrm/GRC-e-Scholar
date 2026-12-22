# Quickstart: Updating Review Modal Alignment

## Prerequisites

- Project dependencies are installed.
- The test database is available to Laravel/Pest.
- The repository is at the feature implementation state.

## Automated validation

Run the focused workspace tests:

```bash
php artisan test --compact tests/Feature/ScholarshipReviewWorkspaceTest.php
```

Expected result: the Updating evidence behavior and modal layout assertions
pass, and the existing Renewal evidence assertions remain green.

Run the relevant Renewal regression tests:

```bash
php artisan test --compact tests/Feature/RenewalApprovalQuickWorkflowTest.php
```

Expected result: Renewal approval, rejection, document preview, and modal layout
tests pass unchanged.

Validate the rendered views and formatting:

```bash
php artisan view:cache
./vendor/bin/pint --test tests/Feature/ScholarshipReviewWorkspaceTest.php
git diff --check
```

Expected result: Blade views compile, Pint reports no formatting violations, and
the diff has no whitespace errors.

## Manual acceptance checks

1. Open a pending Updating application at a wide viewport. Confirm the compact
   header, readiness state, current evidence list, collapsed snapshot, focused
   Updating context panel, and decision footer fit in one modal frame.
2. Expand Submitted snapshot and confirm the captured values are readable and
   unchanged.
3. Open an incomplete Updating application. Confirm blockers are collapsed by
   default and Approve remains unavailable.
4. Use Reject with and without a reason; confirm the existing validation and
   action result.
5. Repeat at a narrow viewport and confirm no accidental horizontal scroll and
   that Return to queue remains reachable.
