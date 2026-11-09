# Super Admin Technical Navigation Correction Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Keep Super Admin navigation and authorization technical-only while preserving Admin/Scholarship Head/Assistant scholarship operations.

**Architecture:** Reuse `NavigationService` for both the sidebar and Global Search. Seed Super Admin with technical permissions only, remove unconditional Super Admin permission bypasses from scholarship Livewire/services, and add one route middleware guard for scholarship operational routes so stale permission rows cannot reopen access.

**Tech Stack:** Laravel 13, Livewire 4, Spatie Permission, Blade/Flux, Pest 4, Tailwind 4, Vite.

**Spec:** `docs/superpowers/specs/2026-11-08-scholarship-operations-simplification-design.md`

## Global Constraints

- Preserve every existing route, scholarship business rule, attendance workflow, team/department feature, document privacy rule, and voucher lifecycle rule.
- Super Admin keeps grouped technical navigation; Scholarship Head and Assistant keep the existing flat seven-module operational navigation.
- Direct URLs and Livewire actions must enforce the same role boundaries as the navigation.
- Do not add dependencies or deploy.
- Run Pint, focused Pest authorization tests, `composer run visible` for UI changes, and `npm run build` before handoff.

## Review Focus

- A Super Admin with stale operational permissions must still receive 403 on scholarship routes; test through HTTP and Livewire.
- Renewal final approval and voucher issuance remain Head-only; test both Admin-position users and Super Admin.
- Global Search must be derived from filtered navigation; test operational terms for Super Admin and technical terms for all applicable roles.
- Existing Admin, Head, Assistant, Employee, Cell Leader, Pastor, and Student navigation must not regress.
- Technical routes and Teams/department functionality remain available to Super Admin.

### Task 1: Authorization regression tests

**Files:**
- Modify: `tests/Feature/ScholarshipRolesAccessTest.php`
- Modify: `tests/Feature/GlobalSearchTest.php`
- Modify or add: focused authorization test coverage alongside existing scholarship security tests

- [ ] Add assertions for technical-only Super Admin navigation/search, direct scholarship-route denial, Livewire denial, and Head-only Renewal/voucher actions.
- [ ] Run the focused tests and confirm they fail for the current unconditional/broad Super Admin access.

### Task 2: Technical Super Admin enforcement

**Files:**
- Modify: `database/seeders/RolesAndPermissionsSeeder.php`
- Modify: `app/Livewire/Concerns/EnsuresSuperAdminAccess.php`
- Create: `app/Http/Middleware/DenySuperAdminScholarshipOperations.php`
- Modify: `bootstrap/app.php`
- Modify: `routes/web.php`
- Modify: `app/Services/ScholarshipApplicationService.php`
- Modify: `app/Http/Controllers/ScholarshipDocumentController.php`

- [ ] Keep only technical permissions in the Super Admin seed matrix.
- [ ] Make permission-based Livewire checks honor actual permissions instead of an unconditional Super Admin bypass; retain explicit Super Admin checks for technical-only components.
- [ ] Deny Super Admin at the scholarship operational route boundary, including direct requests.
- [ ] Remove Super Admin-only document/review bypasses while retaining student ownership and operational reviewer permissions.
- [ ] Run focused authorization tests and confirm they pass without changing Admin/Head/Assistant behavior.

### Task 3: Verification and release notes

**Files:**
- Modify: `GOAL.md`
- Modify: `SDD.md`
- Modify: `HANDOFFS.md`

- [ ] Run Pint, focused Pest tests, `composer run visible`, and `npm run build`.
- [ ] Perform authenticated browser walkthroughs for Super Admin, Scholarship Head, and Assistant, recording navigation, search, direct-route, and action outcomes.
- [ ] Update the three root handoff documents with verified behavior and remaining staging blockers; do not claim deployment.
- [ ] Review the final diff for unrelated changes and preserve the existing dirty worktree.
