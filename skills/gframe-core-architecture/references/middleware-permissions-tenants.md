# Middleware, Permissions, and Tenants

## Project Rule

- Do not modify GFrame middleware or routing to fit one project's schema or business rules.
- Shared fixes belong in the GFrame repository; project adapters belong in the application's `app/` and `config/` layers.
- Never patch `packages/gorvet/gframe` or rebuild a duplicated local core.

## Middleware Roles

Current middleware names include `guest`, `auth`, `admin`, `role:*`, `can:*`, CSRF, honeypot, and transport guards.

Authentication middleware reads the normalized `$_SESSION['auth']` identity as its only identity contract.

## Permission Modes

`can:*` operates in two modes:

- global permissions when tenancy configuration is omitted;
- tenant permissions when tenant key and tenant table are both configured.

Global user roles configured in `auth.global_roles` are an explicit exception: they use assigned global permissions without a tenant membership, including direct service authorization with a tenant ID. They do not gain a full bypass or superadministrator identity. The default list is empty; modules still validate the concrete resource scope.

Ordinary tenant permission checks use `TenantContextResolver`, which requires any present route/request/session identities to agree. It recognizes the configured key, `tenant_id` and the supported session variants; `project_id` is not an additional universal tenant key. Missing, invalid or conflicting IDs fail the ordinary tenant check. Global mode does not require an ID; defining only one tenancy setting is invalid when tenant mode is evaluated.

The superadministrator bypass precedes ordinary tenant resolution. Do not infer from a successful permission check that a module's tenant scope was also validated. Multimedia uses `TenantContextResolver::active()` and requires an existing session scope. Tenant switching needs a server-authorized application flow, not a request value that silently replaces active session state.

Roles are permission templates. `RolePermissionService` resolves effective permissions from the session, including global and tenant-specific user overrides.

For driver guarantees, managed-session invalidation and the full resolution rules, read the matching-version [auth session and tenancy reference](../../gframe-auth-access/references/sessions-and-tenancy.md). Keep this companion when copying the canonical skills, or read it from the project's resolved package.

## Administrative Hierarchy

- Installation creates one unique superadministrator as the first user.
- `superadministrator` is a protected system role and bypasses `admin` and `can:*` checks.
- Additional administrators are optional and never become superadministrators implicitly.
- `admin.access` defines which ordinary roles pass the `admin` middleware.
- The superadministrator account must remain protected from self-deactivation and delegated administration.

## Tenant Assignment

Tenant mode requires an explicit active row in `tenant_memberships`. Owning a project record does not grant framework permissions implicitly.

Auth creates users and a global role only. The application module that creates a tenant must also create its `owner` membership atomically. The generic `tenants` table has no owner column; do not infer ownership from submitted IDs. An active owner may manage `gestor` memberships, and a gestor may leave. Read `docs/permisos.md` from the matching GFrame package for installation variants, ownership verification and the transaction example; package discovery is described in the auth reference above.

## Boundary Rule

- middleware decides request access;
- controllers orchestrate after access is granted;
- models do not enforce route middleware;
- application policies handle domain-specific visibility, areas, and editorial rules.
