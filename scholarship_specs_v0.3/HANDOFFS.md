# HANDOFFS.md — Project State, Decisions & Next Actions

**Status:** Working handoff — update after each stakeholder discussion and implementation slice  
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
- **What has NOT happened:** no repository inspected, no database migrations built, no production changes, no Assistant interview answers collected, no runtime tests conducted. Documents are proposed specifications, **not a working implementation**.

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
**BLOCKER 5:** No repository/hosting inspection, Google Drive API configuration, tests, or deployment verification has occurred.
**BLOCKER 6:** Employee duty-schedule publication, conflict, missed-shift and unscheduled-scan policies remain unconfirmed.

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
