# GOAL.md — Scholarship Management System

**Status:** Approved implementation direction; policy-dependent behavior remains configurable/pending review
**Version:** 0.3 — 2026-11-07
**Existing stack:** Laravel + Flux UI; existing QR-based gratis duty attendance  
**Decision owner:** Scholar Head / authorized scholarship office representative  
**Product perspective:** Scholar and developer; administrative procedures awaiting confirmation from Scholar Assistant

## G-01 — Product goal

Extend the existing QR-based scholarship attendance system into a **semester-based, paper-light Scholarship Management System** that consolidates requirements, progress, eligibility, updating, renewal, approvals, and enrollment vouchers.

**Protect the currently working gratis duty attendance workflow.** Implement new functions as additive modules and adapters unless a separate, tested change is expressly approved.

The primary business result is **less repetitive checking and encoding for the Scholar Assistant and Scholar Head**, without losing accountability or evidence of decisions.

## G-02 — Non-negotiables

1. The current gratis QR scanner, time-in/time-out and duty-hours process must continue to work as it does today.
2. A single scholar identity / existing student QR can be used across three authorized attendance contexts; do **not** create three student identities or require a new QR for each context.
3. Support three mobile-phone terminal contexts: **gratis duty**, **caregroup**, and **fellowship**.
4. Provide distinct **Midterm Updating**, **Finals Updating**, and **Semester Renewal** applications, driven by a shared requirements engine rather than three competing sets of rules. Assistant and Scholar Head configure/publish schedules; each Updating submission window lasts **exactly 7 calendar days**, while Renewal is scheduled to coincide with enrollment (no assumed fixed duration).
5. Make requirement progress visible to scholars; expose a consolidated review and approval queue to the Assistant and Head. **Updating checklist**: gratis hours, fellowship, caregroup, devotion. **Renewal checklist**: old COR, gratis hours, fellowship, caregroup, gradeslip. Do not silently include devotion in Renewal.
6. Store routine attendance, devotion and application data as structured database records. **Renewal Gradeslip and Old COR are the two proposed permitted document uploads**, stored privately in an office-controlled Google Drive via a Laravel authorization gateway. Never use public/anyone-with-link sharing or disclose folder links. Upload limits, storage quota, retention, and alternate in-person verification are subject to office policy.
7. A student-entered grade is **not** an official verified grade. Verification must refer to an authorized source or in-person official document check.
8. Voucher issuance is controlled, unique, traceable, and tied to a successful renewal approval; exact business rules remain pending.
9. Protect student and grade data through scoped access, audit trails, reasonable retention, and recoverable backups.
10. Design for a constrained Hostinger plan: no mandatory permanent workers or persistent renewal-document files on Hostinger. Use Drive storage for approved Gradeslip/COR PDFs or images, with bounded request size, temporary file cleanup, quota monitoring, and off-host backups.

## G-04A — Engineering execution status (2026-11-07)

- Existing repository inspection is complete. The existing `AttendanceTerminalService` and Gratis attendance path are preserved as the compatibility boundary.
- The current worktree already contains user-owned partial rule, dashboard, document-hardening, and test changes. They remain in place; no reset, checkout, clean, or overwrite was performed.
- Existing defaults are locked for regression coverage: 60 verified Gratis hours, 4 Fellowship attendances, 8 Caregroup attendances, 4 verified devotion months, and GWA `<= 2.50`.
- A staged additive implementation plan is being executed in dependency order. Unconfirmed office policies remain pending/configurable and cannot auto-approve incomplete applications.

## G-03 — Users and responsibilities

| Persona | Intended responsibility | Scope / safeguards |
| --- | --- | --- |
| Super Admin | Technical administration, role/permission configuration, system integrity | No implicit need to read every grade unless explicitly authorized |
| Scholar Head | Set periods/rules; handle exceptional decisions; authorize final renewal | Scholarship program scope; final decision policy to confirm |
| Scholar Assistant | Student records, verify grades/requirements, process routine updating and renewal review | Scholarship program scope; cannot bypass final-approval policy |
| Employee | Assigned department staff: scan scholar gratis QR, create/manage authorized duty schedules, monitor assigned scholars | Assigned departments only; employee has no scholar QR or gratis-hours balance by default |
| Cell Leader | Run caregroup attendance; verify assigned scholars' devotions | Assigned caregroup and students only |
| Pastor | Schedule/oversee fellowship and assign authorized fellowship scanners | Leaders/sessions under that pastor only |
| Fellowship scanner (assignment, not necessarily a global role) | Scan fellowship attendance | Only explicitly assigned fellowship sessions |
| Scholar / Student | View QR, progress, requirements, grades, applications, decision and voucher | Own records only |

Each account must have exactly one primary system role. Scholarship Head and Assistant accounts use the `admin` primary role plus the `scholarship_position` designation (`scholar_head` or `assistant`); legacy scholarship role names remain readable during migration but are no longer assigned to new accounts. Permissions and record scope still constrain every operation.

## G-04 — Desired student journey

1. Student signs in and sees one dashboard for the active semester: 60-hour gratis duty target, fellowship, caregroup, devotion, academic grades, and requirement status.
2. Current gratis scanner records duty as before. Authorized leaders use the same student QR for caregroup/fellowship session attendance.
3. Devotion compliance is digitally verified by a scoped Cell Leader (without notebook photos by default).
4. Student may encode subject-level grades and submits a gradeslip (and old COR at renewal) to a private document gateway. Assistant inspects the submitted document and verifies against the office-approved authenticity process, which may include inspecting an official physical or registrar source. A student-uploaded image alone is not inherently authenticated proof; no unsupported auto-trust of self-reported grades.
5. Assistant/Head publish a 7-calendar-day Midterm or Finals Updating window. During that window, student sees the four Updating checklist items (**gratis, fellowship, caregroup, devotion**) with their recorded and verified progress, then applies without re-uploading attendance evidence. Updating verifies configured **progress thresholds**, not necessarily full semester completion.
6. Renewal is opened by Assistant/Head on dates aligned with enrollment (duration is office-configurable). Its checklist is **old COR, gratis, fellowship, caregroup, gradeslip**. Student submits the two document files through an authenticated Laravel form; private Google Drive stores them under the office-controlled account. System evaluates configured completion thresholds and staff-verified document/grade evidence before authorized approval; devotion is *not* part of Renewal unless office policy changes.
7. Approved renewal results in a unique voucher record rendered on demand in the student's dashboard, subject to the office's issuance/redemption policy.

## G-05 — Desired Assistant / Head journey

- Set and publish Midterm/Finals Updating windows (7 calendar days) and Enrollment-linked Renewal dates with role-scoped permissions; monitor open/close and overdue queues.
- Work from **one queue** with filters for cycle, semester, eligibility, missing evidence, grade-verification status, and exceptional cases.
- See a **single student review screen** with recorded progress, source-of-truth drill-down, grades by subject, verification history, and current application status.
- Confirm only what genuinely requires human review: documentary grades, devotion exceptions, attendance corrections, overrides, and disputed cases.
- Allow safe batch actions **only for cases that pass the same server-side rules as individual actions**; every decision is attributed and auditable.
- Head can view verified grades and recorded verifier/source, approve or reject renewal based on policy, and review exceptions without re-encoding requirements.
- Never approve an application solely because a UI badge says “complete”; the backend re-evaluates eligibility at the approval boundary.

## G-06 — Functional scope (candidate release)

