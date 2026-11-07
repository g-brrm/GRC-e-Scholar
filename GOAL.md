# GOAL.md — Scholarship Management System

**Status:** Draft for stakeholder review (not approved requirements)  
**Version:** 0.1 — 2026-11-07  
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
4. Provide distinct **Midterm Updating**, **Finals Updating**, and **Semester Renewal** applications, driven by a shared requirements engine rather than three competing sets of rules.
5. Make requirement progress visible to scholars; expose a consolidated review and approval queue to the Assistant and Head.
6. Prefer structured database records and authorized verification to image/PDF uploads; uploads should be **disabled for routine requirements**.
7. A student-entered grade is **not** an official verified grade. Verification must refer to an authorized source or in-person official document check.
8. Voucher issuance is controlled, unique, traceable, and tied to a successful renewal approval; exact business rules remain pending.
9. Protect student and grade data through scoped access, audit trails, reasonable retention, and recoverable backups.
10. Design for a constrained Hostinger plan: no mandatory permanent workers, no video/media storage, and no document-per-student approach.

## G-03 — Users and responsibilities

| Persona | Intended responsibility | Scope / safeguards |
| --- | --- | --- |
| Super Admin | Technical administration, role/permission configuration, system integrity | No implicit need to read every grade unless explicitly authorized |
| Scholar Head | Set periods/rules; handle exceptional decisions; authorize final renewal | Scholarship program scope; final decision policy to confirm |
| Scholar Assistant | Student records, verify grades/requirements, process routine updating and renewal review | Scholarship program scope; cannot bypass final-approval policy |
| Employee | Scan gratis duty for an assigned department | Assigned departments / time windows only |
| Cell Leader | Run caregroup attendance; verify assigned scholars' devotions | Assigned caregroup and students only |
| Pastor | Schedule/oversee fellowship and assign authorized fellowship scanners | Leaders/sessions under that pastor only |
| Fellowship scanner (assignment, not necessarily a global role) | Scan fellowship attendance | Only explicitly assigned fellowship sessions |
| Scholar / Student | View QR, progress, requirements, grades, applications, decision and voucher | Own records only |

An account may hold multiple roles. **Role + permission + record scope** matters more than a role label alone. Preserve existing role IDs/names where migration would be disruptive.

## G-04 — Desired student journey

1. Student signs in and sees one dashboard for the active semester: 60-hour gratis duty target, fellowship, caregroup, devotion, academic grades, and requirement status.
2. Current gratis scanner records duty as before. Authorized leaders use the same student QR for caregroup/fellowship session attendance.
3. Devotion compliance is digitally verified by a scoped Cell Leader (without notebook photos by default).
4. Student may encode subject-level grades for a semester. Assistant compares them against a legitimate official source (e.g., physical grade report or an authorized registrar record) and records verification. No unsupported auto-trust of self-reported grades.
5. During open updating windows, student sees eligibility and applies. Updating verifies configured **progress thresholds**, not necessarily semester completion.
6. During renewal, system evaluates configured **completion thresholds**, verified grades, and any permitted exceptions. Only authorized approvals make the application final.
7. Approved renewal results in a unique voucher record rendered on demand in the student's dashboard, subject to the office's issuance/redemption policy.

## G-05 — Desired Assistant / Head journey

- Work from **one queue** with filters for cycle, semester, eligibility, missing evidence, grade-verification status, and exceptional cases.
- See a **single student review screen** with recorded progress, source-of-truth drill-down, grades by subject, verification history, and current application status.
- Confirm only what genuinely requires human review: documentary grades, devotion exceptions, attendance corrections, overrides, and disputed cases.
- Allow safe batch actions **only for cases that pass the same server-side rules as individual actions**; every decision is attributed and auditable.
- Head can view verified grades and recorded verifier/source, approve or reject renewal based on policy, and review exceptions without re-encoding requirements.
- Never approve an application solely because a UI badge says “complete”; the backend re-evaluates eligibility at the approval boundary.

## G-06 — Functional scope (candidate release)

### Must-have
- Academic semester and application-cycle configuration.
- Configurable requirement rules with immutable version or snapshot for each submitted application.
- Student dashboard, progress, requirements, status history.
- Existing gratis attendance integration (read-only adapter where possible).
- New session-based caregroup and fellowship scanners using existing student QR identity.
- Cell Leader devotion verification, with an auditable count/date basis.
- Grade submission/verification module; no student portal dependency; no routine image/PDF uploads.
- Updating and renewal applications with explicit statuses and approval permissions.
- Consolidated Assistant/Head review queue, filtered/batched safely.
- Voucher issuance, viewing/printing, validation, and redemption/voiding if required by policy.
- Authorization, audit trail, exports, backup and retention procedures.

### Pending discovery / not silently assumed in scope
- Exact Midterm vs Finals minimum progress requirements.
- Exactly which attendance and devotion counts are required, and whether makeup/excused attendance is allowed.
- Grade scale, GWA calculation, acceptable evidence, handling of INC/DRP/failed subjects.
- Voucher monetary value, printing format, expiry, redemption party, and reissue rules.
- Current administrative authority split between Scholar Head and Assistant.
- Violation, faction quota, penalty, or separate community service tracking **if** the office confirms these are needed. Do not count these as gratis hours without an explicit rule.

## G-07 — Success criteria (acceptance-oriented)

- [ ] Existing gratis QR scans, time-in/time-out, and prior duty-hour totals pass regression checks after deployment.
- [ ] Each new attendance scan is attributed to an authenticated, appropriately assigned scanner and a valid session; repeat scans do not create duplicate attendance.
- [ ] Student sees correct requirement progress for the selected semester and can inspect where totals came from.
- [ ] Updating eligibility can be configured independently from renewal completion, and a changed rule does not rewrite historical approved decisions.
- [ ] Unverified or subsequently corrected grades cannot silently satisfy a verified-grade renewal rule.
- [ ] Assistant can process routine reviews from a queue; Head can make documented final renewal decisions.
- [ ] Unauthorized viewers cannot access another student's grades, application, or voucher.
- [ ] Each approval, grade verification, correction, exception, voucher issuance/redeem/void action has actor, time, reason/context, and before/after reference as appropriate.
- [ ] Routine operations work without uploading files; any exception-file feature is opt-in, access-controlled, size-limited, and has a documented retention policy.
- [ ] A backup-and-restore drill and at least one complete test cycle (updating → renewal → voucher verification) succeed on a staging environment.

## G-08 — Delivery boundaries

Do **not** replace the existing working gratis attendance flow, rewrite the application in another framework, add unnecessary storage services, assume official grade data is available online, or build an automatic approval policy that has not been approved by the scholarship office.

This file describes **product intent**. Implementation contracts and test criteria are in `SDD.md`; current decisions, blockers, and next actions are in `HANDOFFS.md`.
