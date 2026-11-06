# GRC e-Scholar Attendance

## Local role accounts

These accounts are local development fixtures only. Do not use them in production or commit real user credentials here. Rotate or remove them before sharing a deployed environment.

The accounts are created by `RoleAccountsSeeder`, which only runs in `local` and `testing` environments. Re-running the seeder does not reset existing passwords.

```bash
php artisan db:seed --class=RoleAccountsSeeder --no-interaction
```

| Role | Email | User code |
| --- | --- | --- |
| Superadmin | `role.superadmin@grc-attendance.local` | `ROLE-SA-0001` |
| Admin | `role.admin@grc-attendance.local` | `ROLE-ADM-0001` |
| Department Head | `role.department-head@grc-attendance.local` | `ROLE-DH-0001` |
| Cell Group Leader | `role.cell-group-leader@grc-attendance.local` | `ROLE-CGL-0001` |
| Pastor | `role.pastor@grc-attendance.local` | `ROLE-PST-0001` |
| Employee | `role.employee@grc-attendance.local` | `GRC1126-901` |
| Student | `role.student@grc-attendance.local` | `ROLE-STU-0001` |

Temporary passwords are generated when an account is first created and printed once by the seeder. They are intentionally not stored in this repository.

The fixture accounts are already email-verified and onboarded so each role can be tested immediately. The existing configured superadmin account is separate and is not changed by this seeder.
