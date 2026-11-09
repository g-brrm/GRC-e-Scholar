# Scholarship operations simplification implementation plan

## Tasks

- [x] Add role-specific flat operational navigation while retaining the Super Admin tree and all protected routes.
- [x] Add read-time readiness categorization and human-readable blocking reasons to Updating/Renewal queues and actionable dashboard counts.
- [x] Add server-revalidated individual/page/all-filtered bulk approval for Updating and authorized final Renewal approval.
- [x] Add the minimum contextual links/labels needed to make Scholars, Gratis Duty, Attendance, Requirements, Applications, and Vouchers discoverable without duplicating pages.
- [x] Add focused regression/security tests, run formatting and visible builds, and perform the browser smoke pass on desktop/mobile layouts.
- [x] Synchronize GOAL.md, SDD.md, and HANDOFFS.md with verified behavior, limits, and any deferred policy decisions.

## Guardrails

Preserve dirty worktree changes and deleted files. Do not reset or clean the repository. Do not change compliance defaults, published snapshots, attendance semantics, private document authorization, or voucher issuance policy. Do not add production memory requirements or claim live external integrations without credentials.

## Verification gate

Each implementation slice must have focused Pest coverage before the next slice. Final verification includes the relevant full test command under the configured test memory limit, Pint, `composer run visible`, Vite output, Composer/npm audit checks, route/permission tests, and browser-control checks where the local isolated UAT server is available.

## Completion notes

- The Voucher landing page is intentionally read-only; void/reissue controls remain deferred until the scholarship office confirms policy.
- Full Pest passed 325 tests / 2,041 assertions under both test-only 256M and 128M on isolated PHP 8.4.27. The earlier zipstream-php memory failure was not reproducible on the current compatible runtime/tree.
- Browser checks used synthetic records and a CSS-simulated mobile viewport. Live Google Drive OAuth, physical camera hardware, production deployment, backup/restore, and all-role physical-device acceptance remain staging work.
