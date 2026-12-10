# Fellowship & Caregroup Unified Module Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:executing-plans` to implement this plan task-by-task.

**Goal:** Keep schedule management inside the Fellowship & Caregroup module without removing the existing direct schedule route.

**Architecture:** Render the existing `FellowshipSchedules` component inline on every `FellowshipCaregroup` render, and let the child suppress its standalone breadcrumb/header when embedded. Preserve all existing schedule methods and permission checks.

**Tech Stack:** Laravel, Livewire, Flux UI, Blade, Pest.

**Spec:** `docs/superpowers/specs/2026-12-03-fellowship-caregroup-unified-module-design.md`

## Global Constraints

- Existing schedule CRUD and attendance behavior remain unchanged.
- `admin.fellowship-schedules` remains a working direct route.
- The unified page must not expose a second-module navigation link or a separate manage-schedules action.
- Existing unrelated working-tree changes remain untouched.

## Review Focus

- Schedule controls remain protected by `fellowship.schedules.manage`.
- Direct schedule routes must still mount the standalone schedule header.
- Inline schedule rendering must keep modal state isolated to the nested Livewire component.
- Structure management remains visible below the inline schedule workspace.

### Task 1: Lock the inline module behavior

**Files:**
- Modify: `tests/Feature/FellowshipCaregroupOperationsTest.php`

**Steps:**

1. Add a failing Livewire test proving the schedule table and controls render immediately.
2. Add source assertions that the unified view has no manage-schedules action or link to `admin.fellowship-schedules`.
3. Run the focused test and confirm it fails before the permanent inline render.

### Task 2: Render the schedule workspace permanently

**Files:**
- Modify: `app/Livewire/FellowshipCaregroup.php`

**Steps:**

1. Remove the parent-owned schedule toggle state and actions.
2. Render `FellowshipSchedules` in embedded mode directly beneath the unified module header.
3. Keep structure authorization unchanged.
4. Run the focused Livewire test and confirm the schedule workspace is immediately present.

### Task 3: Embed the existing schedule component

**Files:**
- Modify: `app/Livewire/FellowshipSchedules.php`
- Modify: `resources/views/livewire/fellowship-caregroup.blade.php`
- Modify: `resources/views/livewire/fellowship-schedules.blade.php`

**Steps:**

1. Add an optional `embedded` mount property to the schedule component.
2. Hide only the standalone breadcrumb/header when embedded; retain tables, forms, modals, and actions.
3. Remove the cross-page anchor, toggle, and return action.
4. Keep the schedule component rendered under the same Fellowship & Caregroup page.
5. Run the focused feature tests, direct schedule health tests, the asset build, and whitespace checks.
