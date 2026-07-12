# Plan: Remove Redundant Header Buttons

## Context

The Students (and all role-based user management) page header has **5 action buttons**: Add, Import, Latest Import Status, Download Template, CSV Fallback, Download Guide. The **Import Students modal** already contains a "Need a template?" section with both "Download Excel Template" and "CSV" buttons — calling the exact same backend methods. The header buttons are therefore redundant and create UI clutter (especially on mobile with horizontal overflow).

## What Changes

### 1. `resources/views/livewire/user-management/managed-role-users.blade.php`

**Remove from page header (lines 74-95):**
- "Download Template" button (`wire:click="downloadTemplate"`)
- "CSV Fallback" button (`wire:click="downloadCsvTemplate"`)

**Keep in page header:**
- "Add Student" button
- "Import Students" button
- "Latest Import Status" button
- "Download Guide" button (unique — not in the modal)

**No changes to the import modal** — it already has both template download buttons in the "Need a template?" section (lines 435-467). This is the correct location: user clicks Import → modal opens → sees template download options right next to the file upload.

### 2. No backend changes needed

Both `downloadTemplate()` and `downloadCsvTemplate()` Livewire methods remain intact. They're still called by the modal's buttons.

## Verification

1. `composer run visible` — clear caches, rebuild assets
2. Open Students page → verify only 4 header buttons remain (Add, Import, Latest Import Status, Download Guide)
3. Click "Import Students" → modal opens → verify "Download Excel Template" and "CSV" buttons present in "Need a template?" section
4. Test both download buttons in the modal still work
5. Test the same change on Employees, Cell Group Leaders, Pastors pages (they all use the same `managed-role-users.blade.php` component)
