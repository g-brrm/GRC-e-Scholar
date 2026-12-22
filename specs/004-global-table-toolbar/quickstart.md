# Quickstart: Global Reference Table Toolbar

1. Run `php artisan view:cache`.
2. Run the focused presentation test:
   `php artisan test --compact tests/Feature/AdminTablePresentationTest.php`.
3. Run affected UI/access suites for Roles, Permissions, Administrators,
   Departments, Attendance Logs, and managed users.
4. Run `npm run build` and `git diff --check`.
5. In an authenticated browser, open Roles and Permissions, select two rows,
   and verify the bulk dropdown appears inside the table panel; select one row
   and verify only the reminder state appears.
