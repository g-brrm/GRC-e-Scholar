# HANDOFFS.md — Project State, Decisions & Next Actions

**Status:** Working engineering handoff — update after each implementation slice
**Date:** 2026-11-07  
**Revision:** v0.3 — private Google Drive Renewal evidence and assigned Employee duty scheduling
**Documents:** `GOAL.md` → intent; `SDD.md` → proposed contracts/design; `HANDOFFS.md` → current work state and explicit blockers

## H-01 — Current snapshot

- **Project exists:** Laravel + Flux UI scholarship attendance system.
- **Working feature to preserve:** scholar QR-based gratis duty employee scanning and hour tracking; target is 60 hours per semester.
- **Requested expansion:** three mobile scanner contexts (gratis, caregroup, fellowship), student requirements dashboard, Midterm and Finals Updating, semester Renewal, grades, devotion verification, Assistant/Head approvals, unique voucher.
- **Student-confirmed cycle schedules:** Assistant and Head set the dates; every Updating cycle has a **one-week submission period**; Renewal is scheduled alongside school enrollment and **not necessarily one week**.
- **Student-confirmed checklists:** Updating = gratis + fellowship + caregroup + devotion. Renewal = old COR + gratis + fellowship + caregroup + gradeslip. **Devotion is not on the stated Renewal checklist.**
- **Known constraint:** low-cost Hostinger hosting; keep only temporary upload handling on Hostinger, with private Renewal document copies in office-controlled Google Drive.
- **Grades issue:** there is **no student portal**. Students submit a Gradeslip to private Drive via Laravel and optionally encode subject grades; Assistant/Head verify the document against an office-approved authenticity process. Old COR is also privately uploaded for Renewal. No routine attendance uploads.
- **Repository inspection:** completed before implementation. Existing Gratis scanner/service and compliance data paths are preserved; current user-owned dirty changes were not reset or discarded.
- **Partial work already present:** global rule-set migration/model, renewal rule-set link, dashboard/document hardening, and focused tests exist in the dirty worktree and require reconciliation into the semester/purpose/version architecture.
- **Baseline evidence:** focused scholarship/attendance tests passed (16 tests, 102 assertions). The full suite stopped on `zipstream-php` memory exhaustion at the PHP 128 MB limit; isolate that test/environment path before changing production memory settings.
- **Current engineering status:** the staged additive design is approved for execution. New work proceeds in dependency order with focused red/green tests and no destructive migrations.

## H-02 — Decision register

| ID | Status | Decision / proposed default | Approver / source to confirm |
| --- | --- | --- | --- |
| D-01 | KNOWN | Keep current gratis attendance flow unchanged | Project owner / regression evidence |
| D-02 | KNOWN | Laravel + Flux UI; smartphones are terminals | Project owner |
| D-03 | KNOWN | QR identity reused across attendance contexts | Project owner; security details via repo inspection |
| D-04 | KNOWN | 60 gratis duty hours per semester is the expected target | Project owner; validate official policy/exemptions |
| D-05 | KNOWN | Updating occurs twice (Midterm and Finals), renewal every semester | Project owner |
| D-18 | KNOWN | Assistant and Head set cycle dates; each Updating window is 1 week | Project owner; calendar-time interpretation to confirm |
| D-19 | KNOWN | Renewal scheduled alongside enrollment, with office-set dates; no one-week rule for Renewal | Project owner; enrollment calendar relationship to confirm |
| D-20 | KNOWN | Updating checklist = gratis, fellowship, caregroup, devotion | Project owner; thresholds to confirm with Assistant |
| D-21 | KNOWN | Renewal checklist = old COR, gratis, fellowship, caregroup, gradeslip; devotion NOT currently listed | Project owner; official administrative checklist to confirm |
| D-22 | SUPERSEDED | Previous default was in-person verification with no uploads; superseded by private Drive evidence intent below | Project owner |
| D-24 | KNOWN | Student uploads private Old COR and Gradeslip via Laravel Renewal UI; other students cannot browse them or the office Drive | Project owner; staff visibility explicitly authorized |
| D-25 | PROPOSED | Office-controlled OAuth Drive/Workspace Shared Drive, restricted ACL, Laravel authenticated proxy; no public links | Developer + office Drive owner / IT |
| D-26 | KNOWN | Employee is assigned scanner/scheduler account (not a QR-bearing scholar); Head/Assistant assign department | Project owner |
| D-27 | PROPOSED | Employee manages scholar duty shifts in own department, Head/Assistant have overall monitoring; no scheduled time credited without gratis scans | Head/Assistant; publish/override policy TBD |
| D-23 | TBD | 7-calendar-day open/close hours, late filing, post-deadline review, cycle publish rights | Assistant/Head |
| D-06 | PROPOSED | Shared requirement rules, different progress vs completion thresholds | Scholar Head / Assistant |
| D-07 | PROPOSED | Assistant routine updating approval; Head exception/final renewal approval | Scholar Head / Assistant |
| D-08 | PROPOSED | Scholar-encoded grades; verify in person from official document / authorized registrar record | Scholar Assistant, Registrar/Head |
| D-09 | REVISED | No uploads for attendance/devotion/progress; **Renewal Old COR & Gradeslip** use private file uploads | Scholarship office retention/privacy policy |
| D-10 | PROPOSED | Cell Leader verifies devotion dates/counts digitally | Cell Leader / Assistant |
| D-11 | PROPOSED | Fellowship scanner assigned by Pastor, scoped by session/group | Pastor / Head |
| D-12 | PROPOSED | Voucher issued atomically on final renewal approval | Assistant / Head; enrollment office |
| D-13 | TBD | Exact grades/GWA/fail/INC/DRP policy | Assistant / Head / Registrar |
| D-14 | TBD | Actual fellowship/caregroup/devotion thresholds and makeups | Assistant / Pastor / Cell Leader |
| D-15 | TBD | Voucher use, value, format, expiry, redemption and cancellation | Head / enrollment office |
| D-16 | TBD | Hostinger plan capability, data retention/backup constraints | Developer / host / school |
| D-17 | OUT OF COMMITTED SCOPE | Violations, faction quota penalties, community service | Include only if stakeholder confirms |

## H-03 — Stakeholder questions for Scholar Assistant (focus: ADMIN operations)

The developer is also a scholar and already knows most student-side requirements. Use this meeting to learn **what Assistant/Head actually do after students submit** rather than re-asking basic student workflow.

1. We already know Updating lasts one week and requires gratis, fellowship, caregroup and devotion. **Does the window mean seven full calendar dates and what precise opening/closing times apply?** Walk through the Assistant-side review and signoff.
2. Is Finals Updating administratively the same as Midterm Updating? What minimum thresholds, late rules and exception authority differ?
3. We know Renewal is scheduled with enrollment and requires old COR, gratis, fellowship, caregroup and gradeslip. **Does its application window match enrollment exactly and what is the Assistant/Head verification-to-voucher flow?**
4. Can Assistant independently approve updating? Can Assistant approve renewal, or must Head finalize? What exceptions require Head?
5. What is the accepted official **gradeslip**, what term does it cover, and how will Assistant/Head authenticate a student-uploaded image/PDF without a portal?
6. Does the office need every subject/units/grade or only GWA? How are INC, dropped, failed/retaken subjects, and absent grades handled?
7. Can Registrar provide a roster/CSV officially, or must each student present a grade report individually? Who is allowed to access that source?
8. How does the office check devotion: entries by day, weekly count, or notebook signature? Can Cell Leader enter a verified count/date directly? Who substitutes if absent?
9. Which fellowship/caregroup absences are excused, and do makeup events count? Who can correct errors?
10. What fields and controls must appear on the voucher? Who checks or redeems it, and can it be reused, reissued or voided?
11. For **old COR** (which academic term?) and **gradeslip** (which term?), what file formats/size limit, retention period, replacement policy, and access restrictions must we apply in the office-owned private Drive?
12. Show us an anonymized real student file plus the master list/approval worksheet used by Assistant. Which three actions waste the most time? Also: can Employee publish duty schedules directly, and what happens to unscheduled scans?

**Artifacts to request (redact names/IDs/grades):** blank updating form, blank renewal checklist, sample old COR (redacted), sample gradeslip (redacted), devotion verification format, attendance sheet, voucher sample, enrollment calendar, admin master tracking sheet, permission/approval policy.

## H-04 — What to do after Assistant interview

1. Log each answer with date, person/role, evidence, and decision ID above.
2. Change `PROPOSED` → `CONFIRMED` only after a responsible approver agrees. Record conflict between Assistant's practice and official policy instead of silently choosing one.
3. Confirm the known checklists/window rules against official office practice; update the SDD threshold/grade-document tables, calendar cutoffs, approval authority and vouchers. Keep uncertain behaviors configurable or blocked.
4. Confirm privacy/retention with scholarship office, and select office-controlled Google Drive account or supported institutional Shared Drive. Explicitly approve uploaded file formats, quotas, reviewer access, document validity, credential ownership, retention/deletion and offline fallback.
5. Obtain a safe staging dataset or anonymized examples; do not copy real identifiable grades into AI chats or test fixtures.
6. Inspect the actual Laravel repository, map existing schema/QR/roles, then produce a **migration impact report** before coding.
7. Prioritize a vertical slice: existing gratis progress adapter → semester rules → grade verification → renewal queue → voucher.

## H-05 — Implementation handoff: first engineering task

**Task title:** Repository discovery and non-breaking extension plan

**Input:** Existing Laravel repository, environment documentation (without secrets), these 3 Markdown files.

**Required output:**
- `CURRENT_ARCHITECTURE.md`: routes, models, migrations, auth/roles, QR resolver, gratis time calculations, relevant tests, host assumptions.
- `INTEGRATION_PLAN.md`: exact reused classes/tables, proposed additive migrations, permission map, deployment/rollback plan, unresolved risks.
- Baseline `php artisan test` outcome and known broken tests (actual command output summarized).
- Precise list of files proposed for Phase 1; **do not implement Phase 1 until compatibility and confirmed policy decisions are clear**.

**Constraints:** No refactor of working gratis scanner, no destructive migrations, no invented grade rules, no unverified assertions that a build passes.

### Copy/paste prompt for coding agent

