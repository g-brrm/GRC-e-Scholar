# Plan: Fix "Back to Step 1" button not working

## Root cause

`backToPasswordChoice()` (line 102 of `OnboardingFlow.php`) resets `passwordChoice = ''` and clears password fields, but does NOT reset `$this->step` back to `'password'`. After `chooseRetain()` sets `$this->step = 'email'`, the step remains `'email'` — so the view still matches the `@elseif ($step === 'email')` block and re-renders Step 2.

## Fix

**File:** `app/Livewire/OnboardingFlow.php` — line 102-108

Add `$this->step = 'password';` as the first line in `backToPasswordChoice()`:

```php
public function backToPasswordChoice(): void
{
    $this->step = 'password';      // ← missing line
    $this->passwordChoice = '';
    $this->currentPassword = '';
    $this->newPassword = '';
    $this->newPasswordConfirmation = '';
}
```

## Verification

1. `php artisan test --compact --filter="OnboardingFlow"` — 15 tests pass
2. `vendor/bin/pint --format agent` — clean
3. Manual: login → onboarding → Step 1a → click "Retain Current Password" → Step 2 → click "Back to Step 1" → should return to Step 1a with both buttons
