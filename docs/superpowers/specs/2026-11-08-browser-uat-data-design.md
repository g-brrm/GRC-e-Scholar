# Browser UAT data design

## Decision

Use one explicit, idempotent seeder for browser acceptance testing and run it only against a separate local MySQL schema. Do not extend the existing presentation seeder and do not add a production route or application feature.

## Safety boundary

- The seeder exits unless `APP_ENV` is `local` or `testing`.
- The seeder also requires `BROWSER_UAT_SEED=true`.
- Accounts and records use stable `BROWSER-UAT-*` codes and `browser-uat.local` email addresses.
- The browser server uses a dedicated `attendance_grc_browser_uat` schema, not the existing configured schema.
- Re-running the seeder updates only those stable UAT records and does not delete or reset any records.

## Scenarios

Seed separate synthetic scholars for complete Updating evidence, incomplete Gratis hours, pending Fellowship/Caregroup verification, missing Devotion verification, pending/rejected Renewal documents, and an eligible Renewal request. Use existing rule, compliance, document, review, audit, and voucher services/models where possible.

## Verification

The seeder has a focused Pest test for environment gating, stable accounts, scenario records, and idempotency. Browser checks use the real login, Flux pages, Livewire actions, protected document endpoint, and local server on the isolated schema.
