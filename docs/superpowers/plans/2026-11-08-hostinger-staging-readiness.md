# Hostinger Staging Readiness Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Make the existing scholarship application fail fast on unsupported hosting, provide a mobile-capable session terminal, and leave an evidence-backed Hostinger staging checklist.

**Architecture:** Preserve the current Laravel 13, Livewire 4, Flux/Tailwind 4, database queue, private document adapter, and existing Gratis terminal. Add only deployment guards, UI wiring, mocked integration coverage, and documentation.

**Tech Stack:** PHP 8.4 target, Laravel 13, Livewire 4, Alpine, Tailwind 4, Pest 4, Composer, Vite, MySQL.

**Spec:** `docs/superpowers/specs/2026-11-08-hostinger-staging-readiness-design.md`

## Global Constraints

- Preserve the exact defaults: 60 Gratis hours, 4 Fellowship attendances, 8 Caregroup attendances, 4 verified Devotion months, and GWA `<= 2.50`.
- Preserve `AttendanceTerminalService` and its Gratis time-in/time-out behavior.
- Do not use public Google Drive permissions or expose Drive links, IDs, tokens, or folders to students.
- Do not assume persistent workers, cron support, credentials, camera hardware, or office policy.
- Do not reset, migrate-fresh, delete, or modify production data.

## Review Focus

- PHP 8.5 plus the locked PhpSpreadsheet `<8.5` requirement: root Composer constraints must fail before deployment.
- Missing `ext-iconv`: staging must require the real extension; the local compatibility shim must not be treated as hosting proof.
- Mobile scanner over HTTP, denied camera permission, no camera, and duplicate scan feedback: session terminal must fall back to manual input and explain the failure.
- Drive token/upload/download failures and replacement cleanup: database evidence must not become verified or point to an uncommitted provider object.
- Shared-hosting queue/scheduler/storage limits: checklist must state the exact manual verification and no persistent-worker assumption.

### Task 1: Deployment contract and environment template

**Files:**
- Modify: `composer.json`
- Modify: `.env.example`
- Test/verify: Composer validation and platform checks

- [ ] Constrain the root PHP requirement to `>=8.3 <8.5` to match the locked PhpSpreadsheet package and document PHP 8.4 as the supported staging target.
- [ ] Remove duplicate environment blocks and add clearly named Drive, secure-cookie, and super-admin secret placeholders without values.
- [ ] Run `composer validate --strict` and record the current local platform failure separately from the supported-PHP target requirement.

### Task 2: Mobile session scanner navigation and UI

**Files:**
- Modify: `app/Services/NavigationService.php`
- Modify: `resources/views/livewire/scholarship-attendance-terminal.blade.php`
- Test: `tests/Feature/ScholarshipSessionAttendanceTest.php` or a focused UI test

- [ ] Add the existing session-terminal route to the navigation for users with `scholarship.attendance.scan`.
- [ ] Add secure-context/camera permission handling, camera selection, scan lock, clear success/error feedback, and manual-input fallback to the existing session terminal.
- [ ] Keep all attendance authorization and persistence in `ScholarshipAttendanceTerminal` and `ScholarshipAttendanceService`.
- [ ] Run focused Livewire/route tests and the frontend build.

### Task 3: Mocked private Drive transport coverage

**Files:**
- Test: `tests/Feature/PrivateRenewalDocumentsTest.php`
- Modify only if a test exposes a concrete bug: `app/Services/GoogleDrivePrivateDocumentStorage.php` or `app/Services/ScholarshipApplicationService.php`

- [ ] Mock token refresh and Drive upload/download/delete calls without printing credentials.
- [ ] Assert failed token/upload/download calls throw and do not mark a document verified.
- [ ] Assert replacement metadata keeps one evidence slot and deletes the prior provider object after the new row commits.
- [ ] Run the focused document tests.

### Task 4: Operational checklist and final verification

**Files:**
- Modify: `GOAL.md`, `SDD.md`, `HANDOFFS.md`

- [ ] Record PHP/extensions/MySQL/HTTPS/public-root/storage/queue/scheduler/build requirements, Drive setup steps, backup/restore commands, and Hostinger-specific manual checks.
- [ ] Separate local evidence, manual configuration, live credential/device checks, and pending Assistant policy decisions.
- [ ] Run focused tests, full test suite at the supported test limit, Pint, `composer run visible`, migration status, and diff checks.
