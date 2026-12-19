# Data Model: Unified Reference-Style Table Surface

This feature has no data-model changes.

The table surface consumes existing Livewire state and existing rendered
records. It does not introduce entities, fields, migrations, persistence, or
client-side selection state. Existing selection state and bulk-action behavior
remain owned by their current Livewire components.

## Existing presentation inputs

| Input | Owner | Contract |
|---|---|---|
| Rows and columns | Existing Livewire component/view | Preserve existing records, ordering, columns, and empty states. |
| Selection count and checked rows | Existing Livewire component/view | Preserve existing bindings and 0/1/2+ bulk threshold. |
| Permissions and action menus | Existing policies/Livewire/Blade guards | Preserve authorization and existing handlers. |
| Table surface tokens | Shared CSS | Apply common dark/light surface, border, text, and spacing tokens. |
| Scroll region | Existing Blade wrapper | Keep wide tables scrollable inside the named region. |
