# Quickstart: Paperless Scholarship Workflows

This is the validation guide for the four implementation phases. Do not use destructive database commands. Schema changes are additive and use the normal `php artisan migrate` path.

## Prerequisites

- PHP 8.3+, project dependencies already installed, and the configured test database.
- Run new feature migrations with `php artisan migrate` only after the relevant phase is approved.
- Use the normal project role fixtures for Super Admin, positioned `scholar_head`, positioned `assistant`, unpositioned admin, student, and unrelated roles.
- For private-document scenarios, bind the existing filesystem test adapter and use test files; do not touch real student files.

## Phase 1: events, notifications, tracker, digest

1. Trigger updating approval/rejection, renewal approval/rejection, renewal-document rejection, duty assignment, and voucher issue/redeem/void.
2. Confirm each committed event creates exactly one database notification for the intended student; roll back a transaction and confirm it creates none.
3. Open the student application hub and compare each tracker step with the stored application/document/voucher states.
4. Run `php artisan scholarship:review-digest` and verify its four counts, including the three-day cutoff and `submitted_at`/`created_at` fallback used by Reports.
5. Run the focused notification, digest, and application-hub Pest tests.

## Phase 2: updating

1. Submit an incomplete application and verify each missing requirement and destination link.
2. Submit a ready application with status `submitted`; confirm Quick Approve appears and server-side readiness is checked.
3. Select ready records in the current filter, confirm the count, and process in batches of at most 25. Change readiness between preview and action and confirm the changed item is skipped.
4. Reject with a preset and with free text; verify a reason is required. Resubmit a rejected application while its cycle remains open and inspect both numbered attempts.
5. Verify auto-approval is off by default, only operates for a fully compliant updating submission when enabled, and records a system actor. Verify renewal never auto-approves.
6. Test reasoned reopen/reversal as Super Admin, positioned head, and positioned assistant; verify unpositioned admin and unrelated roles are denied server-side.
7. Run the focused updating, permission, audit, and notification Pest tests.

## Phase 3: renewal (requires separate approval before its migrations or bridge)

1. In tests, seed a valid active-term grade slip and an applicable prior-term COR; start renewal and confirm their file references are attached.
2. Exercise the legacy local-file bridge through the test private-storage adapter. Verify original files/paths remain intact and missing files are not reused.
3. Reject one document with a reason, replace only that type, resubmit the same request, and verify both document versions and request attempts remain visible.
4. Verify manual approval, chunked revalidation, waiting/overdue filters, and renewal reversal behavior with issued and redeemed voucher states.

## Phase 4: voucher

1. After deployment, run `php artisan migrate`, then `php artisan scholarship:vouchers:backfill` with the production `APP_KEY` configured. The backfill is idempotent and copies existing encrypted codes and lifecycle state into the additive issue ledger while recording an audit entry.
2. Open Student Vouchers on a narrow viewport and confirm the active voucher is presented as a QR without printing.
3. Search/scan using camera, typed input, and scanner input. Confirm the scholar, user code, term, and status appear before redemption.
4. Verify a single confirmation redeems a valid voucher; already redeemed, void, expired, and unknown codes show clear outcomes.
5. Void and reissue with a reason; confirm a new code/reference is created and the old voucher remains void in history.
6. Run `php artisan scholarship:vouchers:expire` against issued vouchers past expiry and confirm status and required audit entry.
7. Ensure Laravel’s scheduler cron runs daily. Camera scanning also requires HTTPS and access to the existing `html5-qrcode@2.3.8` CDN; typed and scanner input remain available if camera access is unavailable.
8. Run the focused voucher, permission, audit, QR, and expiry-command Pest tests.

## Final verification per phase

Run `./vendor/bin/pest` and `./vendor/bin/pint` after each phase. Stop on either failure. Commit only that phase’s changes after both pass, staging task-owned hunks/files explicitly so existing worktree changes are not included.

The scheduled digest and expiry command require Laravel’s scheduler cron in the deployment environment. The event listeners in this design write database notifications synchronously after commit and do not require a queue worker; unrelated queued jobs still need the project’s configured worker.