### Must-have
- Academic semester, enrollment-linked renewal, and scheduled application-cycle configuration with enforced 7-day Updating windows.
- Configurable requirement rules with immutable version or snapshot for each submitted application.
- Student dashboard, progress, requirements, status history.
- Existing gratis attendance integration (read-only adapter where possible).
- Department staff assignments, scholar duty scheduling (weekly calendar + roster), schedule conflict checks, planned-versus-actual hours, and Head/Assistant oversight. Employees have login accounts but are **not** QR-bearing scholars solely by virtue of this role.
- New session-based caregroup and fellowship scanners using existing student QR identity.
- Cell Leader devotion verification, with an auditable count/date basis.
- Grade submission/verification module and **private Google Drive-backed Gradeslip uploads**; no student portal dependency; authorized staff verify evidence.
- Old COR upload and verification register for Renewal, with private Google Drive storage and a possible in-person exception if office policy permits.
- Updating and renewal applications with explicit statuses and approval permissions.
- Consolidated Assistant/Head review queue, filtered/batched safely.
- Voucher issuance, viewing/printing, validation, and redemption/voiding if required by policy.
- Authorization, audit trail, exports, backup and retention procedures.

### Pending discovery / not silently assumed in scope
- Exact Midterm vs Finals minimum progress requirements (four Updating categories confirmed, threshold still TBD).
- Who may publish a cycle when both Head and Assistant can set dates, and how Enrollment dates are finalized.
- Acceptable old COR and gradeslip documents, their reference semesters, and whether digital verification without retaining the original is permitted.
- Exactly which attendance and devotion counts are required, and whether makeup/excused attendance is allowed.
- Grade scale, GWA calculation, acceptable evidence, handling of INC/DRP/failed subjects.
- Voucher monetary value, printing format, expiry, redemption party, and reissue rules.
- Current administrative authority split between Scholar Head and Assistant.
- Violation, faction quota, penalty, or separate community service tracking **if** the office confirms these are needed. Do not count these as gratis hours without an explicit rule.

## G-07 — Success criteria (acceptance-oriented)

- [ ] Existing gratis QR scans, time-in/time-out, and prior duty-hour totals pass regression checks after deployment.
- [ ] Each new attendance scan is attributed to an authenticated, appropriately assigned scanner and a valid session; repeat scans do not create duplicate attendance.
- [ ] Student sees correct requirement progress for the selected semester and can inspect where totals came from.
- [ ] Midterm and Finals Updating each open for **7 calendar days**, enforce date/time checks server-side, and show all four checklist categories. Renewal follows the office-set enrollment window and shows the five-item checklist.
- [ ] Attendance evidence is drawn from system records without re-uploaded attendance sheets; Old COR/Gradeslip use private, scoped document storage with staff verification.
- [ ] Updating eligibility can be configured independently from renewal completion, and a changed rule does not rewrite historical approved decisions.
- [ ] Unverified or subsequently corrected grades cannot silently satisfy a verified-grade renewal rule.
- [ ] Assistant can process routine reviews from a queue; Head can make documented final renewal decisions.
- [ ] Unauthorized viewers cannot access another student's grades, application, or voucher.
- [ ] Each approval, grade verification, correction, exception, voucher issuance/redeem/void action has actor, time, reason/context, and before/after reference as appropriate.
- [ ] Routine attendance, devotion, updating and voucher operations do not need uploads; **Renewal only** permits private Old COR/Gradeslip uploads, with documented limits, retention, secure preview and no public Drive links.
- [ ] A backup-and-restore drill and at least one complete test cycle (updating → renewal → voucher verification) succeed on a staging environment.

## G-08 — Delivery boundaries

Do **not** replace the existing working gratis attendance flow, rewrite the application in another framework, add unnecessary storage services, assume official grade data is available online, or build an automatic approval policy that has not been approved by the scholarship office.

This file describes **product intent**. Implementation contracts and test criteria are in `SDD.md`; current decisions, blockers, and next actions are in `HANDOFFS.md`.

## G-09 — v0.3 scope clarification: private Drive evidence and department schedules

**KNOWN (product owner intent):** Students should submit their own **Gradeslip and Old COR** through the Laravel Renewal UI; no student may browse another student's documents or the scholarship office's Drive. **Proposed technical solution:** one office-controlled OAuth-connected Google Drive (or a permitted Google Workspace shared drive), with files kept restricted. The app owns student-facing access controls: owner-only scholar preview/download and specifically authorized Assistant/Head review. Do not embed Drive webViewLink, Google folder URL, raw file IDs or OAuth tokens in student pages. Staff authorization is per action and audit-logged.

**Department schedules:** Scholar Head or Assistant assigns Employee accounts to departments. An Employee can propose/publish duty shifts only for their assigned departments, if the office confirms publishing rights. Students see their shifts; Head/Assistant see all departments. Scheduled hours never count toward the 60-hour requirement without actual verified gratis scans.

**TBD:** Office-owned Drive account availability; Google Workspace vs personal account; upload policy/size/type, document terms, document authenticity checks, who may retain or delete, retention period, whether student may replace after submission, department shift publishing and unscheduled-scan rules.

## G-10 — Implementation verification update (2026-11-07)

The staged additive implementation is integrated through the scoped rules, cycles, documents, schedules, attendance sessions, devotion verification, review queues, and voucher slices. The existing Gratis QR path and its `StudentComplianceService` semantics remain preserved.

- Default requirements remain exactly **60 Gratis hours**, **4 Fellowship attendances**, **8 Caregroup attendances**, **4 verified devotion months**, and **GWA <= 2.50**.
- Published rules are scoped by academic term and application purpose, and submitted Updating/Renewal records retain the selected rule ID plus an evaluation snapshot.
- Updating uses separate seven-calendar-day Midterm and Finals cycles. Renewal uses enrollment-linked configurable dates and the Old COR/Gratis/Fellowship/Caregroup/Gradeslip checklist.
- Private Renewal documents use a Laravel authorization gateway and storage adapter. Google Drive REST transfer is implemented but needs office credentials for live verification.
- Department assignments, duty schedules, session-based Caregroup/Fellowship scans, Cell Leader Devotion verification, centralized review, and unique voucher issue/redeem/void records are implemented with focused tests and audit events.
- Local verification: the focused implementation suites passed; all migrations ran; `composer run visible` completed; direct Pest passed **266 tests / 1,605 assertions** with a test-only 256 MB limit.
- The default 128 MB `artisan test` process still reaches `zipstream-php` during the cumulative spreadsheet test path. This is recorded as a test-process memory issue; production memory was not changed.
- Review hardening added fail-closed scoped-rule resolution and document storage, current-evidence approval rechecks, active scanner/enrollment checks, assignment-based scheduling, revoked-devotion correction, and a review queue that excludes drafts.

The remaining release gates are office policy confirmation, live Google Drive credentials/permissions, staging backup-restore and hardware/browser verification.

## G-11 — Comprehensive integration and staging-readiness verification (2026-11-08)

The implementation was exercised as an integrated system after the staged slices were completed. Existing user-owned changes, deleted-file state, and the dirty `packages/blaze` submodule were preserved; no reset, cleanup, destructive migration, or production-data operation was performed.

Verified locally:

- The exact default compliance contract remains **60 Gratis hours**, **4 Fellowship attendances**, **8 Caregroup attendances**, **4 verified Devotion months**, and **GWA <= 2.50**. The existing `AttendanceTerminalService` Gratis time-in/time-out path remains the compatibility boundary.
- Published rule sets are scoped by academic term, semester/purpose, and immutable published version. Updating and Renewal submissions retain the selected rule and evaluation snapshot; later rule publication does not rewrite historical approved applications.
- Assistant/Head Flux screens cover scoped period/rule management, attendance-session management, duty scheduling, review queues, document evidence, and vouchers. Students see planned duty shifts separately from actual verified Gratis progress.
- Caregroup and Fellowship session scans reuse the existing student QR identity but write only their own attendance records. Duplicate scans, unauthorized scanners, inactive/expired sessions, invalid assignments, and enrollment scope are rejected. Gratis scanning remains separate.
- Student, Employee, Cell Leader, Pastor, Assistant, Scholar Head, and Super Admin authorization paths are covered by the role/access test matrix. Browser verification directly exercised the authenticated Scholarship Assistant Flux pages for periods, duty schedules, and attendance sessions; camera hardware and every role's visual browser session still require staging verification.
- Renewal document access is owner/reviewer scoped. Legacy grade-slip records cannot satisfy the Renewal gradeslip evidence requirement by themselves, and Cell Leaders/Pastors cannot use document endpoints as reviewers. Failed or unconfigured Drive storage fails closed and does not mark evidence verified.
- The super-admin seeder no longer resets an existing password and requires `SUPER_ADMIN_PASSWORD` in staging/production. `.env.example` no longer contains a static application key.

