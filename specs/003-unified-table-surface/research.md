# Research: Unified Reference-Style Table Surface

## Existing repository contract

- `resources/css/app.css` imports `resources/css/queueing-reference.css` and
  already contains application-level focus and control rules.
- `resources/css/queueing-reference.css` already defines the shared
  `admin-table-panel` and `data-responsive-table` table selectors, dark/light
  variables, separators, action-column alignment, pagination, and horizontal
  scrolling.
- Repository inventory found the active Livewire table views generally use
  `admin-table-panel` or `data-responsive-table`. A read-only specialist audit
  identified uncovered nested tables in the Teams members modal and Attendance
  Review activity modal, plus legacy raw tables in the portal and Super Admin
  templates. The exact rendered wrapper is the source of truth before each
  hook is added.
- The shared `x-bulk-action-menu` component already owns the 0/1/2+ selection
  threshold. The table feature must style and align that existing surface, not
  duplicate its state logic.

## Modern web guidance applied

The retrieved `responsive-table` guide recommends semantic table elements,
keyboard-scrollable named regions, sticky headers for long scroll contexts, and
bounded horizontal overflow. The existing application already uses semantic
Flux/HTML table markup and several `role="region"`/`tabindex="0"` wrappers, so
the plan extends that contract rather than converting tables into cards.

The retrieved `accessibility` and `form-factor-adaptation` guides recommend
native controls, visible `:focus-visible` indicators, and minimum touch target
sizes. Existing controls and labels remain in place; CSS changes must not hide
interactive elements or remove browser focus behavior.

## Decision log

| Decision | Reason |
|---|---|
| Reuse `admin-table-panel` and `data-responsive-table` | Active Livewire tables already use these hooks; one shared change gives broad coverage with a small diff. |
| Add hooks only to uncovered table wrappers | The Teams/Attendance Review modal tables and legacy raw tables need explicit coverage; existing panels should not be rewritten. |
| Keep existing overflow model | The product has already chosen horizontal table scrolling instead of mobile card transformation; changing it would alter workflows and increase markup complexity. |
| Preserve light mode | The screenshot is dark-theme reference material, but the application exposes a light theme and must remain usable. |
| Do not add a new table component | Flux and raw tables have different generated markup, and existing module-specific columns/actions should not be rewritten for visual consistency. |

## Unknowns resolved by inspection

- The table styling is not missing globally; it exists in the shared reference
  stylesheet. The visible gap is incomplete wrapper coverage and insufficiently
  explicit final overrides for the screenshot hierarchy.
- No database, route, or permission changes are needed because the requested
  change is presentation-only.
- Terminal activity and assignment-only selection tables are not bulk-action
  surfaces; they keep their existing behavior and specialized data tokens.
