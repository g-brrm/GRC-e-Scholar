# Feature Specification: Batch 1 High-ROI Bulk Actions

**Feature Branch**: `007-batch1-bulk-actions`

**Created**: 2026-12-16

**Status**: Approved

**Input**: User approved Batch 1 High-ROI bulk actions across Staff & Employees, User Access, Attendance Logs, Roles & Permissions, and the four remaining Review Queues (Advance Duty, Caregroup Attendance, Fellowship Attendance, Grade Slips). Bulk password reset is explicitly excluded.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Staff & User Access Bulk Management (Priority: P1)

Administrators managing staff accounts across Administrators, Employees (Managed Role Users), and User Access need bulk lifecycle and assignment actions instead of editing accounts one by one.

**Why this priority**: Administrators and Employees currently only support bulk deletion, forcing repetitive single-row clicks for activation, deactivation, department assignment, and CSV export. User Access supports bulk assignment but lacks bulk revocation for roles and teams.

**Independent Test**: Select two or more records in Administrators, Employees, or User Access, run each bulk action, and confirm only authorized, eligible records are updated or exported while protected accounts (such as the acting user or protected superadmin accounts) are safely skipped or blocked.

**Acceptance Scenarios**:

1. **Given** two or more administrator or employee accounts are selected, **When** an authorized user triggers Activate, Deactivate, Assign department, or Export selected CSV, **Then** eligible accounts are updated or exported, ineligible/self accounts are protected, and a clear status summary is shown.
2. **Given** two or more user accounts are selected in User Access, **When** an authorized user triggers Remove role or Remove from team and confirms the target role or team, **Then** the target role or team membership is removed from eligible selected accounts without removing protected superadmin roles from the acting user.

---

### User Story 2 - Attendance Logs Bulk Voiding (Priority: P1)

Attendance managers need to void multiple erroneous or duplicate attendance logs at once with a recorded reason instead of voiding each log individually.

**Why this priority**: Terminal misfires and duplicate scans create batches of invalid logs; single-row voiding already exists and bulk voiding directly eliminates repetitive cleanup.

**Independent Test**: Select two or more active attendance logs, open the bulk void confirmation modal, enter a reason, confirm, and verify only eligible logs are voided with audit trails preserved.

**Acceptance Scenarios**:

1. **Given** two or more attendance logs are selected, **When** an authorized user selects Void selected, enters a valid reason, and confirms, **Then** eligible non-voided logs are marked voided with the reason and already-voided logs are safely skipped with a summary count.
2. **Given** an unauthorized user attempts to void attendance logs in bulk, **Then** the action is denied and no logs are modified.

---

### User Story 3 - Roles & Permissions Bulk RBAC Management (Priority: P2)

Security administrators need symmetric bulk RBAC operations: revoking permissions from a role in Permissions, and granting/revoking a permission or exporting the RBAC matrix for selected roles in Roles.

**Why this priority**: Permissions already supports bulk assignment to a role but lacks revocation, while Roles only supports bulk deletion despite already having an RBAC matrix export and bulk permission service.

**Independent Test**: Select two or more permissions to revoke from a role, or select two or more roles to grant/revoke a permission or export their RBAC matrix, and verify exact permission changes and CSV output.

**Acceptance Scenarios**:

1. **Given** two or more permissions are selected in Permissions, **When** an authorized user selects Revoke from role and confirms a target role, **Then** those permissions are removed from the target role while protecting immutable system restrictions.
2. **Given** two or more roles are selected in Roles, **When** an authorized user selects Export selected RBAC matrix, **Then** a CSV matrix scoped to only the selected roles is downloaded.
3. **Given** two or more roles are selected in Roles, **When** an authorized user selects Grant permission or Revoke permission and picks a permission, **Then** the permission is granted to or revoked from eligible selected roles.

---

### User Story 4 - Bulk Approve & Reject Across Remaining Four Review Queues (Priority: P1)

Reviewers processing Advance Duty, Caregroup Attendance, Fellowship Attendance, and Grade Slips need bulk approve and bulk reject actions matching the existing Devotion, Renewal, and Updating queues.

**Why this priority**: Reviewers process high volumes of pending compliance items; having bulk approve/reject on only three of seven queues creates an inconsistent workflow.

