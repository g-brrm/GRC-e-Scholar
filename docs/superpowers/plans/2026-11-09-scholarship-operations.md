# Scholarship Operations Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Finalize the scholarship operator workflow around the workbook-shaped scholar table, editable records, attendance correction, and a student-only fallback station.

**Architecture:** Extend the existing `users` record with nullable workbook fields and keep `ScholarshipScholars` as the single records surface. Add a focused attendance override service, reuse `AttendanceTerminalService` for the station with one student-only argument, and render the station through a separate minimal Livewire view. Reduce only the scholarship operator navigation; leave legacy routes and permissions intact.

**Tech Stack:** Laravel 13, Livewire 4, Flux UI, Tailwind CSS, Eloquent, Pest.

**Spec:** `docs/superpowers/specs/2026-11-09-scholarship-operations-design.md`

## Global Constraints

- Keep existing routes, permissions, attendance records, and camera terminal behavior available.
- Do not import or overwrite the example workbook rows.
- Student-only station input must reject employee IDs.
- Attendance corrections must require a reason and record `manual_override`, `recorded_by`, and `override_reason`.
- Use existing Laravel, Livewire, Flux, Tailwind, and Pest patterns; add no dependency.

## Review Focus

- A blank or duplicate student ID must fail validation without changing an account; test the Livewire save path.
- An employee ID entered at the fallback station must be rejected; test the service through the station component.
- A same-day override must update one daily log rather than create a duplicate; test both create and update paths.
- A missing active term must fail closed; test the override service without mutating attendance.
- Existing non-scholarship terminal behavior must still accept employees; test the optional service argument's default path.

---

### Task 1: Persist the workbook-shaped scholar fields

**Files:**
- Create: `database/migrations/2026_11_09_120000_add_scholarship_profile_fields_to_users_table.php`
- Modify: `app/Models/User.php`
- Test: `tests/Feature/ScholarshipOperationsFinalizationTest.php`

**Interfaces:**
- Produces nullable `users` columns: `course_program`, `gender`, `faction`, `scholarship_value`, `duty_type`, `contact_no`, `address`, `church`, `fellowship`, `caregroup`, and `gratis`.
- Keeps `user_code`, `name`, `year_level`, `scholarship_type`, and `email` as the existing mappings.

- [ ] **Step 1: Write the failing persistence assertions** for the new fields in the scholar edit test.
- [ ] **Step 2: Run the focused test** and confirm the fields are unavailable before the migration/model change.
- [ ] **Step 3: Add the nullable migration and `$fillable` entries** with lengths matching the design mapping.
- [ ] **Step 4: Run the focused test** and confirm the fields persist.

### Task 2: Expand the scholar table and edit surface

**Files:**
- Modify: `app/Livewire/ScholarshipScholars.php`
- Modify: `resources/views/livewire/scholarship-scholars.blade.php`
- Test: `tests/Feature/ScholarshipOperationsFinalizationTest.php`

**Interfaces:**
- `ScholarshipScholars::openEditModal(int $scholarId)` loads every editable workbook field plus name parts, status, email, and student ID.
- `ScholarshipScholars::saveScholar()` validates and updates the complete editable record while retaining the existing permission and audit call.

- [ ] **Step 1: Add a failing table assertion** for every workbook header and an edit assertion for representative fields.
- [ ] **Step 2: Run the focused test** and confirm the current table/modal lacks those fields.
- [ ] **Step 3: Extend the component properties, validation, update payload, and audit payload.** Use a unique rule for `user_code` excluding the edited student.
- [ ] **Step 4: Replace the narrow table columns and modal fields** with the workbook-shaped table and compact editable form; keep password reset superadmin-only.
- [ ] **Step 5: Run the focused test** and confirm the table and save path pass.

### Task 3: Add attendance correction for missed time-in

**Files:**
- Create: `app/Services/AttendanceOverrideService.php`
- Modify: `app/Livewire/ScholarshipScholars.php`
- Modify: `resources/views/livewire/scholarship-scholars.blade.php`
- Test: `tests/Feature/ScholarshipOperationsFinalizationTest.php`

**Interfaces:**
- `AttendanceOverrideService::save(User $student, User $actor, array $attributes): AttendanceLog` creates or updates the active-term daily log inside a transaction.
- Required attributes are `log_date`, `time_in`, and `reason`; `time_out` is optional.

- [ ] **Step 1: Add failing tests** for override creation, same-day update, required reason, and missing active term.
- [ ] **Step 2: Run the focused test** and confirm the service/action is absent.
- [ ] **Step 3: Implement the transaction with a row lock, student guard, active-term guard, `manual_override`, recorder, and reason fields.**
- [ ] **Step 4: Add the modal/action to the scholar component and view** with date/time validation and a success toast.
- [ ] **Step 5: Run the focused test** and verify audit/attendance persistence.

### Task 4: Add the student-only fallback attendance station

**Files:**
- Modify: `app/Services/AttendanceTerminalService.php`
- Modify: `app/Livewire/AttendanceTerminal.php`
- Create: `resources/views/livewire/attendance-station.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/ScholarshipOperationsFinalizationTest.php`

**Interfaces:**
- `AttendanceTerminalService::recordByEntry(string $userCode, int $recordedBy, bool $studentsOnly = false): array` preserves current behavior by default and rejects employees when `$studentsOnly` is true.
- Route `scholarship.attendance.station` renders `AttendanceTerminal` with the minimal manual-only view.

- [ ] **Step 1: Add failing tests** for the station route, student success, and employee rejection.
- [ ] **Step 2: Run the focused test** and confirm the route/guard is absent.
- [ ] **Step 3: Add the optional student guard and route-aware component flag.**
- [ ] **Step 4: Add the minimal station view** with only Student ID input, submit feedback, and the latest result.
- [ ] **Step 5: Run the focused test** and verify the general terminal still records employees.

### Task 5: Trim scholarship navigation

**Files:**
- Modify: `app/Services/NavigationService.php`
- Test: `tests/Feature/ScholarshipOperationsFinalizationTest.php`

**Interfaces:**
- Scholarship operators receive `Overview`, `Student Records`, and `Attendance`; `Attendance` points to `scholarship.attendance.station` and retains legacy route aliases.

- [ ] **Step 1: Add failing navigation assertions** for the three visible labels and hidden redundant modules.
- [ ] **Step 2: Run the focused test** and confirm the current menu still exposes the redundant groups.
- [ ] **Step 3: Return only the compact operator groups** without deleting the underlying routes or permissions.
- [ ] **Step 4: Run the focused test** and confirm menu visibility and route aliases.

### Task 6: Verify the complete change

**Files:**
- Modify: `tests/Feature/ScholarshipOperationsFinalizationTest.php` only if assertions expose a real regression.

- [ ] **Step 1: Run focused Pest tests** for the new feature file.
- [ ] **Step 2: Run Pint on changed PHP files.**
- [ ] **Step 3: Run the full test suite** with the repository's configured command.
- [ ] **Step 4: Inspect the final diff** and confirm unrelated dirty files remain untouched.
