# fellowship & caregroup structure

## decision

Keep `fellowship_schedules` as the existing fellowship record. A caregroup belongs to one fellowship schedule, so the new structure is:

```text
fellowship schedule
├── pastors
└── caregroups
    ├── cell group leaders
    └── scholar members
```

This connects the requested data without adding a duplicate top-level fellowship table or changing the existing attendance tables.

## data changes

- `caregroups`: `fellowship_schedule_id`, `name`, timestamps, unique name per fellowship.
- `fellowship_schedule_pastor`: many pastors per fellowship.
- `caregroup_leader`: many cell group leaders per caregroup.
- `caregroup_student`: many scholar members per caregroup.
- Existing text fields and attendance tables stay available for legacy data and attendance workflows.

## structure screen

The new `Fellowship & Caregroup` screen is one admin/superadmin module. It selects a fellowship, assigns pastors, creates or removes caregroups, and assigns leaders and scholar members. Existing schedule, fellowship attendance, caregroup attendance, and verification routes remain intact and are grouped beneath the same navigation branch.

## access

`fellowship.structure.manage` is granted to `admin` and `superadmin`. Scholarship-position operators keep their compact student-record and attendance menu; legacy routes and permissions are not removed.

## non-goals

- No sample spreadsheet rows are imported.
- No migration of legacy `users.fellowship` or `users.caregroup` text values.
- No merge of fellowship and caregroup attendance records.
- No deletion of the existing standalone management routes.