Actual verification results:

- Focused period, duty, attendance-session UI tests: **8 passed, 25 assertions**.
- Security, attendance, rules, application, review, compliance, and voucher tests: **43 passed, 298 assertions**.
- Dashboard/application/security presentation tests: **25 passed, 125 assertions**.
- Role/security/attendance-session/application regression set: **29 passed, 250 assertions**.
- Full Pest with a test-only `256M` limit: **279 passed, 1,663 assertions, 93.71 seconds** on the final rerun.
- Full Pest at the default `128M` limit still fails in cumulative `maennchen/zipstream-php` spreadsheet processing at `File.php:334`; isolated spreadsheet tests at `128M` pass (**24 tests, 125 assertions**). No production PHP memory setting was increased.
- `vendor/bin/pint --dirty --format agent`, `composer run visible` (cache clear plus Vite build), and local migration status completed successfully. No pending local migrations remain.

This is not a production-readiness declaration. Release remains blocked by live Google Drive OAuth/ownership and ACL verification, staging backup/restore rehearsal, camera/HTTPS/mobile hardware checks, office decisions on thresholds and authority, document authenticity/retention, attendance/devotion exceptions, voucher expiry/reissue policy, and reconciliation of legacy requests that lack historical compliance snapshots.

## G-12 — Hostinger-style staging readiness verification (2026-11-08)

The staging-preparation pass preserved the existing dirty worktree and added only compatibility, integration-test, and operational-readiness corrections:

- The root Composer PHP constraint is now `>=8.3 <8.5`, matching the locked PhpSpreadsheet requirement. The target staging runtime is PHP 8.4.x with `ext-iconv` enabled; the local PHP 8.5.11 CLI cannot satisfy that lock and has no iconv extension.
- `.env.example` is a single non-secret configuration template. It includes the private Livewire temporary-upload disk, Drive placeholders, `SUPER_ADMIN_PASSWORD`, and optional `BLAZE_ENABLED`; it contains no usable key or OAuth secret.
- Livewire temporary uploads now allow PDF files, matching the existing Renewal Old COR/Gradeslip UI and service validation.
- Google Drive uploads use the documented `multipart/related` contract for files up to 5 MB and resumable uploads above 5 MB. Token refresh, download, delete, failure, replacement, and private no-store response behavior are mocked and regression-tested. Live OAuth, Drive ownership, ACL restrictions, quota, and token rotation remain unverified.
- All seven requested role dashboards have automated redirect/render/navigation coverage. The local browser session previously verified Assistant Flux pages; no physical camera or mobile HTTPS session was available.

Latest local evidence:

- Integrated scholarship/security matrix: **80 passed, 482 assertions**.
- Renewal/Drive/PDF boundary tests: **8 passed, 30 assertions**.
- Full direct Pest at test-only `256M`: **285 passed, 1,724 assertions, 93.48 seconds** on the final tree.
- Full direct Pest at `128M`: still reaches `vendor/maennchen/zipstream-php/src/File.php:334`; isolated `TeamManagementTest` plus `ManagedRoleUsersActionsTest` pass at **24 tests, 125 assertions**. No production PHP memory setting was changed.
- `composer validate --strict` passes. `composer check-platform-reqs --no-dev` fails locally only because PHP 8.5.11 violates the locked PhpSpreadsheet `<8.5` requirement and `ext-iconv` is unavailable. `composer audit --locked --no-dev` reports **55 advisories across 15 packages**, including one critical Laravel advisory; controlled dependency remediation is a release blocker.

The system remains **not production-ready**. Staging must still prove PHP 8.4/extensions, HTTPS/proxy/camera behavior, MySQL backup/restore, queue/cron operation, live private Drive OAuth/ACL behavior, and the office’s pending threshold, authority, authenticity, retention, exception, schedule-publication, and voucher policies.

## G-13 — Final local integration and dependency verification (2026-11-08)

The final local verification pass completed after the Student Updating UI and role-aware navigation changes. Existing work and the dirty `packages/blaze` submodule were preserved; no reset, cleanup, production-data operation, or destructive migration was used.

- The exact defaults remain **60 Gratis hours**, **4 Fellowship attendances**, **8 Caregroup attendances**, **4 verified Devotion months**, and **GWA <= 2.50**. Gratis scanning still uses the existing `AttendanceTerminalService`; planned duty hours never increase completed Gratis hours.
- The focused integration/security matrix passed **74 tests / 539 assertions**. Direct full Pest passed **289 tests / 1,793 assertions in 92.10 seconds** with a test-only `256M` limit.
- The direct `128M` full run still fails from cumulative test-process memory pressure; this run exhausted while rendering a compiled Blade view. The isolated spreadsheet suites passed **24 tests / 125 assertions at 128M**. Production PHP memory was not changed.
- Browser verification after the final asset build confirmed the Student Updating page at a mobile viewport has no horizontal overflow and no console/page errors. The authenticated Assistant pages and student portal were previously rendered through the real Flux UI; the remaining role passes are automated render/authorization coverage, not a claim of physical-device acceptance.
- The targeted frontend update removed the unused `@google/design.md` dependency, updated the compatible Vite/Tailwind toolchain, produced a successful production build, and reduced production-tree `npm audit` to **0 vulnerabilities**.
- `composer validate --strict`, Pint, frontend build, and local migration status passed. Composer remains blocked locally by PHP 8.5.11 versus PhpSpreadsheet's PHP <8.5 requirement and missing `ext-iconv`; the locked tree still reports **55 advisories across 15 packages**, including one critical Laravel advisory. No Composer lock upgrade was forced through the wrong runtime.

This remains a staging candidate, not a production-readiness declaration. Release still requires a PHP 8.4 staging runtime with required extensions, controlled Composer remediation, backup/restore rehearsal, live Google Drive OAuth/ACL testing, HTTPS/mobile camera testing, and scholarship-office policy sign-off.

## G-14 — Controlled dependency remediation and final compatibility verification (2026-11-08)

The audited Composer dependency set was upgraded under an isolated PHP 8.4.27 runtime built from the official PHP 8.4.27 source. The repository's existing `>=8.3 <8.5` PHP constraint was preserved; no `--ignore-platform-reqs`, advisory suppression, production memory change, reset, cleanup, or production-data operation was used.

- The isolated runtime includes the required `iconv`, cURL, DOM/XML, fileinfo, GD, mbstring, mysqli/PDO MySQL, PDO SQLite, ZIP, OpenSSL, and Intl extensions. Composer `check-platform-reqs --no-dev` passes under PHP 8.4.27.
- The controlled lock update resolved the audited vulnerable packages without a major-version jump: Laravel Framework 13.40.0, Fortify 1.41.0, Livewire 4.4.8, Guzzle 7.16.1, PSR-7 2.13.2, CommonMark 2.10.7, Flysystem 3.36.0, Excel 3.1.70, PhpSpreadsheet 1.30.7, Symfony security releases (8.1.10/8.1.11, including YAML), Passkeys 0.2.1, and WebAuthn 5.3.12.
- `composer validate --strict`, optimized autoload/package discovery, and both full and `--no-dev` Composer audits pass; the audit now reports **0 security vulnerability advisories**. Production `npm audit --omit=dev` remains at **0 vulnerabilities**.
- The final full Pest suite passes under PHP 8.4.27 with a test-only 256 MB limit: **291 tests, 1,805 assertions, 92.79 seconds**. Focused role/security tests pass **18 tests / 93 assertions** after updating three Livewire test expectations to assert the current 404 response behavior for scoped `ModelNotFoundException` actions; authorization remains fail-closed.
- The full cumulative 128 MB run still terminates at the test-process memory boundary during `TeamManagementTest`; the isolated team/managed-role slice passes **24 tests / 125 assertions** at 128 MB. No production PHP memory setting was increased.
- Pint, migration status, `composer run visible`, Vite production build, browser route smoke checks, and mobile student Flux UI checks pass. Browser verification confirmed the admin attendance-session route and key staff pages, plus seven student portal pages, with no server-error content or console/page errors.

