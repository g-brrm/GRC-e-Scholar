<!--
Sync Impact Report
- Version change: template → 1.0.0
- Modified principles: replaced all scaffold placeholders with project governance
  for correctness, UX consistency, scoped changes, verification, and data safety.
- Added sections: Technical Constraints; Development Workflow & Quality Gates.
- Removed sections: none; the scaffold sections were completed rather than removed.
- Deferred TODOs: none.
-->

# GRC e-Scholar Attendance Constitution

## Core Principles

### I. Correctness and Evidence

Work MUST be based on the actual repository behavior and current project
documentation. Before changing code, the relevant files MUST be inspected;
claims about completion MUST be backed by a reproducible command, test result,
or clearly identified visual check. Unknown behavior MUST be labeled as
unknown instead of being inferred as fact.

### II. Task-First UX and Consistency

Interfaces MUST prioritize the user's task with clear hierarchy, one primary
action, consistent spacing and components, accessible labels and focus states,
responsive behavior, and explicit loading, empty, error, and success states.
Existing patterns MUST be reused before introducing new ones. Visual polish
MUST reduce clutter or ambiguity rather than add decoration.

### III. Small, Scoped Changes

Changes MUST address the requested behavior with the smallest reviewable diff.
Unrelated edits, speculative refactors, dead code, placeholder UI, and
duplicated patterns MUST NOT be introduced. Existing user changes MUST be
preserved, and project conventions MUST take precedence over theoretical
alternatives unless a deviation is documented and justified.

### IV. Verification Before Completion

Every implementation MUST be verified at the narrowest useful level first,
then with the relevant broader checks. Tests MUST follow the project's Pest
and Livewire conventions. Views and interactive states MUST be checked for
rendering and behavior when a browser is available. Completion MUST state the
exact checks run and any unverified areas.

### V. Safe Data and Authorization

User data MUST NOT be deleted, moved, or overwritten without explicit scope
and approval. Mutating actions MUST validate input and enforce authorization
at the action boundary. Sensitive values MUST remain out of source control,
and destructive operations MUST use a reversible or reviewable path whenever
practical.

## Technical Constraints

The application uses Laravel 13, Livewire 4, Flux UI 2, PHP 8.3+, Vite, and
Pest 4. New code MUST follow the existing class-based Livewire and Blade view
conventions, use Flux components where an appropriate free component exists,
and keep presentation concerns in Blade/CSS rather than PHP classes. Database
and authorization behavior MUST follow the existing Laravel services,
policies, and permission patterns.

## Development Workflow & Quality Gates

Non-trivial work MUST follow: investigate, specify, plan, task-breakdown,
implement, verify, and converge. The repository's Spec Kit artifacts live in
`specs/<feature>/`, with the constitution in `.specify/memory/`. A feature is
not complete while required tasks remain open, relevant tests fail, or a
known requirement is only assumed rather than verified. Formatting, view
compilation, focused tests, and relevant build checks MUST be run according to
the risk of the change.

## Governance

This constitution governs project work alongside the repository's `AGENTS.md`;
more specific project instructions may add constraints but MUST NOT weaken
these principles without an explicit amendment. Amendments require updating
this file, recording the version/date change and rationale in the sync impact
report, and checking affected plans and tasks for compliance. Versioning uses
semantic versioning: MAJOR for incompatible governance changes, MINOR for new
or materially expanded principles, and PATCH for clarifications. Every feature
review MUST check scope, authorization, accessibility, and verification gates.

**Version**: 1.0.0 | **Ratified**: 2026-12-12 | **Last Amended**: 2026-12-12
