# Remaining Fixes: User Import + Role-Specific Labels

## Context

Two bugs remain from the chunked import investigation:

1. **Student table header shows "User Code" instead of "Student Number"** — the `match()` at line 162 of the blade template is missing the `'student'` case, so it falls through to `default => 'User Code'`
2. **Chunked import crashes on existing users** — `ProcessImportChunk::buildExistingUserMap()` returns `stdClass` objects from `DB::table()`, but `processChunk()` calls `->fill()` and `->save()` on them (undefined methods on stdClass)

Both fixes are independent and straightforward.

---

## Task 1: Fix student table header label

**File:** `resources/views/livewire/user-management/managed-role-users.blade.php`
**Line:** 162

**Current:**
```php
{{ match($roleName) { 'employee' => 'Employee ID', 'pastor' => 'Pastor ID', 'cell_group_leader' => 'Leader Code', default => 'User Code' } }}
```

**Fix:**
```php
{{ match($roleName) { 'student' => 'Student Number', 'employee' => 'Employee ID', 'pastor' => 'Pastor ID', 'cell_group_leader' => 'Leader Code', default => 'User Code' } }}
```

The form label at line 285 already has this — only the table header is missing it.

---

## Task 2: Fix Bug B — stdClass crash in ProcessImportChunk

**File:** `app/Jobs/ProcessImportChunk.php`
**Line:** 485

**Current:**
```php
$users = DB::table('users')->whereIn('user_code', $userCodes)->get(['id', 'user_code', 'first_name', 'middle_name', 'last_name', 'department_id', 'status', 'year_level', 'scholarship_type']);
```

**Fix:**
```php
$users = User::query()->whereIn('user_code', $userCodes)
    ->select('id', 'user_code', 'first_name', 'middle_name', 'last_name', 'department_id', 'status', 'year_level', 'scholarship_type')
    ->get();
```

`User` model is already imported at line 7. This returns Eloquent models that support `->fill()` and `->save()`. The foreach at lines 487-489 stays the same — it accesses `$user->user_code` which works on both stdClass and Eloquent.

---

## Validation

1. `composer run visible` — clears Laravel + Blaze caches
2. `vendor/bin/pint --dirty --format agent` — code style
3. `php artisan test --compact` — run all tests
4. Manual verification: Navigate to student role users page → table header should show "Student Number"; navigate to employee/pastor → headers should show "Employee ID" / "Pastor ID"
