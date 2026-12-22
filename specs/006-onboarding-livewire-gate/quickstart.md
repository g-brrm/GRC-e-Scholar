# Quickstart: Onboarding Livewire Gate

## Automated verification

Run the focused feature test:

```bash
php artisan test tests/Feature/OnboardingFlowTest.php
```

Inspect the generated framework routes:

```bash
php artisan route:list --no-ansi
```

## Manual smoke check

1. Authenticate with an active user whose onboarding is incomplete.
2. Open `/onboarding`.
3. Submit or advance the onboarding wizard and confirm the Livewire request
   stays on the onboarding flow instead of redirecting back to the same page.
4. Request a normal protected page such as `/dashboard` and confirm it still
   redirects to `/onboarding` until onboarding is complete.
5. Confirm logout remains available.

No database reset or production data mutation is required for this phase.
