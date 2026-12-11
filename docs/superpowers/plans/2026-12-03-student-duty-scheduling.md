# Student Duty Scheduling Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan phase by phase.

**Goal:** Make student duty applications, department placements, weekly schedules, and completed hours the center of one Student Duty module while employee accounts remain terminal scanners.

**Architecture:** Add student applications, group-capable duty shifts, and duty clock records as separate records. Keep the existing `StudentDutyAssignment` regular/advance classification and verified `GratisHour` compliance path intact; connect verified duty clock records to it without counting planned time. Preserve existing employee-linked schedules as read-only history.

**Tech Stack:** Laravel, Livewire, Flux UI, Eloquent, existing Attendance Terminal and Scholarship Compliance services.

**Spec:** User's duty policy in the conversation. Phase 0 closes the open intake and time-credit details before schema work.

## Global Constraints

- Student Assistant: any department; no more than one approved duty session per student per week.
- Housekeeping: General Service only; group scheduling may run twice weekly.
- Every student is capped at 8 scheduled hours per week across all duty sessions.
- Semester target comes from `ScholarshipRuleSet.gratis_required_hours` (currently defaults to 60); never hard-code 60 in duty logic.
- Week boundaries use Asia/Manila, Monday through Sunday, unless Phase 0 confirms the school's payroll/calendar convention differs.
- Employee accounts may record student duty attendance through assigned terminal access; they do not apply, receive duty shifts, or manage duty schedules.
- Student Assistant/Housekeeping program is separate from existing `StudentDutyAssignment.duty_type` (`regular_duty` / `advance_duty`).
- Planned shifts and unverified clock records never count toward completed Gratis hours.
- Do not delete or rewrite existing `employee_duty_schedules`, attendance logs, or verified Gratis records.

## Review Focus

- A student tries a second Student Assistant shift in the same Manila week; the approval is rejected.
- Two individually valid shifts would exceed 8 combined hours; the second approval is rejected transactionally.
- Housekeeping is requested outside General Service; submission and approval are rejected.
- A terminal time-in has no time-out, or a scan is duplicated; no Gratis credit is created.
- A shift or attendance entry is cancelled or changed after clock records exist; the audit trail and prior verified credits remain intact.

---

### Phase 0: Lock the operating rules

**Files:** No code changes.

- [ ] Confirm whether the student submits in the portal, Scholarship staff encodes the paper form, or both.
- [ ] Confirm Housekeeping means up to two sessions for each student weekly, with 8 hours total across both.
- [ ] Confirm the canonical General Service department record and the weekly boundary.
- [ ] Confirm the terminal clocking record becomes a verified Gratis entry automatically or waits for supervisor verification.
- [ ] Map Student Assistant/Housekeeping to the existing regular/advance Gratis assignment without conflating those fields.

**Deliverable:** One signed-off rules matrix and role map. No database shape is committed until these choices are clear.

### Phase 1: Add student duty records and policy services

**Files:**
- Create migrations and models for `StudentDutyApplication`, `StudentDutyShift`, `StudentDutyShiftStudent`, and `StudentDutyAttendance`.
- Create `app/Services/StudentDutyApplicationService.php` and `app/Services/StudentDutySchedulingService.php`.
- Modify `app/Models/GratisHour.php` and its schema only to link a verified duty attendance record idempotently.
- Leave `app/Models/StudentDutyAssignment.php` and `app/Models/EmployeeDutySchedule.php` compatible with existing rows.

**Interfaces:**
- `StudentDutyApplicationService::submit(User $student, User $actor, AcademicTerm $term, string $program, Department $department, \Carbon\CarbonInterface $availableAt): StudentDutyApplication`
- `StudentDutySchedulingService::schedule(array $applicationIds, \Carbon\CarbonInterface $startsAt, \Carbon\CarbonInterface $endsAt, User $actor): StudentDutyShift`
- One shift can attach multiple students for Housekeeping; Student Assistant shifts remain individual assignments.

**Acceptance:** A new application has an explicit student, term, program, department, requested availability, status, and reviewer. A shift has a term, department, interval, creator, status, and participant list. Existing rows remain readable.

### Phase 2: Build student application intake and review

**Files:**
- Create `app/Livewire/StudentDutyManagement.php` and `resources/views/livewire/student-duty-management.blade.php`.
- Modify `routes/web.php`, `app/Services/NavigationService.php`, and student dashboard links.
- Reuse existing student identity, department, academic term, notifications, and authorization patterns.

