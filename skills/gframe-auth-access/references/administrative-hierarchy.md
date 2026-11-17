# Administrative Hierarchy

- Installation creates the first user as the unique superadministrator.
- The first user receives the protected system role `superadministrator`; no duplicate boolean flag is used by the normalized schema.
- Superadministrators pass `admin` and `can:*` middleware regardless of ordinary role.
- Other roles pass `admin` only through the `admin.access` permission.
- An administrator never receives superadministrator identity implicitly.
- `auth.global_roles` (default `[]`) gives selected global user roles platform scope, not a permission bypass. Each action requires its global template/user override; tenant memberships do not confer this scope. `role()` exposes `global_scope` separately from `bypass`. Keep `isSuperadministratorRole` exclusive to the protected identity.
- Only the superadministrator may manage administrator assignments when the application exposes that feature.
- Applications may add specialists, workers, editors, or other roles without changing the framework hierarchy.
- The superadministrator role cannot be reassigned, removed, renamed, or deleted through ordinary role management.
- Middleware resolves the stored role for authorization and does not trust a session role slug as sufficient authority.
