# GOAL.md — Scholarship Management System

**Status:** Draft for stakeholder review (not approved requirements)  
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

An account may hold multiple roles. **Role + permission + record scope** matters more than a role label alone. Preserve existing role IDs/names where migration would be disruptive.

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