The application remains a staging candidate rather than a production-readiness declaration. Staging must use PHP 8.4 with the required extensions, repeat the lockfile audit, rehearse encrypted MySQL backup/restore, configure and live-test private Google Drive OAuth/ACL ownership, validate HTTPS/mobile camera behavior, and obtain the outstanding scholarship-office policy decisions.

## G-15 — UI cohesion implementation and final verification (2026-11-08)

The UI cohesion pass was completed without resetting the dirty worktree, discarding existing scholarship slices, changing attendance/document/voucher business logic, or introducing new frontend dependencies.

- The permission-filtered sidebar now presents a collapsible hierarchy for Overview, Scholar Management, Department & Duty Management, Attendance Management, Scholarship Requirements, Updating, Renewal, Configuration, People & Access, My Scholarship, and Employee Work. Existing routes and permissions remain the source of truth. Global Search now indexes leaf navigation entries safely under the hierarchy.
- The Scholarship Head/Assistant dashboard has an actionable review center for Updating, Renewal, document verification, Gratis exceptions, and incomplete compliance. Each card links to the existing authorized queue or filtered workspace.
- The Student dashboard now uses the active published rule set for Fellowship, Caregroup, Devotion, and GWA targets, while retaining the defaults of 60 Gratis hours, 4 Fellowship attendances, 8 Caregroup attendances, 4 verified Devotion months, and GWA <= 2.50. It exposes next actions and keeps planned duty hours distinct from completed Gratis hours.
- Employee, Cell Leader, and Pastor surfaces now provide focused role workspaces for scanners, duty/attendance context, Caregroup/Devotion verification, and Fellowship/session work without exposing unrelated administration. Existing server-side authorization and QR context separation remain unchanged.
- Automated role/dashboard/navigation coverage and the affected navigation regression tests pass. The final full Pest run under PHP 8.4.27 with a test-only 256 MB limit passed **298 tests / 1,900 assertions / 97.19 seconds**. The focused role/dashboard suite passed **31 tests / 445 assertions** and the navigation regression set passed **11 tests / 61 assertions**.
- `vendor/bin/pint --dirty --format agent`, `composer run visible`, the Vite production build, `composer validate --strict`, `composer check-platform-reqs --no-dev`, both Composer and npm production audits, and `php artisan migrate:status` passed. Composer and npm reported zero known advisories/vulnerabilities; all migrations report `Ran`.
- Browser Control verified the real Flux Student portal at mobile and desktop viewport sizes. The corrected sidebar rendered without Alpine/page/console errors, the student next-action links and configured requirement cards were present, body width stayed within the viewport, and a collapsible navigation branch opened correctly. The current browser session is authenticated as Student, so protected role pages were not falsely claimed as visually checked in that session; automated role render/authorization coverage remains the evidence for those pages.

This is still a staging candidate, not a production-readiness declaration. Remaining gates are live Google Drive OAuth/ownership/ACL testing, encrypted staging backup/restore rehearsal, HTTPS/mobile camera validation on physical devices, hosting queue/cron checks, and scholarship-office decisions on pending thresholds, authority, document authenticity/retention, attendance/devotion exceptions, and voucher expiry/reissue. The known 128 MB cumulative test-process limitation remains an environment/test configuration issue; no production PHP memory requirement was increased.

## G-16 — Unified application review workspace verification (2026-11-08)

The existing Updating and Renewal approval queues now use a shared, read-only review context without adding routes, permissions, migrations, or duplicate workflows. Opening a record loads the student identity, term/purpose, scoped published rule version, immutable submitted compliance snapshot, current compliance evidence, Renewal document statuses, and the existing decision controls.

- Updating and Renewal review modals now separate **Application summary**, **Submitted snapshot**, **Current evidence** or **Evidence & documents**, and **Decision** sections with keyboard-visible tab focus, mobile-safe horizontal tab scrolling, return-to-queue actions, and existing permission-gated approval/rejection/document-verification methods.
- Submitted rule/evaluation snapshots are displayed as historical evidence and are never replaced by current recalculation. Missing or malformed snapshots are labeled unavailable/incomplete instead of being treated as policy-pending evidence. Current attendance status respects pending verification, and Renewal academic evidence is sourced from the request's verified Renewal Gradeslip document rather than a legacy grade-slip row. Renewal document links continue to use the protected `scholarship.documents.file` route; underlying Drive URLs remain hidden.
- `tests/Feature/ScholarshipReviewWorkspaceTest.php` verifies both queue contexts, scoped rule versions, immutable snapshot status, malformed snapshots, verification-aware attendance state, historical version retention, configured default requirement targets, and protected Renewal document status context. Existing review, role, dashboard, and security tests remain green.
- Final local verification: full Pest under PHP 8.4.27 with a test-only 256 MB limit passed **303 tests / 1,929 assertions / 100.16 seconds**. The focused review, workflow, dashboard, role, and security suite passed **34 tests / 433 assertions**. Pint, `composer run visible`, Vite production build, and `git diff --check` passed; the only diff-check output is the pre-existing CRLF normalization warning for `resources/views/livewire/system-settings.blade.php`.
- Browser Control rendered the authenticated Super Admin dashboard and both Updating/Renewal queue pages at desktop and mobile viewport settings with no console/page errors, no server-error content, and no horizontal overflow. The current browser session did not provide an authenticated pending reviewer record for a live modal click-through; Livewire/Pest coverage is the evidence for the selected-record workspace.

The system remains a staging candidate, not production-ready. Live Google Drive OAuth/ownership/ACL behavior, encrypted backup/restore rehearsal, HTTPS/mobile camera hardware behavior, hosting workers, and outstanding scholarship-office policies remain release gates. The cumulative 128 MB test-process limitation remains an environment/test configuration issue; production memory was not increased.

## G-17 — Authenticated Updating/Renewal browser UAT and review hardening (2026-11-08)

The Assistant and Scholar Head workflows were exercised through the real Flux UI using an isolated `attendance_grc_browser_uat` database. `BrowserUatScholarshipSeeder` is opt-in, restricted to local/testing environments, repeatable, and contains synthetic scholars covering complete, incomplete Gratis, pending attendance, missing Devotion verification, pending documents, rejected documents, and eligible Renewal scenarios. No production-like database was modified.

- Assistant UAT covered dashboard workload links, Updating and Renewal queues, search, status filters, review tabs, submitted snapshots, current evidence, document status, rejection validation, correction/rejection actions, blocked approval for incomplete Gratis evidence, eligible Updating approval, and return-to-queue behavior.
- Scholar Head UAT covered final Renewal approval, voucher issuance, audit records, student dashboard voucher visibility, and blocked approval when mandatory document evidence is unavailable. Assistant final Renewal approval remained hidden and unauthorized server actions remained protected.
- Browser checks covered desktop and browser-simulated mobile viewports, modal bounds, keyboard focus trapping, loading/confirmation states, empty/filter states, protected document preview behavior, no uncontrolled horizontal overflow, and no current console/page errors. The browser's existing zoom means reported mobile dimensions are CSS-viewport simulations, not physical-device verification.
- Protected document verification now fails closed when the private object is missing or unavailable; rejection with a review reason remains possible so an invalid submission can be corrected. Verified synthetic PDFs returned through the protected endpoint in the local testing adapter; missing objects returned 404. No live Drive OAuth or direct Drive URL was used.
- The Renewal queue exposes only statuses that its pending-review query can actually return. Historical approved/rejected records remain available through existing records views.
- The student dashboard surfaces an approved current-term Renewal voucher without changing voucher issuance or redemption behavior. Configured rule targets and the default 60/4/8/4/GWA 2.50 requirements remain unchanged.

