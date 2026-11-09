# Scholarship Operations Design

## Intent

Give scholarship assistant and head one short working area: student records, attendance, and the fallback Student ID station. The scholar table follows the supplied workbook's information columns so staff can keep one complete student record instead of switching between redundant modules.

## Goals

- Keep the existing dashboard, but reduce the scholarship operator navigation to Student Records and Attendance.
- Store and display the workbook fields: Student ID, Student Name, Course, Year Level, Gender, Faction, Scholarship, Type, Duty Type, Contact No, Address, Email, Church, Fellowship, Caregroup, and Gratis.
- Let scholarship operators edit those student fields without exposing account roles or passwords.
- Let an authorized operator correct a missed attendance time-in for a student, with date, time, and reason recorded as a manual override.
- Add a dedicated authenticated attendance station that accepts student IDs only and reuses the current time-in/time-out rules.
- Keep the current camera-capable terminal and all existing routes available for other operators.

## Non-goals

- Do not import or overwrite the rows from the example workbook.
- Do not delete existing modules, routes, permissions, or attendance records; hide redundant scholarship navigation only.
- Do not add a new dependency or replace the current Livewire/Flux UI patterns.

## Constraints

- Existing `users` records remain the source of truth, with nullable profile columns added through a migration.
- `scholarship_type` supplies the workbook's `Type` column; a new `scholarship_value` stores `SCHOLARSHIP` without changing existing values.
- Existing permission checks remain the gate for records and attendance. Attendance corrections use `scholarship.scholars.update` and write an audit record.
- Manual station scans are student-only; the general terminal keeps student-and-employee behavior.

## Approaches

1. Add nullable columns to `users` (chosen): matches the current student management code, keeps table rendering and editing in one query, and avoids a second join for every scholar.
2. Add a `student_profiles` one-to-one table: cleaner separation, but adds a model, relation, join, import path, and more failure seams for this small workflow.
3. Store the workbook fields in JSON: quickest migration, but weak filtering, validation, and column-level audit data make the table harder to operate.

The chosen shape keeps the existing component and service boundaries, adds one small override service for attendance history, and uses a separate station view over the existing terminal component.

## Data mapping

| Workbook column | Application field |
| --- | --- |
| STUDENT ID | `users.user_code` |
| STUDENT NAME | `users.name` derived from name parts |
| COURSE | `users.course_program` |
| YEAR LEVEL | `users.year_level` |
| GENDER | `users.gender` |
| FACTION | `users.faction` |
| SCHOLARSHIP | `users.scholarship_value` |
| Type | `users.scholarship_type` |
| Duty Type | `users.duty_type` |
| CONTACT NO | `users.contact_no` |
| ADDRESS | `users.address` |
| EMAIL | `users.email` |
| CHURCH | `users.church` |
| FELLOWSGHIP | `users.fellowship` |
| CAREGROUP | `users.caregroup` |
| GRATIS | `users.gratis` |

## Attendance flow

The station uses the existing `AttendanceTerminalService`. A boolean student-only guard prevents employee IDs from being recorded there. The first valid scan creates TIME IN, the second records TIME OUT, and existing duplicate-scan and active-term protections remain in force.

The scholar table's attendance correction opens a small form for one student. It creates or updates the active-term daily log, sets `method=manual_override`, stores the authenticated recorder and required reason, and leaves unrelated attendance dates untouched.

## Verification

Feature tests cover the workbook fields in the table and edit form, student-only station behavior, attendance override persistence/audit data, and the reduced scholarship menu. Focused Pest tests run before the full project test suite.
