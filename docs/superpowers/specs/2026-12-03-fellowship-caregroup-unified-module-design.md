# Fellowship & Caregroup Unified Module Design

## Intent

Keep fellowship structure and fellowship schedule management inside one admin module so the schedule table and controls are visible immediately without a separate manage-schedules action or page jump.

## Chosen approach

The existing `FellowshipCaregroup` Livewire page always renders the existing `FellowshipSchedules` Livewire component inline. The existing `admin.fellowship-schedules` route remains available for compatibility and direct access.

## Goals

- Keep the browser URL and main module identity on `admin.fellowship-caregroup`.
- Preserve schedule CRUD, attendance records, validation, and authorization.
- Keep schedule controls protected by `fellowship.schedules.manage`.

## Non-goals

Fellowship and caregroup verification queues remain separate workflows for this pass. No route, permission, database table, or existing direct schedule screen is removed.

## Validation

Livewire tests cover the always-visible inline schedule table and controls, direct schedule access remains green, and the rendered page contains no navigation link or separate manage-schedules action.
