# Phase 0 Legacy Import

This document defines how `attendance-grcV2` imports module content exported from `attendance-grc`.

## Import Command

Run all modules in dependency-safe order:

```bash
php artisan legacy:import all
```

Run a single module:

```bash
php artisan legacy:import users
```

Use a custom directory:

```bash
php artisan legacy:import all --path="E:/exports/legacy"
```

Default import directory:

`storage/app/legacy`

## Required Files

- `roles_permissions.json`
- `departments.json`
- `academic_terms.json`
- `users.json`
- `system_settings.json`
- `attendance_logs.json`

## Minimum JSON Shapes

### `roles_permissions.json`

```json
{
  "permissions": ["departments.manage", "users.admins.manage"],
  "roles": ["superadmin", "admin"],
  "role_permissions": {
    "superadmin": ["departments.manage", "users.admins.manage"],
    "admin": ["departments.manage"]
  }
}
```

### `departments.json`

```json
[
  {
    "code": "CIT",
    "name": "College of Information Technology",
    "description": "Main IT department"
  }
]
```

### `academic_terms.json`

```json
[
  {
    "academic_year_start": 2025,
    "academic_year_end": 2026,
    "semester": "2nd Semester",
    "starts_on": "2026-01-15",
    "ends_on": "2026-05-30",
    "is_active": true
  }
]
```

### `users.json`

```json
[
  {
    "user_code": "GRC-SA-0001",
    "first_name": "GRC",
    "middle_name": null,
    "last_name": "Super Admin",
    "name": "GRC Super Admin",
    "email": "superadmin@grc-attendance.local",
    "department_code": "CIT",
    "academic_year_start": 2025,
    "academic_year_end": 2026,
    "semester": "2nd Semester",
    "status": "active",
    "password": "$2y$12$...",
    "roles": ["superadmin"]
  }
]
```

### `system_settings.json`

```json
[
  {
    "key": "school_name",
    "value": "GRC e-Scholar",
    "type": "string",
    "group": "general",
    "description": "System display name"
  }
]
```

### `attendance_logs.json`

```json
[
  {
    "user_code": "STU-00001",
    "academic_year_start": 2025,
    "academic_year_end": 2026,
    "semester": "2nd Semester",
    "log_date": "2026-05-10",
    "time_in": "2026-05-10 07:59:00",
    "time_out": "2026-05-10 17:02:00",
    "status": "on_time",
    "method": "manual_entry"
  }
]
```