**Independent Test**: Select two or more pending items in each of the four queues, run Approve selected or Reject selected (with rejection reason), and verify eligible pending items transition properly while ineligible/non-pending rows are safely skipped and reported.

**Acceptance Scenarios**:

1. **Given** two or more pending items are selected in Advance Duty, Caregroup Attendance, Fellowship Attendance, or Grade Slip queue, **When** an authorized reviewer confirms Approve selected, **Then** all eligible pending items are approved using the queue's existing approval rules and any ineligible items are skipped and reported.
2. **Given** two or more pending items are selected in any of the four queues, **When** an authorized reviewer selects Reject selected, enters a rejection reason, and confirms, **Then** eligible pending items are rejected with the reason recorded and selection resets cleanly.

---

### Edge Cases

- Selecting fewer than two items keeps the bulk dropdown locked with the standard single-selection guidance message.
- Selecting a mix of eligible and ineligible records (e.g., already voided logs, already approved queue items, acting user's own account, or protected superadmin roles) processes eligible records and reports skipped counts instead of failing partially without feedback.
- Unauthorized users cannot execute bulk mutations even if they invoke component actions directly.
- Empty/whitespace reasons for bulk void or bulk reject are rejected by validation before any records are mutated.
- Clearing filters or changing pages resets or sanitizes selection consistently with existing modules.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: Administrators and Managed Role Users (Employees) MUST provide bulk Activate, Deactivate, Assign department, and Export selected CSV actions inside the standard bulk action menu, enforcing existing authorization and self-deactivation/protected-account guards.
- **FR-002**: User Access MUST provide bulk Remove role and Remove from team actions with confirmation modals, enforcing authorization and protecting the acting user's superadmin access.
- **FR-003**: Attendance Logs MUST provide a bulk Void selected action requiring a non-empty reason in a confirmation modal, enforcing existing attendance void authorization and audit logging.
- **FR-004**: Permissions MUST provide a bulk Revoke from role action with a role-selection confirmation modal, enforcing role/permission management authorization.
- **FR-005**: Roles MUST provide bulk Export selected RBAC matrix, Grant permission, and Revoke permission actions, enforcing role management authorization and protecting restricted system roles where applicable.
- **FR-006**: Advance Duty, Caregroup Attendance, Fellowship Attendance, and Grade Slip review queues MUST provide row selection checkboxes, the standard bulk action menu, Approve selected confirmation, and Reject selected confirmation with required rejection reason, reusing existing queue approval/rejection domain logic and authorization checks.
- **FR-007**: All mutating bulk actions MUST validate input, enforce authorization at the action boundary, clear selection after completion, and display clear feedback including processed and skipped counts when applicable.
- **FR-008**: Bulk password reset MUST NOT be included in this batch.

### Key Entities

- **User Account**: Staff, administrator, or employee account with active status, department assignment, role assignments, and team memberships.
- **Attendance Log**: Recorded attendance entry that can be voided with a reason and audit trail.
- **Role & Permission**: RBAC role and permission assignments managed in bulk.
- **Compliance Queue Item**: Pending review submission in Advance Duty, Caregroup Attendance, Fellowship Attendance, or Grade Slips with approval/rejection transitions.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: All 10 targeted views (Administrators, Managed Role Users, User Access, Attendance Logs, Permissions, Roles, Advance Duty Queue, Caregroup Attendance Queue, Fellowship Attendance Queue, Grade Slip Queue) expose the specified bulk actions consistently through the shared bulk action menu when 2 or more records are selected.
- **SC-002**: 100% of new bulk mutations enforce authorization checks and input validation, verified by automated feature tests covering both authorized success and unauthorized/invalid rejection.
- **SC-003**: Mixed-eligibility bulk selections process eligible records and skip ineligible/protected records with zero unhandled errors and accurate user-facing feedback.
- **SC-004**: All new and existing automated tests for the touched modules pass with zero regressions.

## Assumptions

- Existing single-row authorization permissions, policies, audit log helpers, and domain services are the source of truth for bulk equivalents.
- Exported CSVs follow the existing column formats and download response patterns already used in User Access, Attendance Logs, and Roles.
- Batch 2 (Scholars, Vouchers, Gratis Duty, Fellowship, Admin Devotion) and Batch 3 (Teams, Departments, Terminals, Periods, Windows, Academic Terms, Activity Logs) are deferred to subsequent specs.