Focused browser-UAT, review, private-document, dashboard, and seeder tests passed **18 tests / 90 assertions** after the final document-review correction. The final available PHP 8.5.11 CLI Pest run passed **312 tests / 2,011 assertions / 126.36 seconds** under the existing test-only `256M` limit. The isolated PHP 8.4.27 binary documented in the prior compatibility handoff was unavailable for this rerun; PHP 8.4 remains the supported staging target. Pint, `composer run visible`/Vite, migration status, Composer validation/audit, and npm production audit passed; `git diff --check` retained only the pre-existing CRLF normalization warning for `resources/views/livewire/system-settings.blade.php`. The application remains staging candidate only: live Google Drive credentials/ACLs, real camera hardware/HTTPS, backup/restore rehearsal, and office policy decisions are not inferred from this local UAT.

## G-18 — Operations navigation, readiness, and bulk-review verification (2026-11-08)

The operations slice is complete and additive. Existing routes, Livewire components, approval services, document endpoints, permissions, snapshots, attendance contexts, and voucher lifecycle were preserved.

- Non-Super Admin roles now receive a short flat task list. Scholarship Head and Assistant see Dashboard, Scholars, Gratis Duty, Attendance, Requirements, Applications, Vouchers, and permission-filtered Administration links. Super Admin receives grouped technical-only navigation; the scholarship operator role does not receive System Settings, Roles, Permissions, User Access, or administrator credentials.
- Updating and Renewal queues expose read-time readiness categories: Ready, Needs attention, Awaiting verification, and Incomplete. Readiness is derived from the application's scoped published rules and current verification evidence; it does not mutate immutable submitted snapshots or introduce frontend hardcoded thresholds.
- Bulk approval supports ready records on the current page or across the current filtered scope. The server rechecks authorization, current filters, scoped rule version, current evidence, locks, audit logging, idempotence, and per-record conflicts. Updating follows existing Assistant/Head policy; final Renewal approval remains Head-only and issues at most one voucher per approved request. Bulk document verification, deletion, voiding, and reissue were intentionally not added.
- The opt-in browser-UAT seeder now clears only vouchers tied to its synthetic renewal requests when resetting them to pending, so repeated isolated UAT runs cannot leave an issued voucher attached to a pending request. The seeder remains local/testing-only and does not target production data.

Final verification:

- Full Pest under isolated PHP 8.4.27 with test-only 256M: **325 passed / 2,041 assertions / 118.28 seconds**.
- Full Pest under isolated PHP 8.4.27 with 128M: **325 passed / 2,041 assertions / 117.19 seconds**. The previously observed zipstream-php cumulative allocation failure is not reproducible on the current compatible runtime/tree; no production memory increase was made.
- Focused navigation/seeder/session regression slices: ScholarshipOperationsNavigationTest **4 passed / 36 assertions**; Employee/RestrictedAdmin/ScholarshipSessionAttendance **18 passed / 95 assertions**; BrowserUatScholarshipSeederTest **2 passed / 23 assertions**.
- vendor/bin/pint --dirty --format agent, composer run visible/Vite production build, composer validate --strict, PHP 8.4 composer check-platform-reqs --no-dev, Composer locked no-dev audit, npm production audit, migration status, and git diff --check completed. Composer and npm report zero advisories/vulnerabilities; all migrations report Ran. The only diff-check output remains the pre-existing CRLF normalization warning for resources/views/livewire/system-settings.blade.php.
- Browser Control exercised the isolated Head UAT dashboard, Updating queue, Renewal queue, review tabs, protected document links, bulk confirmation/focus trapping, readiness filtering, empty voucher state, mobile-simulated modal bounds, and horizontal-overflow checks. No console/page errors were recorded. The CSS viewport was browser-simulated and is not physical-device evidence.

The system remains staging candidate only. Live Google Drive OAuth/ACL ownership and failure recovery, encrypted staging backup/restore, real HTTPS camera behavior, hosting worker/cron operation, and scholarship-office policy decisions remain external release gates.

## G-19 — Compliance aggregation and resumable bulk-approval optimization (2026-11-08)

The first performance optimization slice is complete without changing scholarship policy, approval authority, immutable snapshots, QR/attendance behavior, document authorization, voucher lifecycle, or production PHP memory requirements.

- `StudentComplianceService::incompleteUpdatingComplianceCount()` now evaluates the dashboard's active-scholar Updating readiness with bounded aggregate queries for verified Gratis hours, past Fellowship attendance, Caregroup attendance, and Devotion months. A pending approval policy returns the same incomplete result without loading scholar history. The dashboard passes scholar IDs rather than loading every scholar model and invoking a full checklist per scholar.
- Final approval remains fresh and authoritative: `ScholarshipReviewService::approveUpdating()` and `approveRenewal()` still lock each application, verify the immutable scoped rule/snapshot, recalculate current evidence, authorize the actor, audit the result, and issue at most one Renewal voucher. The aggregate is not an approval source.
- Bulk service lookup now preloads the selected records once instead of issuing one finder query per ID. The Livewire review queue processes approval selections in resumable 25-record chunks, preserves cumulative approved/skipped reasons, and exposes a Continue action after each request. Every chunk still re-scopes readiness and every record still uses the locked single-record approval path.
- Review readiness now receives the current checklist and current snapshot from one compliance evaluation, avoiding a second full checklist rebuild for the same record during queue evaluation.

Measured isolated synthetic benchmarks (`RUN_SCHOLARSHIP_BENCHMARKS=1`, SQLite `RefreshDatabase`, Livewire dashboard component):

| Size | Dashboard queries | Dashboard time | Bulk queries | Bulk time | Bulk result |
| ---: | ---: | ---: | ---: | ---: | --- |
| 50 | 34 | 706.95 ms | 763 | 240.83 ms | 12 approved / 38 skipped |
| 100 | 34 | 209.74 ms | 1,528 | 511.29 ms | 25 approved / 75 skipped |
| 300 | 34 | 126.17 ms | 4,578 | 1,594.19 ms | 75 approved / 225 skipped |
| 500 | 34 | 185.80 ms | 7,628 | 2,385.64 ms | 125 approved / 375 skipped |
| 1,000 | 34 | 267.50 ms | 15,253 | 5,079.00 ms | 250 approved / 750 skipped |

The dashboard query count remained constant across the synthetic sizes. The benchmark includes application boot/render overhead and SQLite, so its wall-clock values are directional rather than a Hostinger/MySQL SLA. A separate isolated UAT comparison for the same seven synthetic scholars changed the dashboard hot path from 79 queries/2,032.67 ms to 8 queries/24.18 ms; this is a before/after diagnostic, not a production load test. Bulk benchmark results include fresh evidence checks, transaction/lock work, audit rows, and mixed partial failures; the UI additionally bounds interactive work to 25 records per request.

Focused regression coverage now includes batched-vs-per-scholar compliance equivalence with a bounded query assertion, resumable bulk chunk processing, partial approval, stale evidence, final Renewal authority, retry behavior, and one-voucher idempotence. The opt-in benchmark file is not registered in the default suite unless explicitly enabled.

Remaining scale gates are a PHP 8.4/MySQL staging run with production-like indexes, concurrent multi-process approval testing, real Hostinger request limits, and office-sized browser selections. No production deployment or production-data benchmark was performed.

### Final verification update

- Full local Pest suite: **328 passed, 2,065 assertions, 115.58 seconds** on the current PHP 8.5.11 CLI with test-only 256 MB configuration. Focused compliance/readiness/review/bulk coverage: **18 passed, 79 assertions**. Opt-in synthetic benchmark: **10 passed, 15 assertions**.
- `vendor/bin/pint --dirty --format agent`, `composer validate --strict`, locked Composer audit, production npm audit, migration status, and `composer run visible` all completed successfully. The visible build completed with only the optional Fontaine optimization notice.
- Authenticated browser smoke passed for the synthetic Scholarship Head on the Updating queue at desktop and simulated 390px mobile widths: navigation, readiness filters, queue rendering, no horizontal overflow, and no browser/page errors observed.
- The current CLI platform check remains environment-limited: PHP 8.5.11 is outside the locked PhpSpreadsheet `<8.5.0` constraint and the CLI lacks `ext-iconv`; the supported isolated PHP 8.4.27 runtime was previously verified. No production PHP memory setting changed and no production data was touched.

