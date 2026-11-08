# Hostinger Staging Readiness Design

## Intent

Prepare the existing Laravel/Livewire scholarship application for a safe Hostinger-like staging validation without redesigning working scholarship workflows or touching production data.

## Goals

- Fail fast when the locked dependency set is run on an unsupported PHP version.
- Make the existing environment template unambiguous and document production-only secrets and HTTPS settings.
- Make the session-based Caregroup/Fellowship terminal usable on mobile browsers with camera permission and secure-context feedback, while preserving the Gratis terminal unchanged.
- Verify the private-document adapter through HTTP mocks, including token refresh, upload failure, download, deletion, and replacement cleanup.
- Record exact local evidence and external staging/office blockers in the existing project documents.

## Non-goals

- No dependency upgrade, hosting deployment, production database operation, real student-document handling, or live Google credential creation.
- No new eligibility thresholds, approval rules, retention policy, queue worker assumption, or scheduler behavior.
- No replacement of `AttendanceTerminalService` or its Gratis time-in/time-out path.

## Approaches considered

1. Documentation-only readiness: smallest diff, but it would leave the session terminal manual-only and would not test the Drive transport boundary.
2. Additive readiness hardening (selected): narrow the supported PHP range, normalize the environment template, add camera/navigation to the existing session terminal, add mocked transport tests, and update the operational handoff. This directly addresses observed blockers without changing business state.
3. Hosting-specific deployment automation: would require verified Hostinger plan, SSH, cron, database, and credential assumptions that are unavailable; rejected until staging access exists.

## Design

Use the existing class-based Livewire components, Tailwind/Alpine patterns, `PrivateDocumentStorage` contract, Pest feature tests, and current migration/configuration conventions. The session terminal will resolve the same QR payload through `ScholarshipAttendanceService`; camera code only supplies the existing `qrPayload` field and does not write Gratis records. Hostinger deployment remains a documented, manual, reversible process until a staging account is supplied.

