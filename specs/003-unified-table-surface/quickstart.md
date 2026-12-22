# Quickstart: Unified Reference-Style Table Surface

## Scope check

1. Confirm shared table coverage:

   ```bash
   rg -n "admin-table-panel|data-responsive-table" resources/views/livewire resources/views/pages
   ```

2. Confirm uncovered candidates have the shared hook after implementation:

   ```bash
   rg -n "admin-table-panel|data-responsive-table" \
     resources/views/livewire/teams.blade.php \
     resources/views/livewire/attendance-review-table.blade.php \
     resources/views/portal/partials/attendance-log-table.blade.php \
     resources/views/pages/super-admin/academic-year-semester.blade.php \
     resources/views/pages/super-admin/placeholder.blade.php
   ```

## Automated verification

Run from the repository root:

```bash
php artisan test --compact tests/Feature/AdminTablePresentationTest.php
php artisan view:cache
npm run build
git diff --check
```

Run the relevant existing regression coverage when the shared CSS or wrappers
change:

```bash
php artisan test --compact \
  tests/Feature/ScholarUiBlueprintTest.php \
  tests/Feature/ScholarshipReviewWorkspaceTest.php \
  tests/Feature/SuperAdminModuleRenderTest.php
```

If a named test file is not present in the checkout, run the closest existing
presentation/render test and report the missing file rather than inventing a
result.

## Manual UI check

1. Open Scholars, Academic Terms, Administrators, Departments, User Access,
   Updating/Renewal queues, Attendance Logs, and both legacy Super Admin table
   pages in the dark theme.
2. Verify the table card is dark, the header row is visibly separated, every
   body row has a clear divider, and the final action column is aligned.
3. Select zero, one, and two rows on a bulk-enabled module; confirm the existing
   toolbar threshold and action permissions remain unchanged.
4. At a narrow viewport, focus the table region and horizontally scroll it with
   the keyboard; confirm the page itself does not scroll sideways.
5. Switch to light mode and confirm text, dividers, status badges, and controls
   remain readable.
