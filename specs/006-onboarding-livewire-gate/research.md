# Research: Onboarding Livewire Gate

## Findings

- `app/Http/Middleware/EnsureOnboardingComplete.php` exempts paths beginning
  with `livewire-fe`.
- `bootstrap/app.php` appends that middleware to the web middleware stack, so
  the exemption must cover Livewire requests globally.
- The installed Livewire `EndpointResolver` derives its endpoint family as
  `/livewire-<hash>/`, and the route list in this checkout uses
  `livewire-2154b0df`.
- Livewire's asset and transport routes are not all named, so route-name checks
  alone would not cover the full internal request family.

## Decisions

| Decision | Rationale | Rejected alternative |
|---|---|---|
| Match the stable `livewire-` URI prefix | It survives application-key changes and covers generated transport/assets | Hardcoding `livewire-2154b0df` would become stale |
| Keep the check in the existing middleware | It is already the single onboarding gate for the web stack | Duplicating checks in routes or components would miss endpoints |
| Derive test paths from Livewire's resolver | Tests remain valid if the generated hash changes | Hardcoded test URIs would encode environment state |