## G-20 — Single-primary-role authority correction (2026-11-08)

The role model is now explicit and server-enforced:

- `User::primaryRoleName()` returns a role only when the account has exactly one role. Ambiguous legacy assignments are treated as unresolved rather than granting the first role found.
- `admin` is the scholarship-operations role. Its optional `scholarship_position` distinguishes Scholarship Head from Assistant; only the Head position can finalize Renewal approval or issue/void a voucher.
- New and edited administrator accounts use one primary-role select. User Access uses one primary-role radio selection, and bulk/import paths reject multiple or conflicting role assignments. Ambiguous legacy accounts are not silently stripped.
- Unambiguous legacy `scholarship_head` and `scholarship_assistant` records are migrated to `admin` with the equivalent position. The migration is non-destructive for ambiguous records and logs their count for explicit reconciliation.
- Super Admin navigation is technical-only. Existing deep links remain permission-protected, while final Renewal and voucher issuance do not treat Super Admin as Scholarship Head automatically.

Focused role, navigation, onboarding, permission, and migration-compatible regression coverage currently passes **52 tests / 451 assertions**. No production deployment or production-data operation was performed.

## G-21 — Final role-architecture verification (2026-11-08)

The primary-role correction is verified against the complete local suite. Admin accounts now resolve to the Scholarship dashboard and operational navigation, Super Admin remains technical-only in navigation, and System Settings/Roles/Permissions/User Access remain protected from scholarship operators. Head-only Renewal final approval and voucher issuance remain enforced server-side.

- Full Pest suite: **341 passed / 2,118 assertions / 109.98 seconds** on the local PHP 8.5.11 CLI with the existing test-only 256 MB setting.
- Focused role/navigation/security compatibility slice: **43 passed / 333 assertions** after updating stale expectations to the primary-role contract.
- Pint, `composer run visible`/Vite, Composer validation, locked Composer audit, npm production audit, migration status, and `git diff --check` passed. Composer and npm reported no advisories; all migrations report `Ran`. The only diff-check output is the existing CRLF normalization warning for `resources/views/livewire/system-settings.blade.php`.
- The current shell is PHP 8.5.11; `composer check-platform-reqs --no-dev` correctly reports the locked PhpSpreadsheet `<8.5` constraint and missing CLI `ext-iconv`. This is an environment mismatch, not a test regression; PHP 8.4 remains the supported staging runtime.
- Local reconciliation found no users with multiple roles. No production deployment, reset, cleanup, or production-data operation was performed.

Release remains a staging candidate. PHP 8.4 staging verification, live integrations, backup/restore rehearsal, and explicit reconciliation of any ambiguous production legacy assignments remain required before deployment.

## G-22 — Primary-role and bounded filtered approval follow-up (2026-11-08)

The remaining filtered bulk-selection bottleneck is resolved without changing scholarship policy or approval authority. `ReviewQueue::selectAllFiltered()` now records only the database scope count and filter state; it no longer evaluates every application's compliance data or stores every ID in one Livewire request. Each `bulkApprove()` continuation reads and evaluates at most 25 candidates by ascending primary key, preserves cumulative results, and lets the existing `ScholarshipReviewService` perform final locked revalidation, audit logging, idempotent retries, and Head-only Renewal/voucher enforcement.

- Updating and Renewal queue controls explain the bounded review behavior and allow filtered selections with no client-side ID list. Manual page selections retain the existing behavior.
- Added regression coverage for a 26-record filtered scope, proving one request processes 25 records, the next resumes at the cursor, only the ready record is approved, and incomplete records remain pending.
- `Teams` was inspected and retained: it is used for team creation, memberships, current-team context, imports, sidebar switching, and Super Admin team boundaries. `department_head` was also retained because it scopes department terminal access, attendance logs, QR identity, and related portal behavior.

Verification after this slice: the bulk feature file passed **6 tests / 48 assertions**; the role/navigation/onboarding/authorization regression set passed **63 tests / 553 assertions**; and the full local suite passed **342 tests / 2,134 assertions / 122.15 seconds**. Pint, cache/view clearing plus Vite production build, Composer validation, locked Composer audit, npm production audit, and migration status passed. Composer/npm report no advisories; the build emitted only the optional Fontaine optimization notice. `composer check-platform-reqs --no-dev` remains environment-limited on PHP 8.5.11 by the locked PhpSpreadsheet `<8.5` constraint and missing CLI `ext-iconv`; PHP 8.4 remains the supported staging target. No production data or deployment target was touched.

Release remains a staging candidate. Live Google Drive/OAuth behavior, PHP 8.4/MySQL staging, concurrent approval processes, backup/restore rehearsal, and ambiguous legacy-account reconciliation in the real database remain release gates.

## G-23 — Authenticated role browser verification and final corrections (2026-11-08)

The corrected role architecture and scholarship operator experience were exercised through the real Flux/Livewire pages against the isolated `attendance_grc_browser_uat` database. `BrowserUatScholarshipSeeder` created only synthetic accounts and scenarios for complete requirements, incomplete Gratis hours, pending attendance, missing Devotion verification, pending/rejected documents, and an eligible Renewal request. No production database or real user credential was used.

- Super Admin login, dashboard, grouped navigation, administrator listing, and create/edit forms were verified. The form uses one primary-role select; Admin reveals Head/Assistant position, and changing away from Admin clears and hides that position. The current Super Admin menu still contains the established grouped scholarship tree as well as technical administration; its Renewal queue has no Head-only Approve control and server-side final Renewal authority remains position-gated.
- Scholarship Head login and flat operational navigation were verified. Scholars, Gratis Duty, Attendance, Requirements, Applications, and Vouchers all returned successfully. Updating readiness filters and `Select all ready in filters` worked in the UI with count-only selection and 25-record batch messaging. The Head opened the unified Renewal review tabs, inspected current evidence and the immutable submitted snapshot, approved the eligible synthetic Renewal, and received exactly one issued voucher. The student dashboard then displayed that voucher and complete progress.
- Assistant login and daily operational navigation were verified. Technical routes for System Settings, Administrators, and User Access returned expected 403 responses; Renewal final approval controls were absent. The Assistant reviewed a pending-document Renewal, saw current compliance versus document evidence, and could not approve it. A valid synthetic private PDF was served through the protected endpoint without exposing a Drive URL; a missing provider object failed closed with 404.
- Employee, Cell Leader, Pastor, and Student browser journeys were verified with their focused interfaces and access restrictions. Pastor schedule and scanner-assignment access was corrected through the existing permission matrix and a safe additive migration. Employee Gratis terminal behavior and the explicit distinction between scheduled and credited hours remained unchanged. Student QR, Updating, Renewal, Gradeslip, progress, voucher, and cross-student document isolation were verified.
- Browser-simulated mobile checks at a 390px target covered employee scanning, Head queues, Pastor scanner assignments, modals, tabs, filters, and overflow. The checked pages stayed within the document width and produced no normal console/page errors. This is CSS viewport simulation, not physical-device or camera evidence. Expected 403 responses generated browser resource warnings only for the intentionally denied requests.

Final verification after these corrections:

- Full Pest: **346 passed / 2,231 assertions / 128.72 seconds**.
- Focused role, navigation, security, attendance, documents, bulk approval, and UAT-seeder slice: **54 passed / 552 assertions**.
- `vendor/bin/pint --dirty --format agent`: passed.
- `composer run visible` and Vite production build: passed; optional Fontaine optimization notice only.
- `composer validate --no-check-publish`, Composer audit, and npm production audit: passed; zero advisories/vulnerabilities.
- The isolated UAT migration set is applied. The current shell is PHP 8.5.11; `composer check-platform-reqs --no-dev` remains environment-blocked by the locked PhpSpreadsheet `<8.5.0` requirement and missing CLI `ext-iconv`. No production PHP memory setting was changed.

