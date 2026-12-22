# Implementation Plan: Onboarding Livewire Gate

**Branch**: `006-onboarding-livewire-gate` | **Date**: 2026-12-16 | **Spec**: [spec.md](./spec.md)

## Summary

Update `EnsureOnboardingComplete` so it recognizes Livewire's generated
`livewire-<hash>` URI prefix instead of the stale `livewire-fe` prefix. Add
focused middleware regression coverage for Livewire requests and ordinary
protected-page redirects. The phase changes no schema, data, role, or
permission policy.

## Technical Context

**Language/Version**: PHP 8.3+

**Primary Dependencies**: Laravel 13, Livewire 4, Fortify, Flux UI 2

**Storage**: Existing relational application database; no schema or data change

**Testing**: Pest 4 through Laravel's `php artisan test`

**Target Platform**: Linux-hosted Laravel web application

**Project Type**: Server-rendered web application with Livewire interactions

**Performance Goals**: Keep the onboarding middleware check O(1) per request

**Constraints**: Preserve logout, inactive/locked-account handling, CSRF, and
the generated Livewire endpoint hash; do not couple application code to vendor
internals or hardcode the current hash.

**Scale/Scope**: One middleware branch, one existing feature-test file, and
phase documentation only.

## Constitution Check

- Correctness and evidence: PASS — behavior is based on the installed
  Livewire endpoint resolver and existing middleware.
- Task-first UX: PASS — the onboarding completion journey is the direct user
  outcome.
- Scoped changes: PASS — no unrelated route, role, permission, or database
  changes.
- Verification: PASS — focused Pest tests and route inspection are planned.
- Safe authorization and data handling: PASS — the change only exempts the
  internal Livewire transport path while normal application paths remain gated.

## Research Summary

1. The installed Livewire resolver generates paths beginning with
   `/livewire-<sha256 application-key hash>/`; the current application route
   list exposes `livewire-2154b0df` in this checkout.
2. `EnsureOnboardingComplete` currently exempts `livewire-fe`, which does not
   match the installed endpoint prefix.
3. A `livewire-` path-prefix check is the smallest stable application-level
   fix. Route-name-only detection is incomplete because Livewire asset routes
   can be unnamed.
4. Tests should derive a representative path from
   `Livewire\Mechanisms\HandleRequests\EndpointResolver` rather than hardcode
   the current hash.

## Project Structure

```text
app/Http/Middleware/EnsureOnboardingComplete.php  # onboarding request gate
tests/Feature/OnboardingFlowTest.php              # existing onboarding tests
specs/006-onboarding-livewire-gate/               # phase artifacts
```

**Structure Decision**: Keep the existing Laravel layout. Extend the existing
onboarding feature test instead of creating a parallel test suite.

## Implementation Phases

### Phase 1 — Regression coverage

- Add a test that invokes the onboarding middleware with Livewire's generated
  update path for a user who needs onboarding and asserts the request is not
  redirected.
- Add a paired ordinary protected-path test asserting the same user is still
  redirected to the named onboarding route.

### Phase 2 — Middleware fix

- Replace the stale `livewire-fe` exemption with a `livewire-` prefix check.
- Update the nearby comment so it describes the actual generated endpoint
  family.
- Leave logout and inactive/locked-account branches unchanged.

### Phase 3 — Verification

- Run the focused onboarding tests, then the full onboarding feature test file.
- Run `php artisan route:list --no-ansi` to confirm the generated Livewire
  routes remain present.
- Review the diff to confirm only this phase's files changed intentionally.

## Risks and Mitigations

| Risk | Mitigation |
|---|---|
| A broad prefix could exempt an unrelated route | The prefix is the installed Livewire transport family and is checked only inside the onboarding-needed branch. |
| A hardcoded hash becomes stale after an app-key change | Tests derive paths from Livewire's resolver and code matches the stable prefix. |
| The fix accidentally bypasses ordinary access control | Regression coverage asserts `/dashboard` still redirects for incomplete users. |

## Complexity Tracking

No constitution violations or additional architectural complexity.