```text
You are extending an EXISTING Laravel + Flux UI scholarship QR attendance system.
Read GOAL.md, SDD.md, HANDOFFS.md first. These are draft specs: follow KNOWN requirements; list PROPOSED/TBD decisions explicitly.

Do NOT replace, rename, or rewrite the existing working gratis attendance scanner, QR identity, time-in/time-out process, or hour calculation.

FIRST inspect the repository: routes, auth, role/permission handling, migrations, models, Livewire/Flux components, QR resolution, scanner authorization, student dashboard, scheduler, tests, and deployment assumptions. Run the existing test suite if possible and report actual results.

Produce CURRENT_ARCHITECTURE.md and INTEGRATION_PLAN.md with exact file paths, existing interfaces, minimal additive schema changes, authorization boundaries, risk register, and rollback strategy. Distinguish verified repository facts from assumptions.

DO NOT implement new workflows until the Scholar Assistant confirms the pending policies and I approve the first vertical slice. Do not fabricate tests, successful builds, or migration results.
```

## H-06 — After discovery: proposed incremental implementation tickets

| Ticket | Deliverable | Depends on | Key acceptance |
| --- | --- | --- | --- |
| P0-01 | Schema + QR + role inventory; working gratis regression baseline | Repository access | Existing behavior documented and testable |
| P1-01 | Semester/cycle tables and publishing rules | Policy decisions | 7-day Updating window and Enrollment-linked Renewal dates, server-side gating |
| P1-03 | Renewal Old COR and Gradeslip private Drive upload + verification ledger | Drive credentials, acceptable evidence, retention policy | Student sees own file only; Assistant/Head authorize review; no public Drive sharing |
| P1-04 | Employee department duty scheduling | Existing dept schema, publish authority | Scoped weekly calendar/roster; no credited scheduled hours |
| P1-02 | `GratisProgressAdapter` | Existing attendance discovery | Totals exactly match legacy screen |
| P2-01 | Grade submissions/items + revisions | Grade field/policy confirmation | One student only edits own draft |
| P2-02 | Official-source grade verification queue + audit | Official-source authorization | Unverified grades never automatically pass |
| P3-01 | Application eligibility snapshot + transitions | Requirements sign-off | Correct 4-item Updating versus 5-item Renewal checklists |
| P3-02 | Assistant/Head queue, approvals, exceptions | Role-authority sign-off | Scoped approvals with audit |
| P4-01 | New session-based caregroup/fellowship scanning | Assignment rules | No duplicate scans; scoped scanner |
| P4-02 | Devotion verification | Definition of a devotion entry | No duplicate credits |
| P5-01 | Voucher issuance, validate/redeem/void | Voucher business rules | One active voucher, concurrency safe |
| P6-01 | Production hardening/staging/rollback | Above modules | End-to-end + existing gratis regression pass |

Tickets are **not claims that code has been delivered**. Prioritize by confirmed office needs after discovery.

## H-07 — Definition of evidence for each coding handoff

Every subsequent engineering handoff must include:

1. What requirement and decision IDs were implemented (e.g. D-08, T-06).
2. Exact files added/changed and migration implications.
3. UI/route/service call flow; who can call it and which record scopes apply.
4. Tests run and exact outcomes (pass/fail/not run); screenshot/recording only if needed, not unnecessary student records.
5. Database safety, rollback steps, and remaining known limitations.
6. Open questions, risks and next ticket.

Do not label a module “production-ready” based only on generated code or a successful syntax check.

## H-08 — Decision notes / interview log template

```text
Date:
Stakeholder + role:
Decision ID:
Question / scenario:
Answer / demonstrated workflow:
Supporting policy or anonymized example:
Confirmed by (Head / authorized staff):
Impact on SDD (section / field / test):
Follow-up / owner:
```

## H-09 — Current blockers (as of this handoff)

**BLOCKER 1:** Student-side 7-day Updating and Enrollment-linked Renewal schedules/checklists are KNOWN; official admin cutoff hours, late rules, publishing and Head-vs-Assistant approval authority remain unconfirmed.
**BLOCKER 2:** Private Drive uploads for Old COR/Gradeslip now requested; office Drive ownership/OAuth credentials, consent and storage quota, document types/retention, authenticity verification, and grading rules remain unconfirmed.
**BLOCKER 3:** Exact caregroup/fellowship/devotion thresholds and exceptions not yet confirmed.  
**BLOCKER 4:** Voucher business/redemption terms not yet confirmed.  
**BLOCKER 5:** Google Drive API credentials/ownership and live deployment verification are unavailable; implement a testable private-storage boundary and leave live transfer verification explicit.
**BLOCKER 6:** Employee duty-schedule publication, conflict, missed-shift and unscheduled-scan policies remain unconfirmed; scheduled time must never silently become Gratis credit.

## H-12 — Active implementation contract (2026-11-07)

1. Rules are term-, purpose-, and published-version-scoped. Published rows and submitted application snapshots are immutable; new policy means a new version.
2. Updating has separate Midterm and Finals cycles, each exactly seven calendar days in Asia/Manila. Renewal cycles are enrollment-linked and may have arbitrary configured dates.
3. Updating evaluates Gratis/Fellowship/Caregroup/Devotion. Renewal evaluates Old COR/Gratis/Fellowship/Caregroup/Gradeslip. Renewal does not inherit Devotion by accident.
4. Missing policy answers produce `pending_review`/`blocked` states, never automatic approval.
5. Google Drive is accessed through a private adapter and Laravel authorization gateway. Drive IDs, links, folder listings, and tokens never become student-facing authorization.
6. Every slice must record actual focused test output here. UI slices also run the project’s visible-cache/build workflow.

The next effective move is **Assistant interview + read-only repository audit**, then lock Phase 1 scope. Anything else risks rebuilding a flow the office already uses differently.

## H-10 — v0.2 change-impact checklist (2026-11-07)

- [x] Document student's known cycle timing: 7-calendar-day Updating; Renewal during enrollment dates set by Head/Assistant.
- [x] Document separate checklists: Updating `gratis`, `fellowship`, `caregroup`, `devotion`; Renewal `old_cor`, `gratis`, `fellowship`, `caregroup`, `gradeslip`.
- [x] Preserve existing gratis attendance source and refrain from requiring repeated uploads of attendance sheets.
- [ ] Confirm whether 7 calendar dates and midnight cutoff reflect scholarship office practice.
- [ ] Confirm the relationship of renewal dates to official enrollment calendar and who may publish/edit schedules.
- [ ] Confirm policy for verifying/retaining old COR and gradeslip without image uploads.
- [ ] Confirm minimum category thresholds and final approval authority.
- [ ] Run repository audit and tests; no implementation has been performed.

**Implementation warning:** The checked [x] items mean **the specification text has been updated**, not that Laravel code has been implemented or tests passed.


## H-11 — v0.3 change register and private storage handoff

**New user clarification:** Student Renewals accept **Old COR and Gradeslip uploads**, stored in a private scholarship-office Google Drive. Student can see only the files they personally submit; authorized Assistant/Head can review them. Students must never see the Drive's folder listings or other students' files. Do not equate Drive 'restricted' with secure application access: enforce Laravel authorization separately. Original v0.2 no-upload default is superseded for these two requirements.

**New duty scheduling clarification:** Employee is a department-scoped staff scanner/scheduler (no student QR). Head/Assistant assign department access; Employee creates duty shifts for assigned scholars. Head/Assistant monitor schedules across departments. Scheduling does not automatically award hours.

### Technical work ticket: PRIVATE-DRIVE-01 (discovery only until credentials/policies approved)
1. Confirm whether office has institutional Google Workspace Shared Drive or an office-owned Google account available for OAuth 2.0; **do not** deploy a standalone service account as a personal My Drive file owner.
2. Scope the Drive API integration (`drive.file` preferred when suitable); identify account owner, consent configuration and who holds encrypted refresh credentials; verify plan quotas, backup and lifecycle arrangements.
3. Design `renewal_documents` + `document_review_events`, Laravel Policy and `PrivateDocumentStorage` adapter before implementation; align with actual Laravel stack.
4. Protect `upload`, `view`, `download`, `review`, `replace`, `delete` through authentication, per-record ownership/role policies, rate/size limits and audit events. Neither Drive links nor file IDs are user-facing access grants.
5. Test cross-student IDOR, revoked reviewer, incorrect MIME, oversized files, Drive outage, retry/idempotency, document replacement and retention; note Hostinger traffic/temporary upload limits.
6. Keep `GOAL.md`, `SDD.md`, and this handoff as provisional until signed off by Scholarship Head/Assistant. No code/configuration has been deployed.

### Assistant questions added
- Who owns the Google Drive account and who must be able to recover/access the evidence after staff turnover?
- Is the office allowed to retain digital copies of gradeslips/COR? For how long and with what deletion policy?
- Will staff accept uploaded photos as sufficient evidence, or must they compare with a physical issued copy or registrar data?
- Can Employee publish a department duty roster without Head/Assistant review? Are shifts required before scanning, and are swaps/late changes allowed?

### Documents / tests state
Specification draft updated only. No OAuth consent, Drive folder permissions, Laravel route, migrations, policies or tests have been implemented or verified.

## H-13 — Actual implementation handoff (2026-11-07)

The repository now contains the approved staged additive slices. Existing user-owned dirty changes were preserved; no reset, checkout, cleanup, or commit was performed.

The discovery-only status in H-11 is historical and is superseded by this implementation handoff; live Drive credentials and office policy decisions remain pending.

Implemented boundaries:

- Scoped immutable `ScholarshipRuleSet` versions and exact compliance regression coverage.
- `ScholarshipCycle`, Updating, and Renewal submission flows with stored rule/evaluation snapshots.
- Private Renewal Old COR/Gradeslip storage, review, replacement, and Laravel gateway authorization.
- Department employee assignments, duty schedules, QR-backed Caregroup/Fellowship sessions, and Cell Leader Devotion verification.
- Centralized Updating/Renewal review queues with safe pending-review behavior and auditable decisions.
- Unique encrypted voucher lifecycle with issue, idempotent redemption, expiry handling, and voiding.

Verification recorded:

- Focused implementation/security/UI suites passed during the slices; the latest combined implementation run is recorded in the session log and tests.
- Direct full Pest at `256M`: **266 passed, 1,605 assertions**. The default 128 MB one-process run fails only at the cumulative `TeamManagementTest` spreadsheet/`zipstream-php` allocation path; individual spreadsheet tests and all non-spreadsheet tests pass at 128 MB.
- All current migrations ran successfully. `vendor/bin/pint --dirty --format agent` and `composer run visible` completed successfully.
- Fresh review hardening is verified: scoped rule misses fail closed, global settings preserve scoped rows, approval rechecks current evidence against the submitted rule version without mutating the stored snapshot, session scans require current authorized scanners and term enrollment, duty schedules use active department assignments, revoked devotion months can be corrected, and drafts are excluded from approval queues.

