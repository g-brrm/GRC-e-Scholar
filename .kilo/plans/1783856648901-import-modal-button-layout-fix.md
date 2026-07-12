# Fix: Import Modal Upload Button Layout

## Problem

When the user clicks "Run Import" and the file is uploading, the submit button switches to the "Uploading file…" state. The button layout breaks — the spinner and text lose their horizontal alignment, and the button expands disproportionately.

## Root Cause

Livewire v4's `toggleBooleanStateDirective()` (in `livewire.esm.js:11533`) determines the display value for `wire:loading` by checking for explicit modifiers (`.flex`, `.inline-flex`, etc.). Without a modifier, it **defaults to `display: inline-block`**.

```javascript
let display = ["inline", "list-item", "block", "table", "flex", "grid", "inline-flex"]
  .filter((i) => directive2.modifiers.includes(i))[0] || "inline-block";
```

The current code uses bare `wire:loading` and `wire:loading.remove` without display modifiers:

```html
<span wire:loading.remove wire:target="importFile" class="inline-flex items-center gap-2">…</span>
<span wire:loading wire:target="importFile" class="inline-flex items-center gap-2">…</span>
```

When the loading state activates, Livewire sets `style="display: inline-block"` on the visible span, **overriding** the Tailwind `inline-flex` class. This kills:
- `items-center` — vertical centering of SVG + text breaks
- `gap-2` — horizontal gap between spinner and text disappears
- The button width shifts because the content reflows differently

## Fix

**File:** `resources/views/livewire/user-management/managed-role-users.blade.php`

Add `.inline-flex` modifier to both `wire:loading` directives so Livewire uses `display: inline-flex` instead of the default `display: inline-block`:

### Line 509 — Default state span
```diff
- <span wire:loading.remove wire:target="importFile" class="inline-flex items-center gap-2">
+ <span wire:loading.remove.inline-flex wire:target="importFile" class="inline-flex items-center gap-2">
```

### Line 517 — Loading state span
```diff
- <span wire:loading wire:target="importFile" class="inline-flex items-center gap-2">
+ <span wire:loading.inline-flex wire:target="importFile" class="inline-flex items-center gap-2">
```

This ensures Livewire's inline `style="display: inline-flex"` is consistent with the Tailwind CSS class, preserving flex alignment (`items-center`) and spacing (`gap-2`) during both states.

## Scope

- Single file, two lines changed
- No behavioral change — only fixes display value alignment between Livewire's inline style and Tailwind's CSS class
- Applies to both default and loading states for consistency

## Validation

1. `composer run visible` to clear caches
2. Navigate to `/students` → click "Import Students"
3. Select a file → click "Run Import"
4. Verify: spinner and "Uploading file…" text are horizontally centered in the button
5. Verify: button width does not jump between "Run Import" and "Uploading file…" states
6. Verify: Cancel and submit buttons remain in a horizontal row throughout