Release remains a staging candidate. Live Google Drive OAuth/ACL ownership and recovery, real HTTPS camera behavior, physical device testing, PHP 8.4/MySQL staging, encrypted backup/restore, hosting worker/cron checks, and scholarship-office policy sign-off remain release gates.

## G-24 — Super Admin technical-only navigation freeze (2026-11-09)

The final navigation correction is complete and the UI structure is frozen for staging verification.

- Super Admin now receives only the grouped technical sidebar: Dashboard; Academic Year & Semester, System Settings, Teams, and Attendance Logs; plus Administrators, Employees, User Access, Roles, and Permissions. The existing collapsible/grouped sidebar is preserved.
- Super Admin no longer receives Scholars, Gratis Duty, Fellowship, Caregroup, Devotion, Updating, Renewal, Vouchers, scholarship attendance, duty scheduling, or scholarship review destinations in the sidebar.
- Global Search consumes the same permission-filtered navigation tree. Super Admin search for Fellowship returns no module; technical search for Roles returns the permitted destination.
- Super Admin effective permission checks deny scholarship operational namespaces and voucher management even if stale scholarship permission rows remain attached. The 24 scholarship-operation routes, protected document route, scholarship Livewire components, review services, and duty controls remain server-denied.
- Admin remains the scholarship-operations role. Head/Assistant Admin accounts retain the simple flat operational list; final Renewal approval and voucher issuance remain Scholarship Head-position-only. Teams, departments, attendance, snapshots, document privacy, bulk processing, configurable thresholds, and voucher protections were not removed or changed.

Verification:

- Authenticated browser walkthrough on isolated `attendance_grc_browser_uat`: Super Admin technical sidebar and representative technical routes returned 200; scholarship deep links returned 403; Assistant technical routes returned 403 with no final Renewal approval control; Head operational pages returned 200 with the approval action available for the Head workflow.
- Global Search browser check: Super Admin Fellowship query showed “No matching modules found”; Roles query returned the People & Access destination.
- Full local Pest: **351 passed / 2,244 assertions / 114.44 seconds**. The focused correction slice, Pint, visible cache clearing/Vite build, and route/middleware inspection also passed.
- Browser-simulated 403 console entries were limited to intentionally denied requests. No production database, credentials, deployment target, or scholarship production data was changed.

The next milestone is live staging verification only: private Google Drive OAuth/ACL and recovery, actual mobile QR scanning, Hostinger PHP 8.4 compatibility, hosting cron/queue behavior, encrypted database backup/restore, and scholarship-office policy sign-off. Production deployment remains out of scope.

## G-25 — Final authenticated browser acceptance and staging checklist (2026-11-09)

The final role and usability verification was completed against the isolated `attendance_grc_browser_uat` database using synthetic accounts and records only. No production database, production credentials, or deployment target was touched.

### Browser-verified role boundaries

- Super Admin now sees only the technical grouped navigation: Dashboard; Academic Year & Semester, System Settings, Teams, and Attendance Logs; Administrators, Employees, User Access, Roles, and Permissions. Scholarship operation labels are absent, Global Search follows the same filtered menu, and representative scholarship deep links return 403 without Renewal approval controls.
- Scholarship Head and Assistant both use the single `admin` primary role with their position field. Both received the flat operational navigation: Dashboard, Scholars, Gratis Duty, Attendance, Requirements, Applications, and Vouchers. Head approval controls were present only for the Head position; Assistant technical settings, administrator management, and final Renewal approval returned 403 or were not rendered.
- Employee, Cell Leader, Pastor, and Student each received focused menus and successful role journeys. Department/Gratis scanning, Caregroup/Devotion, Fellowship schedule/scanner management, Student QR/progress/Updating/Renewal/Grades, and cross-student document isolation were exercised. Unauthorized scholarship and private-document requests were denied.

### Browser-verified workflows

- Head opened Updating and Renewal queues, used readiness filters, reviewed student identity, current evidence, protected documents, immutable submitted snapshots, and decision history, then returned to the queue. An eligible synthetic Renewal was approved and exactly one voucher was issued; the student's dashboard displayed the updated status and voucher.
- Updating filtered selection displayed the count-only `4 matching records queued; checked in batches of 25` message. A ready synthetic record approved successfully. After its verified Gratis evidence was removed in the isolated database, filtered selection approved nothing; a manually selected stale record reported `0 approved; 1 skipped` with the current `0/60` verification reason. The 25-record cursor path, retry idempotence, audit rows, and final locked revalidation remain covered by the focused Pest suite; this browser dataset contained fewer than 25 ready records.
- The current defaults remained visible and effective: 60 verified Gratis hours, 4 Fellowship attendances, 8 Caregroup attendances, 4 verified Devotion months, and GWA <= 2.50. Planned duty hours did not credit Gratis hours, and immutable submitted snapshots were not rewritten by current-evidence changes.
- Valid synthetic private document content was served through protected local routes without exposing a provider URL. A missing provider object failed closed. Live Google Drive OAuth and ACL behavior was not simulated.

### Verification evidence

| Check | Result |
| --- | --- |
| Full Pest suite | **351 passed / 2,244 assertions / 117.22 seconds** |
| Focused role, navigation, authorization, onboarding, UAT, and bulk slice | **67 passed / 641 assertions / 22.52 seconds** |
| Pint | Passed |
| `composer run visible` and Vite production build | Passed; optional Fontaine notice only |
| `composer validate --no-check-publish` | Passed |
| Composer locked audit | **0 advisories** |
| npm production audit | **0 vulnerabilities** |
| Isolated UAT migration status | All migrations Ran |
| Browser checks | Desktop and simulated 390px mobile layouts; no uncontrolled overflow or normal page/console errors on successful pages |

The current CLI is PHP 8.5.11 and lacks `ext-iconv`; `composer check-platform-reqs --no-dev` therefore fails the locked PhpSpreadsheet `<8.5.0` PHP constraint and the QR package's iconv requirement. This is an environment mismatch, not an application regression. Validate staging with the supported PHP 8.4 runtime and required extensions. The only `git diff --check` output remains the pre-existing CRLF normalization warning for `resources/views/livewire/system-settings.blade.php`.

### Staging acceptance checklist

- [ ] Configure Google Drive OAuth/service credentials, verify private ownership/ACLs, protected viewing, upload failure recovery, replacement flow, and Student A/Student B isolation.
- [ ] Deploy staging over HTTPS and test physical phone camera permissions and all three QR contexts, including duplicate, expired-session, unauthorized-scanner, and invalid-assignment cases.
- [ ] Verify Hostinger PHP 8.4, required extensions, MySQL connectivity, queue workers, scheduler/cron, and scheduled jobs under staging load.
- [ ] Produce an encrypted MySQL backup, restore it into an isolated staging database, and verify migrations, roles, attendance, snapshots, documents, and voucher uniqueness.
- [ ] Obtain Scholarship Office decisions for thresholds, evidence exceptions, approval authority, document retention/authenticity, attendance/devotion exceptions, and voucher expiry/reissue policy.

This is a staging candidate and feature-freeze point, not a production-readiness claim. Production deployment remains out of scope.

## G-26 — Final staging preparation and validation audit (2026-11-09)

The feature-frozen application was audited for Hostinger-style staging without touching production data or introducing another module, redesign, business-rule change, or deployment action.

### Completed locally