- [ ] Let students submit their duty program, eligible department, and available date/time.
- [ ] Let Scholarship staff encode the same application if Phase 0 keeps paper forms.
- [ ] Let authorized department managers review requests only for their own department; Scholarship staff can see the full queue.
- [ ] Track pending, approved, declined, and cancelled states with reviewer and timestamps.

**Acceptance:** One application path serves student requests and any retained paper intake; students see only their own requests and authorized staff see only their scope.

### Phase 3: Schedule batches and shared Housekeeping shifts

**Files:**
- Extend `StudentDutyManagement` and add `resources/views/livewire/student-duty-management/` partials only if the existing view becomes too large.
- Modify `app/Services/StudentDutySchedulingService.php`.
- Keep `student_duty_batches` for its current regular-duty term date ranges; do not reuse those two fixed ranges as weekly Housekeeping rosters.

- [ ] Convert approved requests into dated shifts.
- [ ] Allow several Housekeeping students on one General Service shift.
- [ ] Display weekly roster, department, time, student list, and application status in the same module.
- [ ] Cancel or reschedule through audited actions; retain old values when attendance exists.

**Acceptance:** Scholarship and department managers can schedule from the application queue without assigning an employee as the shift owner.

### Phase 4: Enforce weekly limits in the service layer

**Files:**
- Modify `app/Services/StudentDutySchedulingService.php` and the application/approval actions in `app/Livewire/StudentDutyManagement.php`.

- [ ] Enforce Student Assistant's one approved session per student per Manila week.
- [ ] Enforce Housekeeping's maximum two sessions per student per week.
- [ ] Enforce the shared 8-hour weekly cap across approved shifts, including both programs.
- [ ] Enforce no overlapping shifts and General Service eligibility for Housekeeping.
- [ ] Lock the affected student/week rows or equivalent transaction scope during approval to prevent simultaneous approvals exceeding limits.
- [ ] Pending applications do not consume hours; approval is the point where capacity is reserved.

**Acceptance:** Limits are enforced server-side for every UI path, including concurrent approvals; changing the browser cannot bypass them.

### Phase 5: Connect employee terminal clocking to approved shifts

**Files:**
- Create `app/Services/StudentDutyClockService.php`.
- Modify `app/Livewire/AttendanceTerminal.php`, `app/Services/AttendanceTerminalService.php`, and terminal view only for the student-duty clock action.
- Modify `app/Livewire/ScholarshipScannerAssignments.php` only if existing SA/Housekeeping scanner scopes need a duty-specific check.
- Modify `app/Models/GratisHour.php` and `app/Services/StudentComplianceService.php` only for verified, linked duty credits.

- [ ] Permit a scanner to clock only a student assigned to the active shift and within scanner scope.
- [ ] Store duty time-in/out separately from ordinary daily attendance so school attendance cannot accidentally become Gratis duty.
- [ ] Require a complete time-in/time-out pair and preserve duplicate-scan guards.
- [ ] Apply Phase 0's verification decision, then create at most one linked Gratis entry for each verified duty attendance.
- [ ] Show progress toward the configured semester target from the existing verified-hours source.

**Acceptance:** Employee accounts only scan. Scheduled hours alone add zero progress; completed and verified duty hours add once to the student's term total.

### Phase 6: Consolidate the module and preserve history

**Files:**
- Replace the sidebar's separate `duty-schedules` and `duty-assignments` entries with one `Student Duty` entry in `app/Services/NavigationService.php`.
- Keep the `duty-schedules` route name as a compatibility alias to `StudentDutyManagement`; remove employee schedule creation and assignment actions from the old page.
- Keep `app/Livewire/ScholarshipScannerAssignments.php` as the separate terminal-access control.
- Keep `employee_duty_schedules` available read-only to administrators for historical review; do not silently convert or delete its records.

**Acceptance:** One Student Duty module handles applications, schedules, batches, weekly roster, and progress. Terminal scanner administration remains separate. Previous schedule records remain accessible.

### Phase 7: Roll out by term

- [ ] Enable the new flow for a selected academic term after the rules matrix is approved.
- [ ] Keep historical schedules read-only and prevent duplicate active duty records when moving students into the new flow.
- [ ] Review one Student Assistant case, one shared Housekeeping shift, an 8-hour weekly boundary, and one incomplete terminal session before opening the flow to all students.
- [ ] Remove legacy write permissions only after the new route is active and its records are visible to Scholarship and department managers.

**Acceptance:** The new flow is active for the selected term, legacy records remain intact, and the old employee-as-scheduler path cannot create new duty shifts.
