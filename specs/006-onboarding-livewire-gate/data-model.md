# Data Model: Onboarding Livewire Gate

This phase adds no persistent entities, migrations, or data changes.

## Existing runtime inputs

- **User onboarding state**: the authenticated user and the existing
  `needsOnboarding()` result determine whether the middleware gate is active.
- **Request path**: the middleware distinguishes the onboarding route, logout,
  generated Livewire endpoint family, and ordinary protected paths.

The implementation must not alter user records or authorization assignments.

