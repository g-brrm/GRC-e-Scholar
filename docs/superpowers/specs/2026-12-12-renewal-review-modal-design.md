# Renewal Review Modal Distilled Workspace

## Intent

Make the renewal-review modal easier to scan and act on. The reviewer should
understand the student, approval readiness, current evidence, selected
document, and next action without competing card treatments or repeated visual
emphasis.

## Goals

- Keep the existing renewal evidence, document preview, rejection flow, and
  approval permissions unchanged.
- Establish one clear review flow: identity → readiness → evidence/document →
  decision.
- Reduce visual clutter by using one compact readiness summary, a flat evidence
  list, a quiet document toolbar, and a focused preview surface.
- Keep the header and decision footer fixed while the review body remains
  usable at shorter viewport heights.
- Preserve keyboard focus, labels, status text, loading states, and mobile
  stacking.

## Non-goals

- No changes to renewal approval, rejection, voucher, or document-verification
  business rules.
- No removal of evidence or submitted snapshot data; the snapshot remains
  available through progressive disclosure.
- No new dependencies or replacement modal framework.

## Approved approach

Use a two-column review workspace with distilled surfaces. The left column
contains a compact readiness strip, current evidence rows, and a collapsed
submitted snapshot. The right column keeps the document selector as a small
toolbar and gives the document preview the strongest visual weight. The footer
retains Return to queue, Reject, and Approve in that order, with existing
permission and disabled-state behavior.

Alternative single-column and styling-only approaches were rejected: the first
slows desktop reviewers, while the second leaves the current information
hierarchy intact.

## Constraints

- Implement in `resources/views/livewire/review-queues/renewal-approval-queue.blade.php`
  and the existing shared CSS layer.
- Use the project's Blade, Livewire, Alpine, Flux, and Tailwind conventions.
- Keep dark and light themes readable with semantic color cues paired with
  text labels.
- Verify the rendered Livewire component and the existing renewal workflow
  tests.
