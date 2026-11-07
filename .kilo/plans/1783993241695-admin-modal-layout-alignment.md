# Plan: Align Admin Create Modal to Employee Create Modal Layout

## Goal
Make the Administrator create/edit modal match the Employee create/edit modal's field layout and label conventions for visual consistency.

## Current State
- **Employee modal** (`resources/views/livewire/user-management/managed-role-users.blade.php:250-363`):
  - Row 1: First Name | Middle Name
  - Row 2: Last Name (full width)
  - Row 3: Email | Employee ID
  - Row 4: Department | Added In Academic Term
  - Row 5: Status (own row, single item in 2-col grid)
  - Row 6: Password (Optional - auto-generated if blank) | Confirm Password
  - Password label changes on edit: `(Optional)`

- **Admin modal** (`resources/views/livewire/administrators.blade.php:272-389`):
  - Row 1: First Name | Middle Name
  - Row 2: Last Name (full width)
  - Row 3: Email | Employee ID
  - Row 4: Department | Status (paired together)
  - Row 5: Roles (full width checkboxes)
  - Row 6: Password (Leave blank to auto-generate) | Confirm Password
  - Password label is static

## Changes

### File: `resources/views/livewire/administrators.blade.php`

1. **Move Status to its own row** (lines 319-341): Change Department + Status 2-col grid to:
   - Department alone in a 2-col grid (single child)
   - Status alone in a 2-col grid (single child) — matching Employee pattern

2. **Update Password label** (line 358): Change from static `(Leave blank to auto-generate)` to dynamic:
   ```
   Password {{ $isEditing ? '(Optional)' : '(Optional - auto-generated if blank)' }}
   ```
   This matches the Employee modal exactly.

## What stays the same
- Roles section (admin-specific, no equivalent in Employee)
- Generated password flash banner (admin-specific)
- All other fields (First Name, Middle Name, Last Name, Email, Employee ID) — already matching

## Validation
- `composer run visible` to clear cache
- Verify at `/administrators` — open create modal and confirm:
  - Department is on its own row
  - Status is on its own row below Department
  - Password label reads "(Optional - auto-generated if blank)" on create
  - Password label reads "(Optional)" on edit
  - Roles section remains between Status and Password
  - Generated password flash banner still appears after creation
