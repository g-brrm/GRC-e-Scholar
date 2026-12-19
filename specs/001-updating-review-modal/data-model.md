# Data Model: Updating Review Modal Alignment

This feature adds no tables, columns, relationships, or persisted state. The
modal consumes the existing read-only review context.

## Updating application review context

- **UpdatingApplication**: The selected Updating submission. Existing fields
  used by the review context include `status`, `submitted_at`, `user`,
  `academicTerm`, `scholarshipCycle`, `scholarshipRuleSet`, `rule_snapshot`,
  and `evaluation_snapshot`.
- **Application evidence**: Display fields derived from the selected record:
  student name, user code, department, term, purpose, submission date, rule
  version, evaluated time, snapshot integrity, and snapshot status.
- **Current requirements**: A read-only map of current evidence entries. Each
  entry has a label, completed value, required value, unit, status, and
  completion state.
- **Submitted snapshot**: A read-only map containing integrity status,
  completion state, policy state, and captured requirement results.
- **Readiness**: A read-only evaluation containing `is_ready`, a label, and
  zero or more blocking reasons. It controls the existing approval affordance;
  it is not persisted by this feature.

## Relationships and invariants

- The selected application remains scoped by the existing review queue query and
  authenticated permissions.
- The submitted snapshot remains immutable in the modal; expanding the section
  must not modify it.
- The modal must not assume Renewal document relations for Updating records.
