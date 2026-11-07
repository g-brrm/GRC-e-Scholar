# Plan: Auto-generate passwords for new Administrators (like Employee flow)

## Problem

The "Create Administrator" modal requires manual Password + Confirm Password entry. The user wants it to auto-generate passwords like the Employee flow (`ManagedRoleUsers`), where passwords are system-generated and the admin doesn't manually enter them.

## Current Behavior

- **Employees** (`ManagedRoleUsers.php:258-268`): Password field is optional. If blank on create, auto-generates via `UserPasswordGenerator::generate()` → `Tmp` + 12 hex chars.
- **Administrators** (`Administrators.php:196-202`): Password is **required** on create (`rules()` line 391). No auto-generation. Admin must type it manually.

## Changes

### 1. `app/Livewire/Administrators.php`

**a) Add import:**
```php
use App\Support\UserPasswordGenerator;
```

**b) Change validation rules (line 391-392):**
```php
// BEFORE
'password' => [$this->isEditing ? 'nullable' : 'required', 'string', 'min:8', 'same:password_confirmation'],
'password_confirmation' => [$this->isEditing ? 'nullable' : 'required', 'string', 'min:8'],

// AFTER
'password' => ['nullable', 'string', 'min:8', 'same:password_confirmation'],
'password_confirmation' => ['nullable', 'string', 'min:8'],
```

**c) Add auto-generation in `saveAdministrator()` (after line 198, before line 200):**
```php
// Auto-generate password for new administrators when not provided
if (! $this->isEditing && empty($validated['password'])) {
    $validated['password'] = UserPasswordGenerator::generate($validated['lastName'], $validated['userCode']);
}

if (filled($validated['password'])) {
    $user->password = Hash::make($validated['password']);
}
```

**d) Store generated password to display in success message (after line 204):**
```php
$generatedPassword = null;
if (! $this->isEditing && empty($this->password)) {
    $generatedPassword = $validated['password'];
}
```

**e) Add session flash with generated password (before the redirect at end of saveAdministrator):**
```php
if ($generatedPassword) {
    session()->flash('generated_password', $generatedPassword);
}
```

### 2. `resources/views/livewire/administrators.blade.php`

**a) Hide password fields from create form (lines 350-361):**

Replace the password grid block with a conditional that only shows password fields when editing:
```blade
@if ($isEditing)
    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label class="...">Password (Optional)</label>
            <input type="password" wire:model.defer="password" ...>
        </div>
        <div>
            <label class="...">Confirm Password</label>
            <input type="password" wire:model.defer="password_confirmation" ...>
        </div>
    </div>
@else
    <p class="text-xs text-zinc-500 dark:text-zinc-400">A temporary password will be auto-generated and shown after creation.</p>
@endif
```

**b) Show generated password after creation:**

After the modal content (or in a flash banner area), add:
```blade
@if (session('generated_password'))
    <div class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">
        <strong>Temporary password:</strong> <code>{{ session('generated_password') }}</code>
        <span class="ml-2">Share this with the administrator. They can change it later.</span>
    </div>
@endif
```

### 3. Fix validation errors

The screenshot also shows "The selected department id is invalid." — this means the department dropdown is sending an invalid value. The `departmentId` rule uses `Rule::exists('departments', 'id')` but the dropdown includes an empty string option `['' => 'No Department']`. When empty string is sent, it fails the `exists` check.

**Fix in `Administrators.php` (line 387):**
```php
// BEFORE
'departmentId' => ['nullable', Rule::exists('departments', 'id')],

// AFTER
'departmentId' => [Rule::when(filled($this->departmentId), [Rule::exists('departments', 'id')])],
```

Or simpler: cast the empty string to null before validation:
```php
'departmentId' => ['nullable', 'integer', Rule::exists('departments', 'id')],
```

## Files Modified

| File | Change |
|------|--------|
| `app/Livewire/Administrators.php` | Import `UserPasswordGenerator`, make password nullable, add auto-generation, fix department validation |
| `resources/views/livewire/administrators.blade.php` | Hide password fields on create, show generated password flash |

## Verification

1. Create a new administrator without entering a password → auto-generated password shown in success flash
2. Edit an existing administrator → password fields appear as optional
3. Department dropdown with "No Department" → no validation error
4. Tests: `php artisan test --compact --filter=OnboardingFlowTest` (existing tests unaffected)
