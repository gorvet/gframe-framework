<?php

namespace GFrame\Tests;

use GFrame\Auth\RolePermissionService;
use GFrame\Config\ConfigRepository;
use GFrame\Session\SessionRuntime;
use GFrame\Tests\Support\InMemoryRoleModel;
use PHPUnit\Framework\TestCase;

final class RolePermissionServiceTest extends TestCase
{
    private array $session = [];
    private array $config = [];

    protected function setUp(): void
    {
        $this->session = $_SESSION ?? [];
        $this->config = ConfigRepository::get();
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = $this->session;
        ConfigRepository::replace($this->config);
        SessionRuntime::clearAuthorizationStale();
    }

    public function testSuperadministratorBypassesPermissions(): void
    {
        $service = new RolePermissionService(new InMemoryRoleModel());

        $result = $service->authorize(1, 'anything.manage');

        self::assertSame('success', $result['status']);
        self::assertTrue($result['data']['bypass']);
        self::assertSame('superadministrator', $result['data']['role']);
    }

    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function testGlobalAdministratorCanAuthorizeWithoutSessionUsingStoredPermissions(): void
    {
        define('DB_DEFAULT_CONNECTION', 'global_admin_cli');
        define('DB_CONNECTIONS', ['global_admin_cli' => ['driver' => 'sqlite', 'path' => ':memory:']]);
        define('TENANT', 'bot_id');
        define('TENANT_TABLE', 'bots');
        ConfigRepository::merge(['auth' => ['global_roles' => ['admin']]]);
        unset($_SESSION);
        $database = \DatabaseManager::connection();
        $database->exec("CREATE TABLE roles (role_id INTEGER PRIMARY KEY, name TEXT, slug TEXT, is_system INTEGER, security_version INTEGER, permissions_json TEXT)");
        $database->exec("CREATE TABLE users (user_id INTEGER PRIMARY KEY, role_id INTEGER, authorization_version INTEGER, permission_overrides_json TEXT)");
        $database->exec("INSERT INTO roles VALUES (2, 'Admin', 'admin', 0, 1, '{\"users.view\":true}')");
        $database->exec("INSERT INTO users VALUES (7, 2, 1, '{}')");
        $service = new RolePermissionService(new \GFrame\Auth\RoleModel());

        $result = $service->authorize(7, 'users.view');
        self::assertSame('success', $result['status']);
        self::assertSame('admin', $result['data']['role']);
        self::assertFalse($result['data']['bypass']);
        self::assertTrue($result['data']['global_scope']);
        self::assertSame('success', $service->authorize(7, 'users.view', 42)['status']);
        self::assertSame('forbidden', $service->authorize(7, 'users.manage')['code']);
        $database->exec("UPDATE users SET permission_overrides_json = '{\"users.view\":false}' WHERE user_id = 7");
        self::assertSame('forbidden', $service->authorize(7, 'users.view')['code']);
        self::assertSame('forbidden', $service->authorize(99, 'users.view')['code']);
        self::assertArrayNotHasKey('_SESSION', $GLOBALS);
    }

    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function testGlobalAdministratorsNeedAssignedPermissionsWithTenancyEnabled(): void
    {
        define('TENANT', 'bot_id');
        define('TENANT_TABLE', 'bots');
        ConfigRepository::merge(['auth' => ['global_roles' => ['admin']]]);
        $model = new InMemoryRoleModel();
        $model->roles[2]['slug'] = 'admin';
        $model->permissions[2] = ['admin.access', 'users.view'];
        $_SESSION['auth'] = ['id' => 2, 'role' => 'superadministrator'];
        $service = new RolePermissionService($model);
        $middleware = new \Middleware($service);

        $role = $service->role(2)['data'];
        self::assertSame('admin', $role['role']);
        self::assertTrue($role['global_scope']);
        self::assertFalse($role['bypass']);
        self::assertSame('success', $middleware->handle(['middleware' => ['can:users.view']])['status']);
        self::assertSame('forbidden', $middleware->handle(['middleware' => ['can:users.manage']])['code']);
        // Un administrador no necesita membresía para usar sus permisos en otro bot.
        self::assertSame('success', $service->authorize(2, 'users.view', 42)['status']);
        self::assertSame('forbidden', $service->authorize(2, 'users.manage', 42)['code']);
        $model->userOverrides[2][0]['users.view'] = false;
        SessionRuntime::markAuthorizationStale();
        self::assertSame('forbidden', $middleware->handle(['middleware' => ['can:users.view']])['code']);

        foreach (['owner', 'gestor'] as $slug) {
            $_SESSION['auth'] = ['id' => 2, 'role' => 'admin'];
            $model->roles[2]['slug'] = $slug;
            self::assertFalse($service->role(2)['data']['global_scope']);
            self::assertSame('forbidden', $middleware->handle(['middleware' => ['can:users.view']])['code']);
            self::assertSame('forbidden', $service->authorize(2, 'users.view', 42)['code']);
            $model->tenantRoles[2][42] = 2;
            self::assertSame('success', $service->authorize(2, 'users.view', 42)['status']);
            unset($model->tenantRoles[2][42]);
        }
    }

