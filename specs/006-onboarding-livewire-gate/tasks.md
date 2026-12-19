---

description: "Implementation tasks for the onboarding Livewire gate"
---

# Tasks: Onboarding Livewire Gate

**Input**: Design documents from `specs/006-onboarding-livewire-gate/`

**Prerequisites**: `spec.md`, `plan.md`, `research.md`, `data-model.md`, and
`quickstart.md`

## Phase 1: Setup and research

- [X] T001 Record the installed Livewire endpoint prefix and scope in
  `specs/006-onboarding-livewire-gate/research.md`.

## Phase 2: User Story 1 — Complete onboarding without a request loop (P1)

**Goal**: Let incomplete users use onboarding's generated Livewire requests
while continuing to redirect ordinary protected pages to onboarding.

### Tests first

- [X] T002 [US1] Add middleware regression coverage in
  `tests/Feature/OnboardingFlowTest.php` using Livewire's generated update path
  and an incomplete authenticated user.
- [X] T003 [US1] Run the new regression test before the implementation and
  record that the stale `livewire-fe` exemption fails against the installed
  `livewire-<hash>` path.

### Implementation

- [X] T004 [US1] Replace the stale Livewire path exemption in
  `app/Http/Middleware/EnsureOnboardingComplete.php` with the stable
  `livewire-` prefix, preserving onboarding, logout, and account-state logic.

### Verification

- [X] T005 [US1] Run the focused onboarding feature tests and verify the
  Livewire exemption and ordinary protected-page redirect both pass.
- [X] T006 [US1] Run `php artisan route:list --no-ansi` and review the diff for
  this phase's scoped files.

## Phase 3: Convergence

- [X] T007 Confirm the spec, plan, tasks, middleware, tests, and quickstart
  remain aligned; document any unverified behavior instead of guessing.

## Dependencies and execution order

- T001 is complete and supplies the endpoint-prefix evidence.
- T002 must precede T004; T003 must show the regression before the fix.
- T004 must precede T005 and T006.
- T007 follows all implementation and verification tasks.

## Notes

- No migration, seed, production data, role, permission, or unrelated route
  changes belong to this phase.
- The test must derive the endpoint path from the installed Livewire resolver;
  it must not hardcode the current application-key hash.
