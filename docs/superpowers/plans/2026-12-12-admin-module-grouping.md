# Admin Module Grouping Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace the overloaded Super Admin navigation headings with the approved six task-based module groups while preserving permissions, routes, and role-specific menus.

**Architecture:** Keep `NavigationService` as the navigation source of truth. Update the canonical Super Admin menu definition, add Super Admin-only technical links to the final group, and rely on the existing recursive permission/role filter. Update the navigation contract tests and the dated audit report to make the new taxonomy explicit.

**Tech Stack:** Laravel, Livewire, Blade, Flux UI sidebar, Pest.

**Spec:** `docs/superpowers/specs/2026-12-12-admin-module-grouping-design.md`

## Global Constraints

- Do not change routes, middleware, permissions, Livewire actions, or module page behavior.
- Preserve current route aliases in each navigation item's `routes` metadata.
- Keep pastor, cell leader, employee, and student role-specific menus short and unchanged; admin-position accounts use the grouped taxonomy with permission filtering.
- Use `apply_patch` for source and documentation edits.

## Review Focus

- Group ordering must be stable so the sidebar does not move modules between renders; owned by Task 1 and Task 2 tests.
- System Settings and Activity Logs must be visible to Super Admin but not scholarship operators; owned by Task 1 and Task 2 authorization assertions.
- Existing route aliases must remain valid after regrouping; owned by Task 1 route metadata assertions.
- Generic admin filtering must remove Super Admin-only links without removing the surrounding group when authorized setup links remain; owned by Task 1 and Task 2 tests.
- The dated module audit must not continue claiming the old three-group/16-link structure; owned by Task 3 documentation review.

---

### Task 1: Lock the approved navigation contract

**Files:**
- Modify: `tests/Feature/ScholarshipOperationsNavigationTest.php`
- Modify: `tests/Feature/ScholarshipComplianceSidebarParityTest.php`
- Modify: `tests/Feature/ScholarUiBlueprintTest.php`
- Modify: `tests/Feature/RestrictedAdminAccessTest.php`
- Modify: `tests/Feature/ScholarshipRolesAccessTest.php`

**Interfaces:**
- Consumes: `NavigationService::menuFor(User $user)`.
- Produces: exact group headings, ordered labels, route validity, and Super Admin-only visibility assertions for Task 2.

- [x] **Step 1: Write the failing grouping assertions**

  Replace the stale 16/17-link and three-heading expectations with the approved six headings and ordered module arrays. Add assertions that `system-settings` and `admin.activity-logs` appear for Super Admin and remain absent from the restricted scholarship operator menu.

- [x] **Step 2: Run the focused navigation tests to verify RED**

  Run: `php artisan test --compact tests/Feature/ScholarshipOperationsNavigationTest.php tests/Feature/ScholarshipComplianceSidebarParityTest.php tests/Feature/ScholarUiBlueprintTest.php tests/Feature/RestrictedAdminAccessTest.php`

  Expected: FAIL because `NavigationService::superAdminMenuItems()` still returns the old headings and omits the two technical links.

### Task 2: Implement the grouped navigation

**Files:**
- Modify: `app/Services/NavigationService.php:311-349`

**Interfaces:**
- Consumes: the route names and permission keys already used by the existing canonical items.
- Produces: `menuFor()` output with six groups for Super Admin and filtered versions of the same taxonomy for generic admin accounts.

- [x] **Step 1: Replace the Super Admin group definitions**

  Keep the existing item helper and canonical routes, but return the approved group order. Add `System Settings` with `system_settings.manage|scholarship.rules.manage` plus `roles: ['superadmin']`, and `Activity Logs` with `audit.logs.view` plus `roles: ['superadmin']`. Do not alter any route middleware or permission definitions.

- [x] **Step 2: Run the focused navigation tests to verify GREEN**

  Run the Task 1 command.

  Expected: PASS, including the Super Admin group order, route metadata, and restricted-role visibility assertions.

### Task 3: Update the audit record and verify the branch

**Files:**
- Modify: `docs/module-audit-2026-12-12.md`

**Interfaces:**
- Consumes: the grouped `NavigationService` contract and passing tests from Tasks 1–2.
- Produces: an audit table that matches the current sidebar and clearly distinguishes canonical sidebar modules from role-specific/direct routes.

- [x] **Step 1: Update the audit executive result and canonical navigation table**

  Record 18 canonical Super Admin links, the six approved groups, and the new sidebar visibility of System Settings and Activity Logs. Keep existing module status findings unchanged.

- [x] **Step 2: Run full relevant verification**

  Run: `php artisan test --compact tests/Feature/ScholarshipOperationsNavigationTest.php tests/Feature/ScholarshipComplianceSidebarParityTest.php tests/Feature/ScholarUiBlueprintTest.php tests/Feature/RestrictedAdminAccessTest.php tests/Feature/GlobalSearchTest.php tests/Feature/ActivityLogsTest.php tests/Feature/SystemSettingsModuleTest.php`

  Also run: `php artisan view:cache` and `git diff --check`.

  Expected: all listed tests pass, Blade templates cache successfully, and the diff check is clean.

- [x] **Step 3: Perform final self-review**

  Review the source diff against the approved spec, confirm no route or permission files changed, and record any remaining browser-verification limitation in the ledger and final handoff.
