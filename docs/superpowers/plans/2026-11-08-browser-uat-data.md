# Browser UAT data and acceptance plan

## Tasks

- [x] Create and test the local/testing-gated idempotent UAT seeder.
- [x] Create a separate local MySQL schema, migrate base data, and seed synthetic UAT records.
- [x] Run Assistant desktop/mobile queue and review flows, including validation, correction/rejection, document preview failure, and return-to-queue.
- [x] Run Scholar Head desktop/mobile Renewal approval and voucher flow; verify insufficient evidence remains blocked.
- [x] Inspect keyboard focus, modal states, empty states, filters/search/pagination, overflow, and browser logs.
- [x] Patch only browser-proven UI friction, then run focused/full tests, Pint, visible build, and diff checks.
- [x] Update GOAL.md, SDD.md, and HANDOFFS.md with actual results and remaining staging requirements.

## Constraints

No production writes, no destructive migration against the existing schema, no live Google Drive/OAuth claim, no physical camera claim, and no business-rule changes.

## Completion note

Completed 2026-11-08. Browser UAT used `attendance_grc_browser_uat` with `APP_ENV=testing` and synthetic records only. The final available-CLI run passed 312 tests / 2,011 assertions under the existing test-only 256 MB limit. The browser viewport was simulated through Browser Control; live Drive credentials, physical camera hardware, backup/restore, and production deployment remain unverified.
