# Plan: Remove Academic Term Scope from Employees Module

## Problem

The Employees list module (`/employees`) filters users by `academicTerms` relationship via `ManagedRoleUsers::applyAcademicTermScope()`. Employees that were never associated with the active academic term (no `academic_term_user` pivot record) are invisible.

**Evidence:**
- Total employees in DB: **5**
- Employees visible in `/employees`: **1** (only Redencio Balanay, who has `academic_term_id` for active term 2)
- Employees visible in `/department-terminal-access`: **5** (all employees, no term scope)

The Department Terminal Access page correctly shows all employees because it has no academic term scope. The Employees management module incorrectly hides 4 out of 5 employees.

The academic term scope is useful for Students (enrollment is term-based) but wrong for Employees (employment is not term-scoped).

## Changes

### 1. Add `shouldApplyAcademicTermScope()` hook to `ManagedRoleUsers`

**File:** `app/Livewire/UserManagement/ManagedRoleUsers.php`

Add a `protected` method that returns `true` by default, allowing subclasses to override:

```php
protected function shouldApplyAcademicTermScope(): bool
{
    return true;
}
```

### 2. Make `filteredQuery()` respect the hook

**File:** `app/Livewire/UserManagement/ManagedRoleUsers.php` (line ~818)

Change:
```php
return $this->applyAcademicTermScope($query)->orderBy('name');
```
To:
```php
return $this->shouldApplyAcademicTermScope()
    ? $this->applyAcademicTermScope($query)->orderBy('name')
    : $query->orderBy('name');
```

### 3. Override in `Employees` to disable term scope

**File:** `app/Livewire/Employees.php`

Add:
```php
protected function shouldApplyAcademicTermScope(): bool
{
    return false;
}
```

### 4. Keep Students untouched

`Students` continues inheriting the default `true` — students should remain term-scoped.

## Files to modify

1. `app/Livewire/UserManagement/ManagedRoleUsers.php` — add hook method + conditional in `filteredQuery()`
2. `app/Livewire/Employees.php` — override hook to return `false`

## Verification

1. Log in as superadmin → go to `/employees` → all 5 employees should appear
2. Log in as superadmin → go to `/department-terminal-access` → still shows all 5 employees
3. Log in as superadmin → go to `/students` → students should still be term-scoped
4. Run `php artisan test --compact` — no regressions
5. Run `vendor/bin/pint --dirty --format agent`
