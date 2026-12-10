# Admin Navigation Consolidation Plan

> **For the implementer:** REQUIRED SUB-SKILL: Use `superpowers:executing-plans` to execute this plan task-by-task.

**Spec:** `docs/superpowers/specs/2026-12-03-admin-navigation-consolidation-design.md`

**Goal:** Present fewer, expandable management modules while retaining every existing route and permission boundary.

**Architecture:** Keep role-specific menus unchanged. Reuse the existing sidebar renderer and compose management modules as single leaf items with route aliases.

**Constraints:** Preserve unrelated working-tree changes. Do not delete routes or authorization rules. Verify with focused Pest tests, the asset build, and rendered HTML.

## Task 1: Lock the consolidated navigation contract

**Files:**
- Modify: `tests/Feature/ScholarshipOperationsNavigationTest.php`
- Modify: `tests/Feature/ScholarshipComplianceSidebarParityTest.php`
- Modify: `tests/Feature/ScholarshipRolesAccessTest.php`

**Steps:**

1. Add or update assertions for `Attendance`, `Requirements`, and `Scholarship Lifecycle`.
2. Assert management items have no nested children and expose one route each.
3. Keep route access and role-specific flat-menu assertions intact.
4. Run the focused navigation tests and confirm the new assertions fail against the current flat management menu.

**Expected:** The tests fail because management items are currently nested and the old detailed labels remain.

## Task 2: Preserve the nested management tree

**Files:**
- Modify: `app/Services/NavigationService.php`

**Steps:**

1. Replace management branches with single leaf modules in `allMenuItems()`.
2. Add route aliases and combined permission checks to each consolidated item.
3. Keep route names available for existing pages, redirects, and search.
4. Leave role-specific menu paths unchanged.
5. Run the focused navigation tests and confirm they pass.

**Expected:** Admin and superadmin receive one-click consolidated modules; non-management menus remain unchanged.

## Task 3: Verify the rendered navigation

**Files:**
- No source changes expected.

**Steps:**

1. Run the focused navigation and access test set.
2. Run `npm run build`.
3. Request the dashboard HTML from the existing local Laravel server and confirm branch markers and consolidated labels render.
4. Run `git diff --check` and the Impeccable changed-file detector.

**Expected:** Tests, build, rendered HTML, and whitespace checks pass; no unrelated working-tree changes are altered.

## Review focus

- Permission filtering must keep a module visible when any consolidated permission is granted.
- Current-route highlighting must work through each module's route aliases.
- Existing role-specific menus must not gain management branches.
- The pre-existing `roles-permissions` route change must remain intact.
