# User Management

## Database migration

Run `SETUP.bat` after pulling this feature. It applies `database/migrations/20261205_create_users.sql` using only `CREATE TABLE IF NOT EXISTS`; it does not reset, delete, or modify the existing `lost_*` tables.

The fresh-database convenience script `database/tulfms.sql` includes the same `users` table definition for manual installations.

`users` is the authoritative identity table. `lost_reporters` remains a separate, minimal profile snapshot maintained by the Lost Reporting module for its existing foreign keys and report history.

The first Administrator is a deployment responsibility: create a normal account through registration, then have a trusted database administrator promote it in a controlled environment. Public registration never assigns a privileged role.

## Pages

| Page | Route | Access |
| --- | --- | --- |
| Registration | `?route=register` | Public; creates `Student` only |
| Login | `?route=login` | Public |
| Profile | `?route=profile` | Authenticated active user |
| Account security | `?route=account` | Authenticated active user |
| User administration | `?route=admin/users` | Active `Administrator` only |

Authentication writes the shared `TULFMS_SESSION` value `tulfms_user_id`, preserving the session contract used by Lost Reporting. Roles are loaded from the server-side `users` record for every protected request; `tulfms_user_role` is not trusted for authorisation.

## Security controls

- Passwords use `password_hash(PASSWORD_DEFAULT)` and `password_verify()`; hashes are never displayed.
- Login, registration, profile, account, logout, and administrator updates require CSRF protection where they change state.
- Suspended users cannot access protected pages, including their existing Lost Reporting session.
- Users cannot submit roles or status during registration/profile updates.
- Administrators cannot change their own role/status, and the last active Administrator cannot be removed or suspended.

Notification functionality and notification APIs are intentionally not included in this change.