    public function testGlobalScopeConfigurationDoesNotChangeIdentityOrRoleProtection(): void
    {
        ConfigRepository::merge(['auth' => ['global_roles' => ['admin']]]);
        $model = new InMemoryRoleModel();
        $model->roles[2]['slug'] = 'admin';
        $service = new RolePermissionService($model);
        self::assertTrue($service->role(2)['data']['global_scope']);
        self::assertFalse($service->role(2)['data']['bypass']);
        self::assertSame('forbidden', $service->assignRole(2, 1, 2)['code']);
        self::assertSame('superadministrator', $model->findUserRole(1)['slug']);
        ConfigRepository::merge(['auth' => ['global_roles' => []]]);
        self::assertFalse($service->role(2)['data']['global_scope']);
        self::assertTrue($service->role(1)['data']['bypass']);
        self::assertSame('success', $service->authorize(1, 'anything.manage', 42)['status']);
    }

    public function testAdministratorsHaveIndividualPermissionsAndCannotFallBackToTenantGrants(): void
    {
        ConfigRepository::merge(['auth' => ['global_roles' => ['admin']]]);
        $model = new InMemoryRoleModel();
        $model->roles[2]['slug'] = 'admin';
        $model->permissions[2] = ['users.view'];
        $model->users[3] = 2;
        $model->userOverrides[3][0] = ['users.view' => false, 'bots.edit' => true];
        $model->tenantRoles[3][42] = 2;
        $model->userOverrides[3][42] = ['users.view' => true];
        $service = new RolePermissionService($model);

        foreach ([2, 3] as $userID) {
            $_SESSION['auth'] = ['id' => $userID];
            self::assertSame($userID === 2 ? 'success' : 'unauthorized', $service->authorize($userID, 'users.view', 42)['status']);
            self::assertSame($userID === 3 ? 'success' : 'unauthorized', $service->authorize($userID, 'bots.edit', 42)['status']);
            self::assertFalse($service->role($userID)['data']['bypass']);
        }
        ConfigRepository::merge(['auth' => ['global_roles' => []]]);
        self::assertFalse($service->role(3)['data']['global_scope']);
        self::assertSame('success', $service->authorize(3, 'users.view', 42)['status']);
    }

    public function testOrdinaryRoleRequiresAnAssignedPermission(): void
    {
        $model = new InMemoryRoleModel();
        $service = new RolePermissionService($model);

        self::assertSame('unauthorized', $service->authorize(2, 'content.publish')['status']);

        $model->permissions[2][] = 'content.publish';
        self::assertSame('success', $service->authorize(2, 'content.publish')['status']);
    }

    public function testOnlySuperadministratorCanCreateAndAssignRoles(): void
    {
        $model = new InMemoryRoleModel();
        $service = new RolePermissionService($model);

        self::assertSame('forbidden', $service->createRole(2, 'Editor', 'editor')['code']);

        $created = $service->createRole(1, 'Editor', 'editor');
        self::assertSame('role_created', $created['code']);
        self::assertSame('role_assigned', $service->assignRole(1, 2, (int)$created['role_id'])['code']);
        self::assertSame('editor', $model->findUserRole(2)['slug']);
    }