Still pending and intentionally not invented: exact Updating thresholds/cutoffs, attendance and devotion exception rules, grade/document authenticity and retention policy, final Assistant/Scholar Head authority, voucher expiry/reissue terms, Drive ownership/OAuth credentials, staging backup-restore, and live camera/hardware checks. Missing policy produces pending review rather than automatic approval.

Next handoff should be an office policy interview followed by live Drive configuration in a non-production environment and a staging end-to-end/backup-restore rehearsal.

## H-14 — Comprehensive integration, security, and staging-readiness handoff (2026-11-08)

### Verified implementation scope

The staged additive slices are integrated and locally testable without replacing the existing Gratis flow:

- Scoped immutable rules, Updating Midterm/Finals periods, enrollment-linked Renewal periods, application snapshots, and pending-review behavior.
- Flux UI for period/rule management, scoped Caregroup/Fellowship session creation and scanner assignment, department duty assignments/schedules, and student planned-shift visibility.
- Existing QR identity across Gratis, Caregroup, and Fellowship boundaries. Caregroup/Fellowship sessions never create `GratisHour` records; planned duty schedules never increase completed Gratis hours.
- Cell Leader devotion verification/correction, centralized Assistant/Head review queues, private Renewal document gateway, and unique voucher issue/redeem/void lifecycle.
- Security hardening for current Renewal evidence, protected document viewing, Livewire re-authorization, secret/password seeding, and migration foreign-key naming compatibility.

### Role and journey evidence

Feature tests cover Super Admin module access, Scholar Head and Assistant workspace permissions, Employee portal and department scope, Cell Leader and Pastor restrictions, Student ownership, attendance/session authorization, document isolation, application review, and voucher lifecycle. The full suite passed 279 tests. Browser verification was performed against the live local Flux UI as an authenticated Scholarship Assistant and confirmed:

1. `/admin/scholarship-periods` renders the period/rule screen and opens the publish modal with Midterm, Finals, Renewal, scoped term, and default requirement fields.
2. `/duty-schedules` renders assignments and planned shifts and states that schedules do not credit Gratis hours; its create modal opens.
3. `/admin/scholarship-attendance-sessions` renders after the role permission seed is refreshed and opens the Caregroup/Fellowship session modal with term, schedule, date, and opening/closing fields.

The browser check was not a substitute for physical camera, HTTPS/mobile, OAuth, or every role's authenticated visual pass. A pre-seed 403 for the Assistant session page was caused by stale local role permissions; rerunning the idempotent permission seeder corrected it and the page rendered.

### Test and build record

| Check | Result |
| --- | --- |
| UI slice tests | 8 passed / 25 assertions |
| Security and workflow slice | 43 passed / 298 assertions |
| Dashboard/application slice | 25 passed / 125 assertions |
| Role/security regression slice | 29 passed / 250 assertions |
| Full Pest, test-only `256M` | 279 passed / 1,663 assertions / 93.71s on final rerun |
| Full Pest, default `128M` | Fails in cumulative `zipstream-php` spreadsheet allocation at `File.php:334` |
| Isolated spreadsheet tests at `128M` | 24 passed / 125 assertions |
| Pint | Passed with `vendor/bin/pint --dirty --format agent` |
| Visible frontend workflow | Passed: `composer run visible`, including Vite build |
| Local migrations | All current migrations reported `Ran`; no `migrate:fresh` was executed |

The 128 MB failure is treated as test-process/environment pressure, not an application regression, because the isolated spreadsheet tests pass at that limit and the 256 MB full run passes. Production memory remains unchanged.

### Staging backup and restoration procedure

This procedure is prepared but was not executed: the current environment has no staging credentials and no `mysql`/`mysqldump` binary. No production data was touched.

1. Provision an isolated staging database and private backup directory. Confirm the target host/database independently; never point a restore command at production.
2. Record the application release, migration status, database engine/version, row counts for critical scholarship tables, and document-provider configuration without logging secrets.
3. Create an encrypted/off-host logical backup using the staging credentials, for example:
   `mysqldump --single-transaction --routines --triggers --set-gtid-purged=OFF --no-tablespaces "$STAGING_DB" | gzip > "staging-YYYYMMDD-HHMM.sql.gz"`
4. Restore only into a new isolated database, for example:
   `gunzip -c "staging-YYYYMMDD-HHMM.sql.gz" | mysql "$STAGING_DB_RESTORE"`
5. Point a staging copy at the restored database, run `php artisan migrate:status` and `php artisan migrate --force`, then run focused tests and an end-to-end Updating -> Renewal -> voucher verification cycle. Compare critical row counts and sample approved rule/evaluation snapshots before and after restore.
6. Verify queue/cache/cron behavior, private document credentials, Drive ACLs, protected document routes, and role access before accepting the restored environment.
7. Roll back by restoring the last known-good backup into a new database and switching the staging endpoint. Do not use destructive `down`, `fresh`, or broad delete operations as a production rollback.

The legacy rule-scope safety migration was changed to avoid nulling existing scope data during deployment. Because this local database had already recorded the migration before that patch, any staging rollout must inspect legacy rows and applications and have the scholarship office reconcile requests without historical evaluation snapshots; do not infer or fabricate their old compliance result.

### Release blockers and next owner

Do not label the system production-ready until the scholarship office confirms Updating thresholds/cutoffs, attendance/devotion exceptions, grades/document authenticity and retention, Assistant-versus-Head approval authority, voucher expiry/reissue, and schedule publication rules. Infrastructure owners must supply staging database backup access, Google Drive OAuth/service credentials and restricted-folder ownership, HTTPS/mobile camera validation, and a successful restore rehearsal. The application is functionally integrated locally, but these are genuine external release gates.

## H-15 — Hostinger-style staging readiness and final integration evidence (2026-11-08)

This handoff supersedes earlier test counts while retaining their historical context. No production database, credentials, destructive migration, reset, cleanup, or commit was performed. The dirty `packages/blaze` submodule and existing user work remain preserved.

### Corrections verified in this pass

- `GoogleDrivePrivateDocumentStorage` now sends Drive-compliant `multipart/related` uploads for files up to 5 MB and starts a resumable upload for larger files (the Renewal service currently caps files at 20 MB). It refreshes OAuth access tokens, fails closed on token/upload errors, and returns private/no-store document responses.
- Livewire’s global temporary file rule now includes `pdf`, so the existing student Old COR/Gradeslip controls can reach the existing validated private-document service.
- `.env.example` is deduplicated and secret-free. It documents `LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK=local`, `SUPER_ADMIN_PASSWORD`, restricted Drive placeholders, and `BLAZE_ENABLED=false`.
- All requested roles have automated dashboard redirect/render/navigation coverage: Super Admin, Scholar Head, Scholarship Assistant, Employee, Cell Leader, Pastor, and Student.

### Actual verification record

| Check | Result |
| --- | --- |
| Integrated rules/compliance/workflow/security/UI matrix | 80 passed / 482 assertions |
| Private Renewal, Drive mock, PDF upload, and document boundary tests | 8 passed / 30 assertions |
| Role-dashboard matrix addition | 1 passed / 28 assertions |
| Full direct Pest with test-only `256M` | 285 passed / 1,724 assertions / 93.48s on final tree |
| Full direct Pest at `128M` | Fails at `vendor/maennchen/zipstream-php/src/File.php:334` with 134,217,728-byte limit |
| Isolated spreadsheet tests at `128M` | Team/managed-role suites: 24 passed / 125 assertions |
| `composer validate --strict` | Passed |
| `composer check-platform-reqs --no-dev` | Fails locally: PHP 8.5.11 vs locked PhpSpreadsheet `<8.5`; missing `ext-iconv` |
| `composer audit --locked --no-dev` | Fails: 55 advisories / 15 packages, including one critical Laravel advisory |
| `vendor/bin/pint --dirty --format agent` | Passed; ordered test imports fixed |
| `composer run visible` | Passed: Laravel cache/view clear and Vite production build |

The 128 MB failure is test-process pressure, not evidence that production needs a higher memory limit. The staging target must use the lock-compatible PHP 8.4 runtime and should run CI tests with an explicitly documented test memory profile.

### Hostinger-style staging checklist

1. Provision an isolated MySQL database and a PHP 8.4.x site. In hPanel/PHP Info, confirm `ext-iconv`, `pdo_mysql`, XML/DOM, fileinfo, mbstring, cURL, GD, ZIP, and all lock-file requirements. Run `composer check-platform-reqs --no-dev` on the target.
2. Point the web root to Laravel `public/`, not the repository root. Deploy with `composer install --no-dev --prefer-dist --optimize-autoloader`, `npm ci`, and `npm run build`; do not run the `composer setup` script because it runs migrations automatically.
3. Use protected staging secrets: `APP_ENV=staging`, `APP_DEBUG=false`, unique `APP_KEY`, HTTPS `APP_URL`, `APP_DISPLAY_TIMEZONE=Asia/Manila`, MySQL `DB_*`, database-backed session/cache/queue, `SESSION_SECURE_COOKIE=true`, and a secret-panel-only `SUPER_ADMIN_PASSWORD`. Configure `LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK` and PHP/proxy upload limits at or above 20 MB plus overhead.
4. Run `php artisan storage:link` only for public assets. Keep `storage/app/private`, renewal documents, logs, framework cache, and temporary uploads inaccessible to the web root and writable only by the application user. Confirm `/up` health response and HTTPS redirects/cookies.
5. Hostinger cron uses UTC. `php artisan schedule:list` currently has no scheduled tasks, and no persistent worker is assumed. If imports/queued work are enabled, explicitly provision and supervise the supported queue/cron mechanism; do not rely on local `queue:listen`.
6. Configure proxy trust for the actual staging load balancer only. The application currently trusts forwarded headers only in local development; do not widen production trust to `*` without the hosting proxy boundary.
7. Resolve the Composer audit blocker in a controlled dependency update branch, run the full suite and `composer audit --locked --no-dev`, then review the Laravel/Guzzle/Symfony/Livewire/PhpSpreadsheet advisories before staging promotion. No dependency upgrade was performed here.

