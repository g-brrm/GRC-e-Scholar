# Fix Pagination Scroll-to-Top Behavior

## Problem
Clicking Prev/Next on pagination scrolls the page to the `<body>` top. This happens because the Livewire pagination view (`simple-tailwind.blade.php`) has an explicit `scrollIntoView({ behavior: 'smooth', block: 'start' })` JavaScript snippet targeting `body` on every pagination button click.

## Decision
**Option 1: Set `$scrollTo = false`** in `simple-tailwind.blade.php` — disables auto-scroll entirely on pagination.

Rationale over other options:
- **Option 2** (scroll to table container): More complex, requires identifying the correct container selector, and still moves the viewport unnecessarily.
- **Option 3** (per-component `$scrollTo` override): Over-engineered — adds code to the Livewire component for something that should be a global UX default.
- **Option 1** is correct because: the user is already at the bottom of the table when they click Next/Prev. Staying there is expected behavior. No forced scroll = no disorientation.

## Change

**File:** `resources/views/vendor/livewire/simple-tailwind.blade.php`

**Line 2-3:** Change default `$scrollTo` from `'body'` to `false`:

```php
// Before:
if (! isset($scrollTo)) {
    $scrollTo = 'body';
}

// After:
if (! isset($scrollTo)) {
    $scrollTo = false;
}
```

This single-line change causes `$scrollIntoViewJsSnippet` to be an empty string (line 6-10), which means the `x-on:click` on Prev/Next buttons becomes a no-op. No scroll behavior fires.

## Validation
1. Navigate to `/students`
2. Scroll down to see table rows
3. Click "Next" — viewport should stay at the same scroll position (near bottom of page)
4. Click "Prev" — same behavior
5. Verify other paginated pages (e.g., Employees, Roles) also no longer scroll to top