    public function testSuperadministratorRoleCannotBeAssignedOrRemoved(): void
    {
        $service = new RolePermissionService(new InMemoryRoleModel());

        self::assertSame(
            'superadministrator_role_protected',
            $service->assignRole(1, 2, 1)['code']
        );
        self::assertSame(
            'system_role_protected',
            $service->deleteRole(1, 1)['code']
        );
        self::assertSame(
            'superadministrator_role_protected',
            $service->assignRole(1, 1, 2)['code']
        );
    }

    public function testMiddlewareUsesRolePermissionsWhenIdentityHasRoleID(): void
    {
        $model = new InMemoryRoleModel();
        $model->permissions[2] = ['admin.access', 'content.publish'];
        $service = new RolePermissionService($model);
        $_SESSION = [
            'auth' => ['id' => 2, 'role_id' => 2, 'role' => 'registered'],
            'lastActivity' => time(),
        ];

        $middleware = new \Middleware($service);

        self::assertSame('success', $middleware->handle(['middleware' => ['admin']])['status']);
        self::assertSame(
            'success',
            $middleware->handle(['middleware' => ['can:content.publish']])['status']
        );
        self::assertSame(
            'forbidden',
            $middleware->handle(['middleware' => ['can:users.manage']])['code']
        );
    }

    public function testStaleSessionRefreshesPermissionsWithoutLoggingOut(): void
    {
        $model = new InMemoryRoleModel();
        $model->permissions[2] = ['content.publish'];
        $_SESSION = [
            'auth' => [
                'id' => 2,
                'role_id' => 2,
                'role' => 'registered',
                'role_version' => 1,
                'permissions' => ['content.read'],
            ],
        ];
        SessionRuntime::markAuthorizationStale();

        $result = (new RolePermissionService($model))->authorize(2, 'content.publish');

        self::assertSame('success', $result['status']);
        self::assertSame(['content.publish'], $_SESSION['auth']['permissions']);
        self::assertFalse(SessionRuntime::authorizationStale());
    }

    public function testTenantRoleIsATemplateAndUserOverridesHavePrecedence(): void
    {
        $model = new InMemoryRoleModel();
        $model->roles[3] = ['role_id' => 3, 'name' => 'Editor', 'slug' => 'editor', 'is_system' => 0, 'security_version' => 1];
        $model->permissions[3] = ['content.read', 'content.publish'];
        $model->tenantRoles[2][18] = 3;
        $model->userOverrides[2][18] = ['content.publish' => false, 'content.delete' => true];
        $_SESSION['auth'] = ['id' => 2, 'role_id' => 2, 'role' => 'registered'];
        $service = new RolePermissionService($model);

        self::assertSame('success', $service->authorize(2, 'content.read', 18)['status']);
        self::assertSame('unauthorized', $service->authorize(2, 'content.publish', 18)['status']);
        self::assertSame('success', $service->authorize(2, 'content.delete', 18)['status']);
    }

    public function testOnlyActiveTenantIsCachedAndChangingTenantReloadsItsMembership(): void
    {
        $model = new InMemoryRoleModel();
        $model->tenantRoles[2][18] = 2;
        $model->tenantRoles[2][19] = 2;
        $model->permissions[2] = ['content.read'];
        $_SESSION['auth'] = ['id' => 2, 'role_id' => 2, 'role' => 'registered'];
        $service = new RolePermissionService($model);

        self::assertSame('success', $service->authorize(2, 'content.read', 18)['status']);
        $reads = $model->authorizationReads;
        self::assertSame('success', $service->authorize(2, 'content.read', 18)['status']);
        self::assertSame($reads, $model->authorizationReads);
        self::assertSame('success', $service->authorize(2, 'content.read', 19)['status']);
        self::assertGreaterThan($reads, $model->authorizationReads);
        self::assertSame(19, $_SESSION['auth']['tenant_authorization']['tenant_id']);
    }
}