Hostinger’s official guidance says PHP version/extensions/limits should be checked in hPanel PHP Info/PHP Configuration and that Hostinger cron schedules are UTC: [PHP Info](https://www.hostinger.com/support/1583467-how-to-check-the-php-information-of-your-website/), [PHP configuration/extensions](https://www.hostinger.com/support/which-php-extensions-and-configuration-options-are-supported-at-hostinger/), [cron jobs](https://support.hostinger.com/en/articles/1583465-how-to-set-up-a-cron-job-at-hostinger/).

### Drive staging acceptance

The mock suite verifies the Laravel adapter’s token, upload, download, delete, failure, replacement boundary, file-size branch, and no-store response. It does not prove live OAuth or ACL behavior. Before enabling `GOOGLE_DRIVE_ENABLED=true`, the office must provide an office-controlled OAuth account or approved Shared Drive, restricted folder, consent/refresh-token custody, quota/retention policy, and a staging credential. Then test upload, replacement, view, download, token refresh, revoked token, quota/error recovery, no public ACL, and Student A/Student B isolation. Never place Drive links, folder listings, IDs, or tokens in student pages.

### Database backup/restore acceptance

No MySQL client or staging credentials were available here. Use the existing isolated procedure: encrypted `mysqldump --single-transaction --routines --triggers --set-gtid-purged=OFF --no-tablespaces`, restore into a new staging database, compare critical row counts and rule/evaluation snapshots, run forward migrations, complete Updating → Renewal → voucher, then rehearse endpoint switching. Never use `migrate:fresh`, broad deletes, or a restore target that could be production.

### Release decision

Do not claim production readiness. Remaining blockers are the Composer security remediation, target PHP/extensions, staging backup/restore, HTTPS/proxy/mobile camera validation, live Drive OAuth/ACL/ownership/quota tests, policy decisions, and reconciliation of legacy applications without trustworthy historical evaluation snapshots.

## H-16 — Final integrated verification, frontend audit, and dependency inventory (2026-11-08)

### Current evidence

The final tree was verified after the grouped role-aware navigation, Student Updating Flux page, Pastor Fellowship authorization, and targeted frontend dependency changes. No reset, cleanup, commit, production database access, credential use, or destructive migration was performed.

| Check | Result |
| --- | --- |
| Post-change focused integration/security matrix | **74 passed / 539 assertions** |
| Full direct Pest, test-only `256M` | **289 passed / 1,793 assertions / 92.10s** |
| Full direct Pest, `128M` | Fails from cumulative process memory pressure; this run exhausted in a compiled Blade view |
| Isolated spreadsheet/team suites, `128M` | **24 passed / 125 assertions** |
| Pint | Passed |
| Composer validation | Passed |
| Frontend production build | Passed with Vite 8.3.6 |
| Production-tree npm audit | **0 vulnerabilities** |
| Local migration status | All current migrations `Ran`; no destructive refresh |

The browser session reloaded the built Student Updating page at a mobile viewport (reported CSS viewport 433x937), showed the Student Portal navigation and empty-state period UI, reported body width equal to viewport width, and recorded zero console/page errors. Earlier browser passes rendered the authenticated Assistant period, duty schedule, and attendance-session pages. Automated tests cover the remaining role dashboard redirects, Livewire rendering, navigation, and authorization; this is not a claim that every role has passed a real mobile device session.

### Composer advisory inventory

The locked Composer audit remains unresolved because the only local PHP is 8.5.11 and iconv is not loaded. The following is the current package/version inventory and the first safe patch target indicated by the audit data; no target was installed through a platform bypass.

| Locked package | Locked version | Advisory IDs and affected range summary | First safe target / controlled target |
| --- | --- | --- | --- |
| `laravel/framework` | 13.11.2 | **critical** CVE-2026-114509 `>=13.0.0,<13.29.0`; medium CVE-2026-114508 `>=13.0.0,<13.27.0`, PKSA-m5cs-t1y6-qpcs `>=13.0.0,<13.12.0`; low CVE-2026-102279 `>=13.0.0,<13.30.0` | 13.30.0+; latest compatible observed 13.40.0 |
| `guzzlehttp/guzzle` | 7.10.3 | high CVE-2026-69246 `<7.15.2`; medium CVE-2026-69245 `<7.15.2`, CVE-2026-67354/67355/67353 `<7.15.1`, CVE-2026-67339 `<7.14.2`, CVE-2026-59883 `<7.12.3`, CVE-2026-55767/55568 `<7.12.1` | 7.15.2+; controlled compatible target 7.15.6 |
| `guzzlehttp/psr7` | 2.10.1 | medium CVE-2026-59882 `<2.12.3`, CVE-2026-55766 `<2.12.1`, CVE-2026-49214/48998 `<2.10.2` | 2.12.3+; latest compatible observed 2.13.2 |
| `league/commonmark` | 2.8.2 | high PKSA-m4t9-vsgq-8khn `<=2.10.1`, PKSA-zyf5-hrxv-hrd7 `<2.10.0`, PKSA-nv44-1b4d-6gjg/PKSA-kr3s-894t-g5w2/PKSA-9q1p-3s19-bp1q `<2.9.1`, PKSA-cqd6-fg4n-nxpf/PKSA-1q6p-sqkj-8mmj/PKSA-mc58-w91n-f5gv/CVE-2026-71488 `<2.9.0`; medium PKSA-m2dq-1fhr-29b1 `<=2.10.1`, PKSA-5mzr-szzf-z6cn `<2.9.0`, CVE-2026-71478 `<=2.8.3` | 2.10.7 |
| `league/flysystem` | 3.34.0 | low CVE-2026-102601 `<=3.35.2` | 3.36.0 |
| `livewire/livewire` | 4.3.0 | medium PKSA-xhv3-nr94-h8db `>=4.3.0,<4.4.8`; medium CVE-2026-81887 `>=4.0.0-beta.1,<=4.3.3` | 4.4.8 |
| `maatwebsite/excel` | 3.1.69 | high CVE-2026-84374 `>=3.1.8,<3.1.70` | 3.1.70 |
| `phpoffice/phpspreadsheet` | 1.30.5 | high CVE-2026-108359/108358 `<=1.30.6`, CVE-2026-59933/59932/59931/40863 `<=1.30.5`; medium CVE-2026-108360 `<=1.30.6` | 1.30.7 |
| `symfony/http-foundation` | 8.0.8 | high CVE-2026-108082 `>=8.0.0,<8.1.7`; medium CVE-2026-48736 `>=8.0.0,<8.0.13`; unknown CVE-2026-118514, PKSA-pr6q-2w5s-kzzf, PKSA-nxjs-s6hn-vb6m, PKSA-b2gg-vk1g-6d5q all include `8.x<8.1.11` | 8.1.11 |
| `symfony/http-kernel` | 8.0.12 | unknown PKSA-3gxv-7xhq-mgmz `>=8.0.0,<8.1.11` | 8.1.11 |
| `symfony/mime` | 8.0.12 | medium CVE-2026-45070 `>=8.0.0,<8.1.10` | 8.1.10 |
| `symfony/polyfill-intl-idn` | 1.37.0 | low CVE-2026-46644 `>=1.17.1,<1.38.1` | 1.38.1 |
| `symfony/routing` | 8.0.12 | unknown CVE-2026-118516 `>=8.0.0,<8.1.11`; medium CVE-2026-48784 `>=8.0.0,<8.0.13` | 8.1.11 |
| `symfony/serializer` | 7.4.10 | unknown CVE-2026-118515, PKSA-nyd8-k74r-fsf2, PKSA-y18k-qjc6-knrv; current 7.4 ranges are below `7.4.23` | 7.4.23+ (or coordinated 8.1.11) |
| `web-auth/webauthn-lib` | 5.2.4 | low PKSA-zk1n-qbm6-d3rq `>=4.9.0,<5.3.5` | 5.3.5 |

Audit totals are **55 advisories / 15 packages**: critical 1, high 18, medium 23, low 4, unknown 9. The authoritative repeatable command is `composer audit --locked --no-dev --no-interaction --format=json`; this inventory intentionally records the ranges relevant to the locked versions rather than suppressing the audit.

### Security and staging decision

Application-level tests cover role boundaries, manipulated document identifiers, private document downloads, Drive failure behavior, three attendance contexts, duplicate/unauthorized/expired scans, immutable compliance snapshots, approval queues, and voucher issue/redeem/void/reissue constraints. Mocks verify Drive request formation and fail-closed behavior only. Live OAuth consent, office-owned Drive ACL/ownership, quota/token rotation, physical HTTPS camera behavior, Hostinger plan/extensions, and MySQL backup/restore remain unverified.

The release status is **staging candidate only**. Before production, run the controlled PHP 8.4 Composer remediation, encrypted staging backup/restore rehearsal, live Drive acceptance with two test students and authorized reviewers, real mobile QR tests, scheduler/queue checks, and office policy sign-off. Do not use `migrate:fresh`, broad deletes, production restore targets, or a production memory increase as shortcuts.

## H-17 — Dependency remediation and final runtime verification (2026-11-08)

### Worktree and runtime safety

The existing dirty worktree, untracked scholarship slices/spec drafts, and dirty `packages/blaze` submodule were preserved. No reset, broad cleanup, tracked-file deletion, destructive migration, production database operation, credential use, or production memory change was performed.

An isolated PHP **8.4.27** CLI was built under `/tmp/scholarship-php84-8.4.27` from the official source. Its SHA-256 is `dcf93923b0e38e0d5252b25b796520b5a47761a08b3488b6d0b5d1115764d3f0`. It provides the required extensions, including `iconv`, `curl`, DOM/XML, fileinfo, GD, mbstring, mysqli/PDO MySQL, PDO SQLite, ZIP, OpenSSL, and Intl. The normal local PHP 8.5.11 installation was not modified.

### Dependency result

The controlled update used the existing major-version constraints and `--with-all-dependencies` under PHP 8.4.27. Relevant locked versions are:

| Package | Final locked version |
| --- | --- |
| `laravel/framework` | `v13.40.0` |
| `laravel/fortify` | `v1.41.0` |
| `laravel/passkeys` | `v0.2.1` |
| `livewire/livewire` | `v4.4.8` |
| `guzzlehttp/guzzle` | `7.16.1` |
| `guzzlehttp/psr7` | `2.13.2` |
| `league/commonmark` | `2.10.7` |
| `league/flysystem` | `3.36.0` |
| `maatwebsite/excel` | `3.1.70` |
| `phpoffice/phpspreadsheet` | `1.30.7` |
| `symfony/yaml` | `v8.1.11` |
| Symfony HTTP Foundation/Kernel/Routing/Serializer | `v8.1.11` |
| Symfony Mime | `v8.1.10` |
| Symfony polyfill-intl-idn | `v1.43.0` |
| `web-auth/webauthn-lib` | `5.3.12` |

`composer validate --strict`, `composer check-platform-reqs --no-dev`, optimized autoload/package discovery, and both `composer audit --locked` and `composer audit --locked --no-dev` pass. Composer audit result: **0 advisories**, including the development-only Symfony YAML audit that was cleared by the 8.1.11 update. `npm audit --omit=dev` result: **0 vulnerabilities**. The dependency update did not require a major release or an advisory ignore.

### Final verification record

| Check | Actual result |
| --- | --- |
| Full Pest, PHP 8.4.27, test-only `256M` | **291 passed / 1,805 assertions / 92.79s** |
| Focused security/role compatibility tests | **18 passed / 93 assertions** |
| Isolated 128 MB team/managed-role tests | **24 passed / 125 assertions** |
| Full Pest, 128 MB | Cumulative test process terminated in `TeamManagementTest` with Pest `Premature end of PHP process`; earlier runs showed the same memory-boundary pressure in spreadsheet/compiled-view paths |
| Pint | Passed |
| Migration status | All migrations through batch 27 report `Ran`; no pending migrations |
| Frontend | `composer run visible` and Vite 8.3.6 production build passed; optional `fontaine` notice only |
| Production npm audit | 0 vulnerabilities |

The three post-upgrade Livewire authorization assertions now check `assertStatus(404)` because the current test harness renders scoped `ModelNotFoundException` as a 404 response instead of rethrowing it. The underlying authorization query scopes and no-update behavior remain intact; the affected security/role tests pass.

### UI and integration smoke evidence

The real local Flux UI was exercised after the dependency update. Super Admin staff routes—including `/admin/scholarship-attendance-sessions`, `/admin/scholarship-periods`, duty schedules, attendance terminal, Updating queue, Renewal windows/records/queue—returned 200 with Livewire content. The seeded Student portal returned 200 for dashboard, Updating, Renewal, Gratis hours, Caregroup, Devotion Notebook, and Grade Slip at the mobile viewport; two mobile navigation controls were present, body widths stayed within the reported CSS viewport, and the browser recorded zero console/page errors.

Automated role coverage remains the evidence for the complete Super Admin, Scholar Head, Assistant, Employee, Cell Leader, Pastor, and Student matrix. Live OAuth, physical camera/HTTPS behavior, and actual Hostinger hPanel behavior remain unverified.

### Release decision and next handoff

The dependency blocker is cleared locally but must be repeated on staging with PHP 8.4 and the required extensions. The release is still **staging candidate only**, not production-ready. Remaining gates are:

1. Encrypted staging MySQL backup/restore rehearsal and post-restore migration/test cycle.
2. Office-controlled Google Drive OAuth, private folder ownership/ACL, token rotation, quota/failure recovery, and two-student isolation test.
3. Real HTTPS/mobile QR camera tests and scanner assignment verification.
4. Queue/cron/hosting validation on the selected Hostinger plan.
5. Scholarship-office decisions for Updating thresholds/cutoffs, approval authority, attendance/devotion exceptions, document/grade authenticity and retention, and voucher expiry/reissue.

Do not use `migrate:fresh`, broad deletes, production restore targets, `--ignore-platform-reqs`, audit suppression, or a production memory increase as release shortcuts.

## H-18 — UI cohesion and final verification handoff (2026-11-08)

### Implemented UI surfaces

- `app/Services/NavigationService.php` and `resources/views/layouts/app/sidebar.blade.php`: permission-filtered grouped navigation with accessible collapsible branches for desktop/mobile. The grouping is Overview, Scholar Management, Department & Duty Management, Attendance Management, Scholarship Requirements, Updating, Renewal, Configuration, People & Access, My Scholarship, and Employee Work. Existing routes and permissions were preserved.
- `app/Livewire/GlobalSearch.php`: grouped menus are safely searched through routable leaf entries, preserving existing search behavior after navigation nesting.
- `resources/views/livewire/scholarship-dashboard.blade.php`: actionable Scholarship Head/Assistant review center for Updating, Renewal, document, Gratis, and incomplete-compliance work.
- `app/Livewire/StudentDashboard.php` and `resources/views/livewire/student-dashboard.blade.php`: active published rule-set targets, personal next actions, visible requirement progress, and explicit separation between planned duty and credited Gratis hours.
- `resources/views/livewire/employee-dashboard.blade.php`: department-focused scanner, duty, and attendance workspace.
- `resources/views/livewire/review-queues/caregroup-attendance-queue.blade.php`, `devotion-notebook-queue.blade.php`, and `fellowship-attendance-queue.blade.php`: focused Cell Leader and Pastor task panels for Caregroup, Devotion, Fellowship, and session work.
- Tests updated/added in `DashboardPresentationTest`, `RestrictedAdminAccessTest`, `ScholarshipSessionAttendanceTest`, `ScholarshipRolesAccessTest`, and `ScholarshipComplianceSidebarParityTest` to cover the hierarchy, role surfaces, search contract, and navigation regressions.

### Preserved boundaries

No route, role, permission, compliance calculation, QR identity, Gratis time-in/time-out, private document authorization, Drive endpoint, approval decision, or voucher lifecycle was redesigned. Student progress reads the configured active rule set but retains the existing defaults: 60 Gratis hours, 4 Fellowship attendances, 8 Caregroup attendances, 4 verified Devotion months, and GWA <= 2.50. Duty schedules remain planning records and do not increase completed Gratis hours.

### Verification evidence

| Check | Result |
| --- | --- |
| Full Pest, PHP 8.4.27, test-only `256M` | **298 passed / 1,900 assertions / 97.19s** |
| Focused role/dashboard/navigation suite | **31 passed / 445 assertions** |
| Global Search/restricted admin/session-navigation regressions | **11 passed / 61 assertions** |
| Pint | Passed |
| `composer run visible` and Vite production build | Passed; optional Fontaine notice only |
| Composer validation/platform checks | Passed under PHP 8.4.27 |
| Composer locked audit / npm production audit | 0 advisories / 0 vulnerabilities |
| Migration status | All migrations report `Ran`; no destructive refresh used |
| Browser Control | Student Flux portal verified at mobile/desktop; no console/page errors, no horizontal overflow, action links/cards present, collapsible branch interaction passed |

The browser session was authenticated as Student. Staff role pages were not falsely reported as live-browser verified in this pass; automated role redirects, rendering, navigation, and authorization tests cover Super Admin, Scholar Head, Assistant, Employee, Cell Leader, Pastor, and Student. Physical camera behavior and live Drive behavior still require staging credentials/devices.

### Release status

The repository is a **staging candidate only**. Before production, use the isolated PHP 8.4 runtime and required extensions, rehearse encrypted MySQL backup/restore, configure and live-test private Google Drive OAuth/ownership/ACL/token failure recovery, validate HTTPS QR scanning on physical mobile devices, verify queue/cron behavior on the Hostinger plan, and obtain office decisions for Updating thresholds, review authority, document authenticity/retention, attendance/devotion exceptions, and voucher expiry/reissue. The full suite’s 128 MB cumulative process limitation remains a test-environment issue; production memory was not increased.

## H-19 — Unified review workspace handoff (2026-11-08)

### Delivered

- `app/Livewire/ReviewQueues/ReviewQueue.php` now builds the read-only evidence context shared by Updating and Renewal review records. It keeps the stored submitted snapshot and scoped rule version intact while exposing current compliance evidence separately.
- Review evidence now fails visibly closed for missing/malformed snapshots, uses verification-aware statuses for Gratis/Fellowship/Caregroup/Devotion, and uses the Renewal request's Gradeslip document for Renewal academic evidence. The regression suite also proves an older submitted rule version remains displayed after a newer version is published.
- `resources/views/livewire/review-queues/updating-approval-queue.blade.php` and `renewal-approval-queue.blade.php` now provide tabbed review workspaces for summary, submitted snapshot, current evidence/documents, and decision actions. Existing queues, filters, protected document routes, approval methods, and permission checks remain in use.
- Renewal document links are still generated through `route('scholarship.documents.file', ...)`; no Google Drive URL is rendered. The UI makes the protected-document action explicit and keeps verification server-authorized.
- `tests/Feature/ScholarshipReviewWorkspaceTest.php` covers Updating and Renewal selected-record context, configured requirement targets, historical snapshot status, scoped rule versions, and Renewal document status presentation.

### Verification evidence

| Check | Result |
| --- | --- |
| Full Pest, PHP 8.4.27, test-only `256M` | **303 passed / 1,929 assertions / 100.16s** |
| Review/workflow/dashboard/role/security focused suite | **34 passed / 433 assertions** |
| Pint | Passed |
| `composer run visible` / Vite build | Passed; optional Fontaine notice only |
| `git diff --check` | No whitespace errors; pre-existing CRLF normalization warning only for `resources/views/livewire/system-settings.blade.php` |
| Browser Control | Authenticated Super Admin dashboard and Updating/Renewal queue pages rendered at desktop/mobile viewport settings; no console/page errors, server-error content, or horizontal overflow |

The current browser session did not contain an authenticated pending reviewer record for a live Updating/Renewal modal click-through. That visual step remains a staging-account check; the review payload, malformed-snapshot warning, verification-aware status, protected document context, and rendered tab relationships are covered by Livewire/Pest. The browser pass also does not represent physical camera behavior.

### Release decision

No production deployment was performed. The application remains **staging candidate only**. Before production, repeat the full checks on PHP 8.4 with required extensions, rehearse encrypted MySQL backup/restore, live-test private Google Drive OAuth/ownership/ACL and failure recovery, verify HTTPS/mobile camera behavior on real devices, validate queue/cron workers, and obtain office policy decisions. Do not increase production PHP memory for the known cumulative 128 MB test-process limitation.

## H-20 — Authenticated browser UAT and security hardening handoff (2026-11-08)

### UAT environment

- Started the existing Laravel app on an isolated `attendance_grc_browser_uat` database with `APP_ENV=testing`; the existing port 8000 and production-like data were not touched.
- Seeded only synthetic, opt-in records through `Database\Seeders\BrowserUatScholarshipSeeder`. Scenarios include complete requirements, incomplete Gratis hours, pending Fellowship/Caregroup evidence, missing Devotion verification, pending documents, rejected documents, and eligible Renewal. The seed is repeatable and uses the current default targets: 60 Gratis, 4 Fellowship, 8 Caregroup, 4 verified Devotion months, and GWA <= 2.50.

### Verified browser journeys

- Scholarship Assistant: dashboard workload links; Updating/Renewal queues; search and pending filters; review summary, submitted snapshot, current evidence, document state, and decision tabs; rejection validation; incomplete-evidence approval block; eligible Updating approval; document review; and return to queue.
- Scholarship Head: final eligible Renewal approval, generated voucher, audit entries, student dashboard voucher display, and approval block for a pending/unavailable document.
- Student: current-term requirement progress and approved voucher display after Head approval.
- Desktop and browser-simulated mobile: modal bounds, focus trapping, confirmation/loading states, validation/error feedback, protected document links, no uncontrolled horizontal overflow, and no current browser console/page errors.

### Security correction

`ScholarshipApplicationService::verifyRenewalDocument` now confirms private provider-object existence before verification. Missing synthetic objects return a visible validation error and remain pending; rejection with a reason is still allowed for correction workflows. Protected verified synthetic PDFs returned `200 application/pdf` through the application endpoint, while missing objects returned `404`. No Drive URL is exposed.

### Verification record

| Check | Result |
| --- | --- |
| Focused private-document/review/UAT seeder tests after final correction | **18 passed / 90 assertions** |
| Pint | Passed |
| Browser Control | Assistant and Head authenticated Flux UAT journeys; student voucher/progress view; desktop/mobile-simulated checks passed |
| Live Google Drive | Not claimed; local testing adapter only |
| Physical camera/mobile hardware | Not claimed |
| Production deployment/data | Not performed |

Final verification used the available PHP 8.5.11 CLI and passed: **312 Pest tests / 2,011 assertions / 126.36 seconds** under the existing test-only `256M` limit; Pint passed; `composer run visible` and the Vite production build passed; all migrations report `Ran`; Composer validation and locked no-dev audit passed with **0 advisories**; npm production audit passed with **0 vulnerabilities**; and `git diff --check` retained only the pre-existing CRLF normalization warning for `resources/views/livewire/system-settings.blade.php`. The isolated PHP 8.4.27 binary documented in the prior compatibility handoff was unavailable for this rerun; PHP 8.4 remains the supported staging target. Release stays staging candidate only until PHP 8.4 staging, encrypted backup/restore, live Drive OAuth/ACL ownership and failure recovery, HTTPS/camera hardware, hosting workers, and office policy sign-off are complete. Do not raise production PHP memory for the cumulative 128 MB test-process limitation.

## H-21 — Operations navigation, readiness, and bulk approval handoff (2026-11-08)

### Delivered

- NavigationService now presents a short flat task list for non-Super Admin roles. Head/Assistant see Dashboard, Scholars, Gratis Duty, Attendance, Requirements, Applications, Vouchers, and permission-filtered Administration. Employee, Cell Leader, Pastor, and Student menus remain focused on their actual work. Super Admin retains the grouped tree, and technical admin retains its permitted configuration links.
- ScholarshipApplicationReadinessService adds non-persisted Ready, Needs attention, Awaiting verification, and Incomplete categories for Updating/Renewal queues. The result is calculated from scoped published rules, current verification evidence, snapshot integrity, and Renewal document state; it does not overwrite historical snapshots.
- Updating/Renewal queues support current-page and all-filtered ready selection. Bulk actions call the existing per-record approval services, so lock/transaction/authorization/snapshot/audit/voucher behavior remains centralized. Out-of-scope or no-longer-ready records are skipped with a reason and audit event. Renewal final bulk approval remains Head-only.
- ScholarshipVouchers provides a read-only, permission-filtered voucher landing page. Destructive void/reissue controls were not added because their policy is still pending and existing voucher services remain the source of truth.
- BrowserUatScholarshipSeeder now removes only synthetic-request vouchers when reseeding pending UAT records. This prevents stale local state from making a pending synthetic request look issued.

### Browser evidence

The isolated scholarship-uat browser session used APP_ENV=testing and DB_DATABASE=attendance_grc_browser_uat. The Head dashboard showed the flat navigation and actionable workload links. The Updating queue rendered readiness options and synthetic complete/incomplete/pending scenarios; selecting the ready row opened the confirmation dialog, keyboard focus entered the dialog, Escape closed it, and readiness filtering narrowed the table. The Renewal queue rendered pending, needs-attention, and ready document scenarios; the review workspace exposed summary, evidence/documents, submitted snapshot, and decision tabs with protected application-owned document routes. The voucher page showed the correct empty state after reseeding.

At a browser-simulated mobile viewport, the Renewal queue and review modal stayed within the document width; the tab strip scrolled internally rather than creating page overflow. Browser Control recorded no console or page errors. The viewport was CSS-simulated and does not certify a physical camera, real mobile browser permissions, or HTTPS behavior.

### Verification evidence

| Check | Result |
| --- | --- |
| Full Pest, PHP 8.4.27, test-only 256M | **325 passed / 2,041 assertions / 118.28s** |
| Full Pest, PHP 8.4.27, 128M | **325 passed / 2,041 assertions / 117.19s** |
| ScholarshipOperationsNavigationTest | **4 passed / 36 assertions** |
| Employee/RestrictedAdmin/ScholarshipSessionAttendance focused slice | **18 passed / 95 assertions** |
| BrowserUatScholarshipSeederTest | **2 passed / 23 assertions** |
| Pint | Passed |
| composer run visible / Vite build | Passed; optional Fontaine notice only |
| composer validate --strict + PHP 8.4 platform checks | Passed |
| composer audit --locked --no-dev | **0 advisories** |
| npm audit --omit=dev | **0 vulnerabilities** |
| php artisan migrate:status | All migrations Ran |
| git diff --check | Only pre-existing CRLF normalization warning in resources/views/livewire/system-settings.blade.php |

The prior 128 MB zipstream-php issue is not reproducible on the current PHP 8.4.27 dependency tree. No production memory setting was changed. Release remains staging candidate only until live Drive OAuth/ACL and recovery, encrypted backup/restore, physical HTTPS camera testing, hosting worker/cron validation, and office policy sign-off are complete.

## H-22 — Compliance aggregation and resumable bulk approval handoff (2026-11-08)

### Changes

- `app/Services/StudentComplianceService.php`: added a non-persisted aggregate method for the dashboard's Updating incomplete count. It preserves the current 60/4/8/4/GWA rule-set contract and verification semantics while avoiding a per-scholar full-history evaluation. It is not used as an approval authority.
- `app/Livewire/ScholarshipDashboard.php`: now passes active scholar IDs to the aggregate method instead of materializing every scholar and evaluating a snapshot in a collection filter.
- `app/Services/ScholarshipApplicationReadinessService.php` and `StudentComplianceService`: current snapshot/checklist generation is shared within one readiness evaluation, removing a duplicate checklist pass.
- `app/Services/ScholarshipReviewService.php`: selected bulk records are preloaded once; single-record approval remains the locked transaction and fresh evidence check.
- `app/Livewire/ReviewQueues/ReviewQueue.php` plus Updating/Renewal queue views: bulk approvals are resumable 25-record chunks with cumulative result counts, per-record skip reasons, and a Continue action. Authorization, filtered scope, readiness, snapshot integrity, audit logging, Head-only Renewal approval, and voucher idempotence remain server-side.
- `tests/Feature/StudentComplianceRegressionTest.php`: proves batched compliance matches the existing per-scholar contract and stays under the bounded query budget.
- `tests/Feature/ScholarshipBulkApprovalTest.php`: covers resumable chunks and repeated Renewal bulk requests without a duplicate voucher.
- `tests/Feature/ScholarshipPerformanceBenchmarkTest.php`: opt-in isolated synthetic dashboard and bulk benchmarks for 50/100/300/500/1,000 records.

### Actual benchmark output

`RUN_SCHOLARSHIP_BENCHMARKS=1 php artisan test --compact tests/Feature/ScholarshipPerformanceBenchmarkTest.php` passed 10 tests / 15 assertions. Dashboard runs used 34 queries at every size and measured 706.95/209.74/126.17/185.80/267.50 ms for 50/100/300/500/1,000 scholars. Mixed bulk Updating runs measured 763/1,528/4,578/7,628/15,253 queries and 240.83/511.29/1,594.19/2,385.64/5,079.00 ms for the same sizes, approving 25% and skipping the incomplete remainder with audit-backed reasons. The first 50-scholar dashboard sample includes cold test bootstrap and should not be compared as a monotonic latency curve. Results are SQLite/local diagnostics, not a MySQL/Hostinger capacity certification.

The direct focused compliance/readiness/review/bulk slice after the final test correction passed **18 tests / 79 assertions**. Full-suite, formatter, visible build, dependency, and migration results must be appended after the final verification run for this optimization slice.

### Remaining risks and staging gates

The dashboard aggregate is read-time only and can become stale immediately after a write; that is acceptable because final approval recalculates current evidence under a row lock. Bulk progress is held in Livewire state rather than a queue/job, so an expired request/session requires a safe retry; idempotent status/voucher checks prevent duplicate final effects. Actual concurrent MySQL processes, Hostinger request ceilings, encrypted backup/restore, live Drive credentials, physical camera behavior, and production deployment were not tested.

### Final verification update

- Full suite result: **328 tests passed, 2,065 assertions, 115.58s**. Focused optimization regression slice: **18 tests / 79 assertions**. Explicit benchmark: **10 tests / 15 assertions**.
- Passed `vendor/bin/pint --dirty --format agent`, `composer validate --strict`, `composer audit --locked --no-dev`, `npm audit --omit=dev`, `php artisan migrate:status`, and `composer run visible` (including Vite build; Fontaine notice is optional).
- Browser UAT smoke used the synthetic Head account against the isolated UAT app. Updating approval queue loaded at desktop and simulated mobile width with filters, rows, no horizontal overflow, and no browser/page errors. This was not a full office workflow sign-off.
- Current local `composer check-platform-reqs --no-dev` is blocked by PHP 8.5.11 versus the locked PhpSpreadsheet PHP `<8.5.0` requirement and missing CLI `ext-iconv`; the supported isolated PHP 8.4.27 environment was previously green. Do not change production memory solely for this.
- Still required before release: MySQL/Hostinger load and concurrent-process testing, full authenticated browser journeys for every role, live Drive OAuth/ACL validation, physical camera/HTTPS testing, encrypted backup/restore rehearsal, and office policy decisions.

## H-23 — Single-primary-role authority correction (2026-11-08)

### Implemented

- Added nullable indexed `users.scholarship_position` and explicit `User` helpers for one-role detection, scholarship operator status, Assistant designation, and Head authority.
- Added `PrimaryRoleService` and wired Administrator, User Access, managed-role, import, legacy-import, and bulk-role paths to reject multiple/conflicting primary roles. The Administrator UI now uses one role select plus an Admin-only scholarship-position select; User Access uses one primary-role radio choice.
- Converted unambiguous legacy scholarship Head/Assistant accounts to `admin` plus `scholar_head`/`assistant` position. Ambiguous legacy rows are not stripped; the migration logs their count and the account paths block unsafe changes.
- Changed scholarship approval, duty, attendance-session, devotion, review-queue, redirect, and navigation checks to use the shared semantics. Final Renewal approval and voucher issuance are Head-position-only. Super Admin navigation is technical-only and does not imply Head authority.
- Updated local/demo/browser-UAT seed paths to create Admin-position accounts rather than assigning legacy scholarship roles. Legacy role definitions remain for backward-compatible reads and existing historical data.

### Verification

| Check | Result |
| --- | --- |
| Focused role/navigation/onboarding regression slice | **52 passed / 451 assertions** |
| Scholarship workflow compatibility slice before final role tests | **94 passed / 663 assertions**, with only stale navigation expectations corrected afterward |
| New migration | Applied locally with `php artisan migrate --force`; no destructive operation |
| Local target accounts | `iangabtong@gmail.com` remains Super Admin; Sean Lian Mandique Maristela remains one `admin` role and is onboarding-exempt through the primary-role path |

The current repository remains dirty by design and was not reset, cleaned, or committed. Production deployment was not performed. A staging audit should list any ambiguous legacy assignments before enabling account edits for those users; no local ambiguous assignments were found.

## H-24 — Final role-architecture verification (2026-11-08)

### Verified

- Full Pest suite: **341 passed / 2,118 assertions / 109.98 seconds** on the local PHP 8.5.11 CLI with the existing test-only 256 MB setting.
- Focused role/navigation/security compatibility tests: **43 passed / 333 assertions**.
- `vendor/bin/pint --dirty --format agent`, `composer run visible` (including Vite), `composer validate --strict`, `composer audit --locked --no-dev`, `npm audit --omit=dev`, `php artisan migrate:status`, and `git diff --check` passed. Composer and npm reported zero advisories/vulnerabilities; every migration reports `Ran`.
- `composer check-platform-reqs --no-dev` is environment-blocked on this shell's PHP 8.5.11 and missing CLI `ext-iconv` because the locked PhpSpreadsheet package requires PHP `<8.5`. This is why PHP 8.4 staging verification remains a release gate.
- A local read-only reconciliation query found **zero users with multiple roles**. Existing target accounts were not reset or reassigned destructively.

### Release boundary

No production deployment or production-data operation was performed. Keep the application at staging-candidate status until PHP 8.4 staging is verified, live Drive OAuth/ACL and failure recovery are tested, backup/restore is rehearsed, and any ambiguous legacy assignments in the real database are explicitly reconciled. The existing CRLF normalization warning for `resources/views/livewire/system-settings.blade.php` is the only `git diff --check` warning.

## H-25 — Bounded filtered approval and role architecture follow-up (2026-11-08)

### Delivered

- Reworked filtered “Select all ready in filters” in the shared `ReviewQueue` component to use count-only selection state plus an ascending primary-key cursor. Every Livewire approval request reads/evaluates at most 25 candidates, while manual selections retain the existing 25-record resumable path.
- Preserved final server-side revalidation, immutable rule/snapshot checks, record locks, per-record skip/audit behavior, idempotent retries, one-voucher Renewal issuance, and Head-only Renewal approval. No approval authority moved into the dashboard or frontend.
- Updated Updating and Renewal queue copy so reviewers understand that filtered records are evaluated in bounded batches and that ineligible records remain pending.
- Inspected, but did not remove, Teams and `department_head`. Teams is used by current-team/membership/import/sidebar boundaries; `department_head` is used by department-scoped terminal/log/QR/portal behavior.

### Verification

| Check | Result |
| --- | --- |
| `tests/Feature/ScholarshipBulkApprovalTest.php` | **6 passed / 48 assertions** |
| Role/navigation/onboarding/authorization regression slice | **63 passed / 553 assertions** |
| Full Pest suite | **342 passed / 2,134 assertions / 122.15s** |
| Pint | Passed |
| `composer run visible` / Vite production build | Passed; optional Fontaine notice only |
| `composer validate --strict` | Passed |
| `composer audit --locked --no-dev` | **0 advisories** |
| `npm audit --omit=dev` | **0 vulnerabilities** |
| `php artisan migrate:status` | All migrations Ran |
| `git diff --check` | Only pre-existing CRLF normalization warning in `resources/views/livewire/system-settings.blade.php` |

The current shell's `composer check-platform-reqs --no-dev` reports PHP 8.5.11 outside the locked PhpSpreadsheet `<8.5` requirement and missing CLI `ext-iconv`; use the supported PHP 8.4 staging runtime for deployment validation. No production memory change, production-data operation, or deployment was performed.

### Remaining gates

Live Google Drive/OAuth/ACL verification, PHP 8.4/MySQL staging and concurrent approval testing, encrypted backup/restore rehearsal, physical HTTPS camera testing, hosting worker/cron checks, and explicit reconciliation of ambiguous legacy roles in the real database remain outstanding.

## H-26 — Authenticated role-browser verification and staging handoff (2026-11-08)

### Corrections delivered

- Pastor received the existing `fellowship.schedules.manage` and `scholarship.scanners.manage` permissions through a safe additive migration, and its navigation now exposes Fellowship, Fellowship Schedules, Scanner Assignments, and the existing attendance terminal. Approval and voucher authority did not change.
- Administrator create/edit forms now bind the primary-role select reactively. The Admin-only scholarship position is visible only for Admin and is cleared when the role changes to Super Admin or another role. The backend remains the enforcement boundary.

### Authenticated browser evidence

| Role | Result |
| --- | --- |
| Super Admin | Dashboard, grouped menu, administrators, single-role create/edit behavior verified; no Head-only Renewal approval control |
| Scholarship Head | Seven operational destinations, readiness filters, bounded “select all ready,” review tabs, final Renewal approval, voucher issuance, student dashboard update verified |
| Assistant | Operational pages and review evidence verified; technical 403 restrictions and no final Renewal approval verified |
| Employee | Focused department/Gratis interface, mobile scanner, scheduled-vs-credited-hours explanation, unauthorized scholar access denied |
| Cell Leader | Caregroup queue, Devotion verification, focused navigation, unauthorized scholar access denied |
| Pastor | Fellowship attendance, schedules, scanner assignments, mobile overflow check verified after correction |
| Student | Dashboard progress, QR, Updating, Renewal, Gradeslip, voucher, and owner-scoped document access verified |

Synthetic UAT used `attendance_grc_browser_uat`; only testing/local data was touched. The Head approval flow issued one synthetic voucher and preserved the submitted compliance snapshot. Assistant document access used protected application routes; valid synthetic content returned PDF data without a provider URL, and unavailable provider content failed closed. No live Google Drive OAuth was simulated.

### Final validation

| Check | Result |
| --- | --- |
| Full Pest | **346 passed / 2,231 assertions / 128.72s** |
| Focused role/navigation/security/attendance/document/bulk/UAT slice | **54 passed / 552 assertions** |
| Pint | Passed |
| `composer run visible` / Vite production build | Passed; optional Fontaine notice only |
| Composer validation and audit | Passed; **0 advisories** |
| npm production audit | Passed; **0 vulnerabilities** |
| Browser mobile simulation | Checked 390px target pages; no uncontrolled overflow or normal console/page errors |

The observed Super Admin menu remains the existing grouped tree, including scholarship branches; the browser confirmed that this does not grant Head-only Renewal approval. If the office requires a strictly technical-only Super Admin sidebar, that is a separate navigation-policy change and should be decided against the existing sidebar parity tests rather than changed silently during UAT.

### Release blockers

The current CLI is PHP 8.5.11 and lacks `ext-iconv`; Composer platform checks fail against the locked PhpSpreadsheet `<8.5.0` constraint. Validate staging on the supported PHP 8.4 runtime. Live Drive OAuth/ACL ownership and failure recovery, physical HTTPS camera behavior, encrypted backup/restore, MySQL/concurrency/hosting checks, and production deployment remain unverified. No production data, credentials, or deployment target was changed.

## H-27 — Super Admin navigation correction and feature-freeze handoff (2026-11-09)

### Delivered

- Super Admin sidebar is now technical-only while retaining the existing grouped/collapsible presentation:
  - Dashboard
  - Academic Year & Semester, System Settings, Teams, Attendance Logs
  - Administrators, Employees, User Access, Roles, Permissions
- Scholars, Gratis Duty, Fellowship, Caregroup, Devotion, Updating, Renewal, Vouchers, scholarship attendance, duty scheduling, review queues, and protected scholarship document destinations are absent from the Super Admin navigation and denied through direct routes/Livewire access.
- Global Search is derived from the same filtered menu. Super Admin Fellowship search returns no result; Roles search returns the technical destination.
- Admin remains the complete scholarship-operations role. Head/Assistant Admin-position accounts retain the flat seven-module operational structure. Head-only final Renewal approval and voucher issuance remain enforced; Super Admin is not treated as Scholarship Head.
- Teams, departments, attendance workflows, configurable thresholds, immutable snapshots, document privacy, bulk processing, and voucher protections remain intact.

### Browser evidence

The isolated `attendance_grc_browser_uat` app was walked through with authenticated Super Admin, Scholarship Head, and Assistant sessions. Super Admin technical routes returned 200 and representative scholarship deep links returned 403. Assistant System Settings, Administrators, and User Access returned 403; its Renewal queue had no Approve control. Head operational navigation and Renewal approval controls rendered successfully. Intentional 403 requests produced the expected browser resource warnings; no normal page or console errors were observed on successful pages.

### Verification

| Check | Result |
| --- | --- |
| Full Pest | **351 passed / 2,244 assertions / 114.44s** |
| Affected authorization/navigation test slices | Passed, including stale-permission, Global Search, direct-route, Livewire, Head/Assistant, and technical Student Management coverage |
| Pint | Passed |
| `composer run visible` / Vite production build | Passed; optional Fontaine notice only |
| Route/middleware inspection | All 24 scholarship-operation routes plus protected document route carry the Super Admin deny boundary |
| Production deployment | Not performed |

### Remaining release blockers

Next milestone is live staging verification: private Google Drive OAuth/ACL and recovery, actual mobile QR scanning, Hostinger PHP 8.4 compatibility, hosting cron/queue behavior, encrypted database backup/restore, and scholarship-office policy sign-off. The current local CLI remains PHP 8.5.11 without `ext-iconv`, so platform validation must use the supported PHP 8.4 staging runtime.

## H-28 — Final role-browser acceptance and staging handoff (2026-11-09)

### Status

Feature work is frozen for staging acceptance. The browser pass used the isolated `attendance_grc_browser_uat` database and synthetic records only.

### Confirmed

- Super Admin has the technical-only grouped sidebar and no operational scholarship links. Representative technical routes work; representative scholarship routes return 403; Global Search follows the same boundary.
- Head and Assistant use one `admin` primary role plus position. Both have the direct seven-module operational menu. Head Renewal approval issues the unique voucher; Assistant can review evidence/documents but cannot final-approve Renewal or access technical administration.
- Updating and Renewal queues, review tabs, current-vs-submitted compliance evidence, protected document endpoints, filters, confirmation dialogs, stale-evidence revalidation, skipped reasons, and return-to-queue behavior were exercised in the actual UI.
- Employee, Cell Leader, Pastor, and Student interfaces were checked for focused navigation, representative operations, authorization boundaries, and simulated mobile overflow. Student dashboard status changed correctly after the synthetic Head approval. Scheduled duty remained separate from credited Gratis hours.
- The synthetic UAT seeder is repeatable and resets its known synthetic account passwords; it does not run against production.

### Evidence

| Check | Result |
| --- | --- |
| Full Pest | **351 passed / 2,244 assertions / 117.22s** |
| Focused browser-role/security/UAT/bulk regression slice | **67 passed / 641 assertions / 22.52s** |
| Pint | Passed |
| Visible cache clear and Vite build | Passed; optional Fontaine notice only |
| Composer validation/audit | Passed; zero advisories |
| npm production audit | Passed; zero vulnerabilities |
| UAT migration status | All migrations Ran |

### Staging acceptance checklist

1. Configure and live-test Google Drive OAuth, private ACL ownership, secure viewing, upload/replacement recovery, and cross-student isolation.
2. Run physical HTTPS phone tests for camera permissions and Gratis, Caregroup, and Fellowship QR contexts, including duplicate/expired/unauthorized/invalid cases.
3. Validate Hostinger PHP 8.4 with required extensions, MySQL, queue workers, scheduler/cron, and scheduled jobs.
4. Create an encrypted MySQL backup, restore into isolated staging, and verify roles, migrations, attendance history, snapshots, documents, and voucher uniqueness.
5. Obtain Scholarship Office policy sign-off for thresholds, evidence exceptions, approval authority, document retention/authenticity, attendance/devotion exceptions, and voucher expiry/reissue.

The local CLI remains PHP 8.5.11 without `ext-iconv`, and the locked PhpSpreadsheet dependency requires PHP <8.5. Use PHP 8.4 for staging validation. No production deployment, data reset, or production-data operation was performed.

## H-29 — Final staging preparation and validation handoff (2026-11-09)

### Completed without deployment

- Preserved the feature-frozen application and existing business logic. No production database, live credential, or hosting target was touched.
- Kept the Hostinger contract explicit: PHP 8.4.x, real `ext-iconv`/PDO MySQL and all Composer extensions, Laravel `public/` document root, HTTPS, `APP_DEBUG=false`, unique staging key, database session/cache/queue, private storage, and verified PHP upload limits for the 20 MB Livewire document ceiling.
- Confirmed the private Drive adapter is disabled until office credentials and a restricted folder are supplied. Local HTTP fakes cover token refresh, upload/download/delete, resumable upload, replacement cleanup, and failure behavior; they do not certify Google quota, ACL, or token rotation.
- Confirmed the session QR terminal has secure-context/camera permission feedback, camera selection, scan locking, manual fallback, and separate Caregroup/Fellowship persistence. Real phone camera behavior remains pending.

### Fresh evidence

| Check | Result |
| --- | --- |
| Full Pest under available PHP 8.5.11 | **351 passed / 2,245 assertions / 131.02s** |
| Staging-sensitive document/QR/bulk/voucher/security/UAT/role slice | **56 passed / 334 assertions / 31.15s** |
| `composer validate --strict` | Passed |
| `composer audit --locked --no-dev` | **0 advisories** |
| `npm audit --omit=dev` | **0 vulnerabilities** |
| `npm run build` | Passed; optional Fontaine notice only |
| Pint | Passed |
| Isolated UAT migration status | All migrations `Ran` |
| Current authenticated browser | Super Admin technical routes 200; representative scholarship routes 403 |
| Production deployment | Not performed |

### Exact staging actions still required

1. Provision a separate Hostinger staging subdomain/database and prevent public indexing or unauthorized access. Point only the Laravel `public/` directory at the web root; keep `.env` and `storage/app/private` outside it.
2. Set staging env values: `APP_ENV=staging`, `APP_DEBUG=false`, HTTPS `APP_URL`, unique `APP_KEY`, `SESSION_SECURE_COOKIE=true`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`, `FILESYSTEM_DISK=local`, and Drive credentials only after private-folder ACL approval.
3. Verify PHP 8.4 and extensions in Hostinger PHP Configuration. Confirm `upload_max_filesize >= 20M`, `post_max_size > 20M`, temp-storage capacity, storage permissions, MySQL access, `/up`, and HTTPS proxy behavior.
4. If persistent workers are unavailable, configure UTC cron with a tested non-overlapping database queue drain and `import:recover-stale-chunks --minutes=10`; inspect failed jobs and retry behavior. `schedule:list` currently has no registered tasks.
5. Create an encrypted `mysqldump` with `--single-transaction --routines --triggers --set-gtid-purged=OFF --no-tablespaces`, restore it into a newly named isolated database, compare critical rows/snapshots/metadata/vouchers, and run the synthetic end-to-end workflow. Keep keys and passphrases outside Git.
6. Configure the office Google account, restricted Drive folder, OAuth refresh token, and real failure tests; use two synthetic students to prove owner isolation and never expose provider links.
7. Test all three QR contexts on HTTPS phones: permission denial, camera selection, successful scan, duplicate, expired session, invalid QR, unauthorized scanner, and confirmation that Caregroup/Fellowship never credit Gratis hours.
8. Obtain written policy decisions for Updating thresholds/exceptions, Gradeslip/Old COR verification, late submissions, document retention/authenticity, reviewer authority, and voucher redemption/expiry/reissue.

### Current blockers

The workspace has no PHP 8.4 binary, no `mysqldump`/`mysql` client, no Hostinger account/plan access, no Google OAuth credentials/private Drive folder, and no physical mobile devices. The local `attendance_grc` database also has one pending migration and was deliberately left untouched. Production release criteria are not satisfied.

## H-30 — Super Admin full authority correction (2026-11-09)

### Delivered

- Restored Super Admin to full-system authority: one `superadmin` primary role with all current technical and scholarship permissions. Existing accounts receive the permissions through an additive idempotent migration; fresh seeds use the same matrix. No users, records, or old migrations were deleted.
- Replaced the old technical-only navigation boundary with grouped full navigation. Super Admin now has Overview, Scholarship Operations, and System Administration, including the existing deep links for scholars, duties, attendance, requirements, Updating, Renewal, vouchers, settings, people, roles, teams, and logs. The shared recursive sidebar works for desktop and mobile branches.
- Removed the Super Admin deny middleware from document and scholarship route groups. The compatibility class remains pass-through so legacy references do not fail, while actual authorization still comes from permissions, policies, and component checks.
- Allowed Super Admin standard final Renewal approval alongside the Scholar Head. Added a separate Super Admin-only documented override requiring a reason, fresh evidence evaluation, immutable snapshot preservation, `ScholarshipOverrideDecision`, audit logging, and the existing unique voucher transaction. Assistant restrictions and Cell Leader record scoping remain enforced.
- Corrected the filtered bulk-approval cursor to use deterministic `id ASC` ordering instead of appending an ID order after the queue's `created_at` order. This prevents a 25-record chunk from advancing the cursor past a non-contiguous position and misreporting the remaining count.

### Browser evidence

Authenticated Browser Control testing used synthetic records in `attendance_grc_browser_uat`. The Super Admin grouped sidebar rendered; representative technical and scholarship destinations returned successfully; the Renewal review workspace showed current evidence, submitted snapshot, Decision controls, and the Super Admin override warning. Empty override submission produced the required validation message. Standard approval of the isolated eligible Renewal closed the review, removed it from the pending queue, and displayed one issued voucher in Vouchers. The isolated UAT database was reseeded immediately afterward. Desktop checks had no normal console/page errors; the earlier simulated 390px mobile check had no uncontrolled horizontal overflow. This is browser-simulated viewport evidence, not physical-device evidence.

### Verification

| Check | Result |
| --- | --- |
| Full Pest after authorization and cursor fixes | **355 passed / 2,284 assertions / 138.16s** |
| Pint | Passed |
| `composer run visible` and Vite build | Passed; optional Fontaine notice only |
| `composer validate --no-check-publish` | Passed |
| `composer audit --locked --no-dev` | Passed; no advisories |
| `npm audit --omit=dev` | Passed; 0 vulnerabilities |
| Isolated UAT migration status | All migrations `Ran` |
| `git diff --check` | No content error; pre-existing CRLF normalization warning only |

### Remaining blockers

Do not call this production-ready. Live staging still needs a real Google Drive OAuth refresh credential and restricted folder/ACL test, HTTPS physical-phone scans for all three attendance contexts, Hostinger PHP 8.4 plus required extensions and queue/cron behavior, an encrypted MySQL backup/restore rehearsal, and written Scholarship Office policy decisions. The current shell is PHP 8.5.11 without `ext-iconv`; the supported Composer/runtime target is PHP 8.4. No production deployment or production database operation was performed.