- The deployment contract is explicit: `composer.json` requires PHP `>=8.3 <8.5`; PHP 8.4.x with `ext-iconv`, PDO MySQL, cURL, DOM/XML, fileinfo, GD, mbstring, OpenSSL, ZIP, and the remaining Composer platform extensions is the supported target. `.env.example` documents HTTPS, secure-cookie, database queue, private storage, super-admin secret, and opt-in private Google Drive staging overrides.
- Private document storage is fail-closed until the office-controlled Drive folder and OAuth refresh credentials are configured. Mock coverage passed for token refresh, multipart/resumable upload, download, delete, replacement cleanup, and token/upload failure paths. Real quota, ACL, refresh-token rotation, and outage behavior remain live checks.
- The existing Caregroup/Fellowship session terminal has secure-context checks, camera permission/error states, camera selection, duplicate-scan locking, and manual QR fallback. It still delegates attendance authorization and persistence to the existing service and never writes Gratis hours. Physical camera behavior remains unverified.
- Fresh local verification: full Pest **351 passed / 2,245 assertions / 131.02 seconds**; staging-sensitive document, QR/session, bulk, voucher, security, UAT, and role slices **56 passed / 334 assertions**; Pint passed; Composer validation and locked production audit passed with zero advisories; npm production audit passed with zero vulnerabilities; Vite production build passed with only the optional Fontaine notice.
- The isolated `attendance_grc_browser_uat` database reports all migrations `Ran`. A fresh authenticated browser read-only check confirmed the Super Admin technical sidebar, technical routes returning 200, and representative scholarship routes returning 403. No credentials or production data were used.

### Confirmed staging contract

- Web root must be Laravel `public/`; `.env`, `storage/app/private`, logs, and temporary uploads must remain outside the public document root. Only the intentional public storage link may be exposed.
- Staging must set `APP_ENV=staging`, `APP_DEBUG=false`, a unique `APP_KEY`, an HTTPS `APP_URL`, `SESSION_SECURE_COOKIE=true`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`, and `FILESYSTEM_DISK=local`. Enable `GOOGLE_DRIVE_ENABLED` only after private folder ownership and ACL verification; keep `BLAZE_ENABLED=false` until the staging build is accepted.
- Livewire permits 20 MB uploads, so Hostinger PHP settings must be verified at `upload_max_filesize >= 20M` and `post_max_size > 20M` (for example 24M), along with the plan's actual memory and execution limits. The local CLI currently reports 2M/8M and is not evidence of Hostinger capacity.
- The application currently registers no scheduled tasks. If the plan has no persistent worker, use explicit UTC Hostinger cron entries for a non-overlapping `queue:work database --stop-when-empty --tries=3 --timeout=180` drain and `import:recover-stale-chunks --minutes=10`; verify the plan permits the command, runtime, timeout, and overlap lock. Do not claim scheduler coverage until `schedule:list` and a real cron run are observed.

### Blocked external gates

- The current shell is PHP 8.5.11 with no `ext-iconv`; `composer check-platform-reqs` correctly fails the locked PhpSpreadsheet `<8.5` constraint and QR package iconv requirement. No PHP 8.4 binary is available in this workspace, so the full suite was not proven under the supported runtime.
- No Hostinger account/plan, PHP configuration panel, staging domain, HTTPS certificate, MySQL credentials, cron output, queue worker, storage permissions, or hosting logs were available. The local development database has one pending migration and was deliberately not migrated.
- No scholarship-office Google account, OAuth client/refresh token, private Drive folder, physical Android/iOS phones, or mobile network was available. Real upload/download/preview/replacement, quota, token refresh, ACL isolation, and the three QR contexts remain pending.
- No `mysqldump` or `mysql` client is installed locally. Encrypted backup/restore was not simulated with an ad-hoc exporter and remains a required staging rehearsal against a newly created isolated database.

### Unresolved Scholarship Office decisions

The office must confirm Updating eligibility thresholds, permitted exceptions, Gradeslip and Old COR authenticity/verification procedure, late-submission handling, document retention, reviewer authority, and voucher redemption/expiry/reissue rules. The application must not infer or auto-approve any unresolved policy.

This remains a staging candidate and acceptance-test handoff, not a production-release approval.

## G-27 — Super Admin full authority correction (2026-11-09)

The earlier technical-only Super Admin boundary was corrected without deleting the historical entries above. Super Admin is now a single `superadmin` primary role with the complete current permission set: technical administration and scholarship operation. The idempotent permission migration grants existing Super Admin accounts the same permissions as the current seeder; the old denial middleware remains only as a pass-through compatibility alias, and no scholarship route uses it as a restriction.

The Super Admin sidebar now exposes the full grouped navigation: Overview, Scholarship Operations (Scholar Management, Department & Duty Management, Attendance Management, Scholarship Requirements, Updating, and Renewal), and System Administration (Configuration and People & Access). A recursive shared sidebar partial handles nested branches safely in desktop and mobile navigation, while existing route names and authorization checks remain intact.

Renewal approval now supports both confirmed authorities without weakening revalidation:

- standard final Renewal approval is available to the Scholar Head and Super Admin and still requires current verified evidence, immutable submitted-snapshot integrity, and the existing voucher transaction;
- a documented exception is available only to Super Admin, requires a non-empty reason, preserves the submitted rule/evidence snapshots, re-evaluates current evidence, creates a `ScholarshipOverrideDecision`, writes the required audit event, and issues at most one voucher;
- repeated or stale actions remain locked and fail safely; Assistant access is still limited to the permissions assigned to the Admin role and position.

Super Admin authority was also applied to the existing duty, attendance scanner, devotion, voucher, review-queue, document, and direct-route checks where the previous technical-only guards blocked a legitimate operation. Cell Leader assignment scoping remains enforced. No Gratis calculation, three-context attendance behavior, document privacy, requirements snapshot, or voucher integrity behavior was redesigned.

### Verification

- Full Pest: **355 passed / 2,284 assertions / 138.16 seconds** after the final authorization and bounded-cursor fixes.
- The final run caught and fixed one ordering defect in filtered bulk approval: the cursor query now replaces inherited `created_at` ordering with `id ASC`, so the 25-record resumable path cannot rescan or miscount records when timestamps differ.
- Pint: passed; the only formatting change in this slice normalized a test import.
- `composer run visible`: passed; caches were cleared and the Vite production build completed. The optional Fontaine notice remains non-blocking.
- Composer validation and locked audit: passed; no security advisories.
- npm production audit: passed; zero vulnerabilities.
- Isolated browser UAT: Super Admin grouped navigation and representative technical/scholarship routes were exercised; the empty override-reason validation rendered correctly; standard Renewal approval removed the pending row and issued exactly one voucher for the synthetic eligible scholar; normal page/console error counts were zero. The UAT database was reseeded after the mutating browser check.
- Isolated UAT migrations: all migrations, including the override-decision table and Super Admin permission grant, report `Ran`.

This correction is not a production-readiness claim. Remaining staging gates are live private Google Drive OAuth/ACL and failure recovery, HTTPS physical-phone QR checks, Hostinger PHP 8.4/extensions/queue/cron verification, encrypted MySQL backup/restore, and Scholarship Office policy sign-off. The local CLI remains PHP 8.5.11 without `ext-iconv`, so supported-runtime validation still belongs on PHP 8.4 staging.

## G-28 — Role Workflow Polish

**Status:** Paused by user; resume implementation only when requested.

Audit and polish the role-based workflows in GRC e-Scholar in this order:

1. **Super Admin** — review dashboard, navigation, account and permission management, and administrative actions.
2. **Students** — review dashboard, My QR Code, attendance, scholarship requirements, submissions, and renewal flows. Keep student-facing identity labels consistent with Student ID.
3. **Department Head** — review attendance scanning and duty schedule creation, assignment, and department-scoped access.

For each role, inventory the functions it can access, trace the complete user flow, and revise unclear, inconsistent, inaccessible, or misleading states. Preserve existing business rules and enforce authorization and department scope in server-side actions as well as the UI.

**Completion criteria:** each role’s available modules and actions have been audited; agreed flow fixes are implemented; loading, empty, validation, error, and success states are clear; desktop and mobile layouts are reviewed; and affected routes, views, permissions, and frontend assets are verified before the goal is marked complete.
