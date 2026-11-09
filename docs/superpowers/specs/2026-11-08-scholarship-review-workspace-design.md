# Scholarship Application Review Workspace Design

## Intent

Make the existing Updating and Renewal approval queues usable as one review workspace. A reviewer should open an application, see the student and term context, immutable rule/evaluation snapshot, current verification evidence, document state where applicable, and authorized decision controls without leaving the filtered queue.

## Approaches

1. **Enrich the existing queue modals (recommended).** Add a shared read-only review context to the existing `ReviewQueue` component and present it with small Alpine tabs in the current Updating and Renewal modals. This preserves routes, Livewire actions, authorization, and queue filters with the smallest risk.
2. **Create a new application-review route/component.** This could share more UI but introduces another route, state handoff, authorization surface, and return-to-filter problem for little benefit.
3. **Move compliance logic into a new review API/read model.** This is unnecessary for a presentation gap and risks duplicating the already-tested compliance and snapshot logic.

The recommended approach is selected because the existing queues already enforce scope and expose the authorized actions. The new UI will clearly distinguish the immutable submitted snapshot from current operational evidence; it will never recalculate or overwrite historical application snapshots.

## Goals

- Show student identity, academic term, application purpose/status, submitted date, rule version, and evaluation timestamp.
- Show completed/required Gratis, Fellowship, Caregroup, Devotion, and academic evidence using existing service methods and the application’s scoped rule set.
- Show Renewal Old COR/Gradeslip status and protected preview links without exposing Drive URLs.
- Keep approve/reject/verify actions in the existing Livewire components and preserve the current filtered queue on close.
- Provide keyboard-accessible tabs, focus states, loading feedback, and usable narrow-screen layout with existing Flux/Tailwind conventions.

## Non-goals and constraints

- No new route, migration, permission, dependency, compliance rule, QR behavior, document endpoint, approval rule, or voucher behavior.
- Immutable `rule_snapshot` and `evaluation_snapshot` / `compliance_snapshot` remain the source of submitted eligibility evidence.
- Current evidence is read-only context for pending review and is labeled separately from the submitted snapshot.
- Existing dirty worktree, routes, authorization, and unrelated changes must be preserved.

## Acceptance

Updating and Renewal queue presentation tests prove the workspace renders identity, term, rule version, snapshot status, evidence labels, and authorized action controls. Renewal document links continue to use `scholarship.documents.file`. Focused Pest tests, Pint, visible frontend build, full Pest, and browser checks pass; the final report distinguishes browser-simulated mobile coverage from unavailable physical-device/live-Drive checks.
