# HANDOFFS.md — Project State, Decisions & Next Actions

**Status:** Working handoff — update after each stakeholder discussion and implementation slice  
**Date:** 2026-11-07  
**Documents:** `GOAL.md` → intent; `SDD.md` → proposed contracts/design; `HANDOFFS.md` → current work state and explicit blockers

## H-01 — Current snapshot

- **Project exists:** Laravel + Flux UI scholarship attendance system.
- **Working feature to preserve:** scholar QR-based gratis duty employee scanning and hour tracking; target is 60 hours per semester.
- **Requested expansion:** three mobile scanner contexts (gratis, caregroup, fellowship), student requirements dashboard, Midterm and Finals Updating, semester Renewal, grades, devotion verification, Assistant/Head approvals, unique voucher.
- **Known constraint:** low-cost Hostinger hosting; minimize uploads and stored documents.
- **Grades issue:** there is **no student portal**. Proposed solution is scholar-entered subject grades with **official physical-source/authorized registrar verification** by scholarship staff, no routine uploads.
- **What has NOT happened:** no repository inspected, no database migrations built, no production changes, no Assistant interview answers collected, no runtime tests conducted. Documents are proposed specifications, **not a working implementation**.

## H-02 — Decision register

| ID | Status | Decision / proposed default | Approver / source to confirm |
| --- | --- | --- | --- |
| D-01 | KNOWN | Keep current gratis attendance flow unchanged | Project owner / regression evidence |
| D-02 | KNOWN | Laravel + Flux UI; smartphones are terminals | Project owner |
| D-03 | KNOWN | QR identity reused across attendance contexts | Project owner; security details via repo inspection |
| D-04 | KNOWN | 60 gratis duty hours per semester is the expected target | Project owner; validate official policy/exemptions |
| D-05 | KNOWN | Updating occurs twice (Midterm and Finals), renewal every semester | Project owner |
| D-06 | PROPOSED | Shared requirement rules, different progress vs completion thresholds | Scholar Head / Assistant |
| D-07 | PROPOSED | Assistant routine updating approval; Head exception/final renewal approval | Scholar Head / Assistant |
| D-08 | PROPOSED | Scholar-encoded grades; verify in person from official document / authorized registrar record | Scholar Assistant, Registrar/Head |
| D-09 | PROPOSED | No standard uploads; verification records instead of photos/PDFs | Scholarship office privacy/record policy |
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

1. Walk me through one real Midterm Updating from submitted requirements to final approval. Which screens/forms/lists do you open and who signs off?
2. Is Finals Updating the same workflow? Which requirement/progress thresholds and deadlines differ?
3. Walk me through one real Renewal: who checks each requirement, who verifies grades, who approves, who issues the voucher?
4. Can Assistant independently approve updating? Can Assistant approve renewal, or must Head finalize? What exceptions require Head?
5. How are official grades obtained **without a student portal**? What document counts as official; who can authenticate it; is a physical check without retaining a copy allowed?
6. Does the office need every subject/units/grade or only GWA? How are INC, dropped, failed/retaken subjects, and absent grades handled?
7. Can Registrar provide a roster/CSV officially, or must each student present a grade report individually? Who is allowed to access that source?
8. How does the office check devotion: entries by day, weekly count, or notebook signature? Can Cell Leader enter a verified count/date directly? Who substitutes if absent?
9. Which fellowship/caregroup absences are excused, and do makeup events count? Who can correct errors?
10. What fields and controls must appear on the voucher? Who checks or redeems it, and can it be reused, reissued or voided?
11. What needs to be retained physically or electronically for audits; what documents cannot be replaced by a verified-by record?
12. Show us an anonymized real student file plus the master list/approval worksheet used by Assistant. Which three actions waste the most time?

**Artifacts to request (redact names/IDs/grades):** blank updating form, blank renewal checklist, anonymized grade form, devotion verification format, attendance sheet, voucher sample, admin master tracking sheet, permission/approval policy.

## H-04 — What to do after Assistant interview

1. Log each answer with date, person/role, evidence, and decision ID above.
2. Change `PROPOSED` → `CONFIRMED` only after a responsible approver agrees. Record conflict between Assistant's practice and official policy instead of silently choosing one.
3. Update the SDD rule tables (requirements, grade verification, approvals, vouchers). Keep uncertain behaviors configurable or blocked.
4. Confirm privacy/retention with the scholarship office; document whether an in-person verification record is sufficient evidence for grades.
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
| P1-01 | Semester/cycle tables and publishing rules | Policy decisions | Updating/renewal separately configurable |
| P1-02 | `GratisProgressAdapter` | Existing attendance discovery | Totals exactly match legacy screen |
| P2-01 | Grade submissions/items + revisions | Grade field/policy confirmation | One student only edits own draft |
| P2-02 | Official-source grade verification queue + audit | Official-source authorization | Unverified grades never automatically pass |
| P3-01 | Application eligibility snapshot + transitions | Requirements sign-off | Correct updating/renewal gate behavior |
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

**BLOCKER 1:** Official admin-side updating/renewal workflow and Head-vs-Assistant approval authority not yet confirmed.  
**BLOCKER 2:** Grade documentary evidence + verification authority + grading rules not yet confirmed.  
**BLOCKER 3:** Exact caregroup/fellowship/devotion thresholds and exceptions not yet confirmed.  
**BLOCKER 4:** Voucher business/redemption terms not yet confirmed.  
**BLOCKER 5:** No repository/hosting inspection, tests, or deployment verification has occurred.

The next effective move is **Assistant interview + read-only repository audit**, then lock Phase 1 scope. Anything else risks rebuilding a flow the office already uses differently.
