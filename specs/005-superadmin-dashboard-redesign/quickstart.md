# Quickstart: Superadmin Dashboard Redesign

## Prerequisites

- Existing Laravel environment is configured.
- Database is migrated and seeded with the existing roles and permissions.
- An authenticated Superadmin account is available.

## Validation scenarios

1. Visit `/admin-dashboard` as a Superadmin.
   - Expect `Scholarship Overview`.
   - Expect `Scholarship Activity`, `Quick Actions`, and `Upcoming Activities`.
   - Confirm term filtering and Livewire refresh remain available.
2. Visit `/admin-dashboard` as an admin or department head.
   - Expect the existing `Admin Operations` and attendance-oriented dashboard.
   - Confirm permission-aware workspace links remain unchanged.
3. At a narrow viewport, verify the dashboard cards stack and primary links are
   not clipped or horizontally overflowing the page.

## Commands

```bash
php artisan test --compact tests/Feature/DashboardPresentationTest.php tests/Feature/DashboardQuickActionsTest.php
php artisan view:cache
npm run build
```
