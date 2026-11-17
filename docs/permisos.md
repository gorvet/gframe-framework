# Roles, permisos y membresías

![Esquema de identidad, ámbito y resolución de permisos](assets/4.3.1/permisos.svg)

*Diagrama del contrato de autorización: distingue el bypass del superadministrador del flujo ordinario y recuerda que la aplicación debe autorizar cada registro. No representa una pantalla de roles. Esquema de GFrame 4.3.1.*

GFrame guarda la plantilla de cada rol en `roles.permissions_json`. Las aplicaciones globales asignan un rol en `users.role_id`. Las aplicaciones multitenant usan una fila de `tenant_memberships` por pareja usuario–tenant. Esa fila guarda el rol, el estado activo y únicamente las excepciones de ese usuario en ese tenant.

## Alcance real del módulo

Auth registra cuentas y no crea tenants ni membresías. El módulo de permisos de GFrame instala el esquema, sincroniza plantillas, resuelve autorizaciones y permite gestionar membresías existentes. **No incluye una operación genérica que cree un tenant junto con su primera membresía**. Ese es el punto de integración del módulo que crea la entidad de negocio; el ejemplo de abajo muestra cómo implementarlo sin separar ambas escrituras. Tampoco existe un endpoint público de creación de dueños. `UserPermissionService::assignTenantRole()` no comprueba que el ID del tenant exista: el módulo que lo invoca debe comprobar la entidad y aplicar sus reglas de acceso antes de llamar al servicio.

## Elegir el modelo al instalar

| Perfil | Qué instala y quién recibe acceso |
| --- | --- |
| `static` | No instala Auth ni usuarios. |
| `managed` e `intranet` | Instalan Auth y permisos globales, sin tenants. El primer usuario es `superadministrator`; los registros posteriores reciben `registered`. Las capacidades se toman del rol global y sus excepciones en `users`. Una aplicación global corresponde a este modelo de autorización, aunque tenga suscripciones comerciales. |
| `saas` | Instala Auth, la tabla genérica `tenants` y `tenant_memberships`. Conserva el rol global `registered` al registrarse. No crea tenant ni membresía por registrar al usuario: cada módulo de negocio los crea cuando corresponde. Una aplicación de bots puede usar este modelo, con cada bot como tenant en su adaptación. |

Los esquemas base crean solo los roles `superadministrator` y `registered`. Si el proyecto necesita `owner`, `gestor`, `editor` u otros roles, los declara en `config/Permissions.php` antes de instalar o ejecuta `composer gframe:update` después de añadirlos. No se asignan solos a usuarios existentes. En una aplicación global, un administrador asigna el rol global mediante `RolePermissionService::assignRole()` o el flujo administrativo del proyecto. En una multitenant, la creación del tenant asigna su primera membresía; después el dueño gestiona las de sus gestores.

El rol `registered` no trae capacidades de negocio de forma predeterminada: permite identificar a la persona y entrar en rutas protegidas solo por `auth`. Una ruta con `can:...` exige que la plantilla global o la membresía del tenant conceda esa capacidad. `owner` tampoco es un bypass universal: sus capacidades proceden de su plantilla, mientras que `superadministrator` sí tiene bypass. En una aplicación sin tenants no se crea ninguna membresía; si un usuario necesita más acceso se le asigna un rol global o una excepción global.

## Definir plantillas

El proyecto puede declarar `config/Permissions.php`:

```php
return [
    'owner' => [
        'bot' => ['view' => true, 'edit' => true, 'delete' => true],
        'flows' => ['view' => true, 'edit' => true],
    ],
    'gestor' => [
        'bot' => ['view' => true, 'edit' => true, 'delete' => false],
        'flows' => ['view' => true, 'edit' => false],
    ],
];
```

Al instalar y al ejecutar `composer gframe:update`, GFrame crea los roles declarados si faltan, convierte las claves en `bot.view`, `bot.edit`, etcétera, y actualiza el JSON de cada rol. No recorre usuarios ni membresías. Los permisos ausentes del archivo conservan su valor almacenado. Un `true` concede y un `false` deniega. Las excepciones individuales permanecen intactas. La facultad de gestionar membresías `gestor` se comprueba actualmente por el rol `owner` activo en `UserPermissionService`; no la otorga por sí sola una clave de permisos JSON.

## Resolver permisos

### Proteger una ruta

Utiliza nombres de capacidad como `articles.view`, `articles.edit` o `admin.access`. El primer segmento identifica el recurso; el segundo, la operación. Declara la capacidad completa para que no dependa del nombre del controlador:

```php
<?php
use RouteBuilder as Route;

Route::get('articulos', 'articles/ArticlesController@index')
    ->middleware(['auth', 'can:articles.view'])
    ->template('admin')
    ->view('articlesIndex')
    ->registerFinal();
```

`auth` exige una identidad autenticada; `can:*` exige la capacidad efectiva. `admin` comprueba acceso administrativo mediante `admin.access`, con bypass para el superadministrador. Ocultar un enlace o botón en la vista no protege su endpoint: aplica la autorización también a cada acción AJAX y a sus operaciones de modificación.

En modo tenant, `can:*` resuelve el tenant mediante la clave configurada y los parámetros de la petición. Comprueba su membresía activa, salvo para los roles globales configurados a continuación. El controlador y el modelo deben filtrar además los registros por ese mismo tenant: tener permiso de edición en un tenant no autoriza modificar un registro de otro. Consulta [Middleware](middleware.md) para la configuración y los canales.

### Administradores de plataforma

En `config/app.php`, configura `'auth' => ['global_roles' => ['admin']]` para que el rol global `admin`, asignado en `users.role_id`, pueda actuar sin membresía ni selección de tenant. El valor predeterminado es `[]`; cada aplicación declara sus roles de plataforma. Esta lista no crea roles ni concede capacidades. Define sus permisos en `config/Permissions.php` y asigna el rol al usuario por el flujo administrativo.

Cada administrador necesita la capacidad solicitada, por ejemplo `users.view`, y `admin.access` para entrar en rutas que usen el middleware `admin`. Sus excepciones globales en `users.permission_overrides_json` también se aplican. Los roles de membresía `owner` o `gestor` no adquieren alcance global por pertenecer a un tenant.

`RolePermissionService::role()` devuelve `data.global_scope` para identificar este alcance y mantiene `data.bypass` en `false` para los administradores ordinarios. `authorize()` usa sus permisos globales incluso si recibe un tenant explícito; un permiso global denegado no se sustituye por un permiso de membresía. El superadministrador conserva el bypass total y la protección contra borrado o cambio de rol. No amplíes `isSuperadministratorRole` para identificar administradores de plataforma.

El alcance global autoriza acciones; no selecciona un tenant ni modifica las consultas de negocio. Para operar sobre un bot u otro recurso concreto, el controlador debe identificarlo y mantener el filtro correspondiente. Los módulos que exigen un tenant activo conservan esa exigencia.

### Comprobar una capacidad en un servicio

```php
<?php
use GFrame\Auth\RoleModel;
use GFrame\Auth\RolePermissionService;

$access = new RolePermissionService(new RoleModel());
$authorization = $access->authorize($userID, 'articles.edit', $tenantID);
if (($authorization['status'] ?? '') !== 'success') {
    return $authorization;
}
// Ejecuta la operación sobre registros del tenant autorizado.
```

Obtén `$userID` de la identidad autenticada y valida `$tenantID` contra el recurso que vas a operar. Usa `0` como tenant para autorización global. El servicio devuelve `status => success` y datos del rol cuando permite la operación; devuelve `status => unauthorized` y `code => forbidden` si la deniega. También puede devolver un error de consulta. No trates la mera presencia de `data` como autorización.

Para una aplicación global, GFrame combina `roles.permissions_json` con `users.permission_overrides_json`. Para un tenant, combina la plantilla del rol asignado en `tenant_memberships` con `tenant_memberships.permission_overrides_json`. Una excepción `true` concede y una `false` deniega. El superadministrador conserva su bypass.

La membresía debe existir y estar activa. El dueño de un registro no recibe permisos automáticamente por esa sola condición. El proyecto debe crear su membresía cuando corresponda.

`AuthModel::registerAcount()` y la instalación inicial solo crean usuarios y su rol global; nunca crean membresías. El perfil SaaS instala una tabla `tenants` con `tenant_id`, `name`, `slug` y `status`, pero **no** una columna de dueño. GFrame tampoco deduce el dueño de una petición ni crea una membresía de reserva. La aplicación define qué entidad es su tenant y cómo acredita su propiedad.

### Crear un tenant y su primer dueño

En el caso habitual, la ruta exige `auth`. El controlador obtiene el ID de `$_SESSION['auth']['id']`, nunca de un campo `user_id` enviado por el cliente. El servicio de negocio crea el tenant y su membresía `owner` en la **misma transacción y conexión**. Así se comprueba la propiedad inicial: el tenant procede de esa operación autenticada, su ID se obtiene del `INSERT` recién efectuado y solo a ese usuario se le concede `owner`. Si cualquiera de las escrituras falla, se revierte todo.

Este ejemplo usa la tabla `tenants` del perfil SaaS. El proyecto adapta el `INSERT` si su entidad es otra, como `bots` en una aplicación de bots:

```php
use GFrame\Session\SessionRuntime;

// Precondición del controlador: ruta protegida con auth y CSRF según el transporte.
$ownerID = (int)($_SESSION['auth']['id'] ?? 0);
if ($ownerID <= 0) {
    return ['status' => 'unauthorized', 'code' => 'login_required'];
}

$db = DatabaseManager::connection(); // La misma conexión para todas las escrituras.
if (!$db instanceof PDO) {
    return ['status' => 'error', 'code' => 'database_unavailable'];
}
try {
    $db->beginTransaction();
    $role = $db->prepare('SELECT role_id FROM roles WHERE slug = ? LIMIT 1');
    $role->execute(['owner']);
    $ownerRoleID = (int)$role->fetchColumn();
    if ($ownerRoleID <= 0) {
        throw new RuntimeException('Falta el rol owner en config/Permissions.php.');
    }

    $create = $db->prepare('INSERT INTO tenants (name, slug) VALUES (?, ?)');
    $create->execute([$name, $slug]);
    $tenantID = (int)$db->lastInsertId();

    $membership = $db->prepare(
        'INSERT INTO tenant_memberships '
        . '(user_id, tenant_id, role_id, is_active, permission_overrides_json) '
        . 'VALUES (?, ?, ?, 1, ?)'
    );
    $membership->execute([$ownerID, $tenantID, $ownerRoleID, '{}']);

    $db->prepare('UPDATE users SET authorization_version = authorization_version + 1 WHERE user_id = ?')
        ->execute([$ownerID]);
    $version = $db->prepare('SELECT authorization_version FROM users WHERE user_id = ?');
    $version->execute([$ownerID]);
    $authorizationVersion = (int)$version->fetchColumn();
    $db->commit();
} catch (Exception $exception) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('[Tenant creation] ' . $exception->getMessage());
    return ['status' => 'error', 'code' => 'tenant_creation_failed'];
}

// Solo después del commit: necesario para que las sesiones Redis detecten el cambio.
SessionRuntime::registry()?->publishUserAuthorizationVersion($ownerID, $authorizationVersion);
return ['status' => 'success', 'code' => 'tenant_created', 'tenant_id' => $tenantID];
```

El ejemplo es un flujo de aplicación, no un método automático de Auth. El proyecto debe validar `name` y `slug`, controlar duplicados y aplicar sus límites de plan. La publicación posterior al commit no forma parte de la transacción: si falla, el tenant ya existe y hace falta reintentar la sincronización de autorización; no se debe informar que la creación se revirtió. Con sesiones en base de datos, la versión se consulta desde la misma base. Con Redis, se publica mediante el registro de sesiones. Si el proceso que crea el tenant no inició `SessionRuntime` (por ejemplo, un trabajador CLI), debe resolver explícitamente el registro Redis o ejecutar una reconciliación antes de depender de la nueva autorización.

### Vincular un tenant existente

No basta con recibir `tenant_id` y `user_id` por POST: eso permitiría apropiarse de tenants ajenos. Antes de asignar `owner`, el proyecto debe comprobar la propiedad en una fuente independiente de la membresía que va a crear. Por ejemplo, en una aplicación cuya entidad tenant es un bot, esa fuente puede ser `bots.user_id`: consultar `SELECT user_id FROM bots WHERE bot_id = ?` y exigir que coincida con el usuario autenticado. La lectura y la nueva membresía deben quedar en una transacción que impida cambios de dueño concurrentes. Si se usa MySQL, puede bloquearse la fila con `FOR UPDATE`; en SQLite se utiliza la estrategia de escritura/transacción correspondiente. La tabla genérica `tenants` no tiene dueño; para tenants preexistentes sin otra fuente fiable no se puede inferir la propiedad: hace falta una migración auditada o una columna/relación de propiedad del proyecto.

No se debe permitir crear `owner` desde una acción pública de asignación de roles. `UserPermissionService::assignTenantRole()` rechaza ese rol: está reservado al flujo de creación o transferencia de propiedad que implemente el proyecto.

El dueño activo de un tenant puede asignar o reactivar `gestor` y desactivar membresías de gestores. Un gestor puede desactivar su propia membresía para salir del tenant. Ninguna de esas operaciones permite sustituir o desactivar la membresía `owner`; una transferencia de propiedad exige un flujo específico del proyecto. El superadministrador conserva las operaciones administrativas, salvo la sustitución o desactivación accidental del dueño. Los límites de plan y las notificaciones son responsabilidad del módulo de la aplicación.

Los métodos actuales de `UserPermissionService` publican la versión de autorización inmediatamente después de sus escrituras. No los llames dentro de una transacción más amplia que aún podría revertirse, especialmente con sesiones Redis. Si la operación de negocio exige una transacción conjunta, haz las escrituras y el incremento de versión en ella y publica **después** del commit, como en el ejemplo anterior.

```php
$permissions->setOverride($actorID, $userID, 'bot.delete', 'allow', $tenantID);
$permissions->removeOverride($actorID, $userID, 'bot.delete', $tenantID);
$permissions->assignTenantRole($actorID, $userID, $tenantID, $roleID);
$permissions->deactivateTenantMembership($actorID, $userID, $tenantID);
```

Los servicios devuelven arreglos con `status` y `code`; el controlador decide si presenta una vista de error, `swalAlert` o `alertToast`.

## Administrar roles y excepciones

### Una cuenta en dos organizaciones

Considera una cuenta ordinaria con membresías activas en los tenants 10 y 20. El proyecto define `articles.edit`; este ejemplo no presupone un módulo de artículos instalado.

| Ámbito | Plantilla de la membresía | Excepción en ese ámbito | Resultado para `articles.edit` |
| --- | --- | --- | --- |
| Tenant 10 | Concede la capacidad | Ninguna | Permitido, sujeto a autorización del registro |
| Tenant 20 | No concede la capacidad | Ninguna | Denegado |
| Tenant 10 | Concede la capacidad | `deny` individual | Denegado |
| Tenant 10, tras retirar la excepción | Concede la capacidad | Ninguna | Vuelve a regir la plantilla |

Activa coherentemente el tenant que vas a consultar y comprueba la capacidad en ese ámbito. Una excepción global utiliza tenant `0`; una excepción sobre la membresía utiliza su tenant positivo. No traslades excepciones entre ámbitos para simular un cambio de organización.

Las operaciones deben ejecutarse con un actor autorizado. Los servicios actuales exigen superadministrador para `setOverride()` y `removeOverride()`; ser dueño de una organización no basta. La cuenta usada para comprobar la tabla debe ser ordinaria, porque el bypass del superadministrador cambiaría el caso.

Con un driver administrado, la próxima petición comprueba las versiones y recarga permisos cuando corresponde. `assignRole()` tiene otro efecto: revoca las sesiones del usuario. Consulta [Sesión y coste de consultas](#sesión-y-coste-de-consultas) para diseñar el flujo posterior al cambio.

### Operaciones disponibles

Los servicios reciben primero el ID del actor autenticado y verifican su autoridad en el servidor. Las siguientes operaciones globales requieren superadministrador:

```php
<?php
use GFrame\Auth\RoleModel;
use GFrame\Auth\RolePermissionService;
use GFrame\Auth\UserPermissionService;

$model = new RoleModel();
$roles = new RolePermissionService($model);
$permissions = new UserPermissionService($model);

$created = $roles->createRole($actorID, 'Editor', 'editor');
if (($created['status'] ?? '') !== 'success') {
    return $created;
}
$roleID = (int)$created['role_id'];
$granted = $roles->grantPermission($actorID, $roleID, 'articles.edit');
if (($granted['status'] ?? '') !== 'success') {
    return $granted;
}
return $roles->assignRole($actorID, $userID, $roleID);
```

Cada llamada es una operación independiente. Si una posterior falla, las anteriores no se revierten automáticamente; presenta el resultado y permite reintentar sin crear de nuevo un rol existente.

| Método | Efecto |
| --- | --- |
| `grantPermission(actor, role, permission)` | Concede en la plantilla e incrementa su versión |
| `revokePermission(actor, role, permission)` | Guarda una denegación e incrementa su versión |
| `assignRole(actor, user, role)` | Asigna el rol global y revoca las sesiones del usuario |
| `deleteRole(actor, role)` | Elimina un rol que no sea de sistema ni esté en uso |
| `setOverride(actor, user, permission, effect, tenant)` | Añade una excepción `allow` o `deny` |
| `removeOverride(actor, user, permission, tenant)` | Elimina la excepción; vuelve a regir la plantilla |

En las excepciones, omite el tenant o usa `0` para afectar al alcance global. Un tenant positivo aplica la excepción a su membresía. Solo el superadministrador puede modificar estas excepciones mediante los servicios actuales. Una denegación individual no retira el bypass del superadministrador.

La creación inicial reserva el rol `superadministrator`. Los servicios impiden reasignarlo a otra cuenta o retirar ese rol a su titular. Los roles de sistema no se eliminan; tampoco se elimina un rol asignado a usuarios o membresías. Las aplicaciones añaden capacidades y roles propios mediante `config/Permissions.php` o estos servicios, manteniendo las reglas protegidas del framework.

## Sesión y coste de consultas

`TenantContextResolver` comprueba conjuntamente parámetros de ruta, solicitud y tenant activo de sesión. Los IDs presentes deben coincidir; una diferencia o un ID inválido bloquea la autorización. El ámbito multimedia utiliza el mismo resolver y requiere un tenant activo en sesión. `project_id` solo identifica el tenant si es la clave configurada. Para cambiar de tenant, el flujo del proyecto debe validar la membresía y actualizar de forma coherente el tenant activo antes de operar.

El inicio de sesión carga los permisos globales. El primer acceso a un tenant carga su membresía y plantilla. La sesión conserva solo el tenant activo; cambiar de tenant carga la nueva membresía. El middleware `can:*` comprueba el resultado guardado en sesión sin consultar la tabla de permisos en cada operación.

El almacenamiento de sesiones sí se lee en cada petición. El driver de base de datos comprueba en esa misma lectura las versiones del rol global, del rol del tenant activo y del usuario. Un cambio de plantilla, membresía o excepción hace que la siguiente operación recargue los permisos. El driver Redis usa claves de versión equivalentes. No hay una fila de permiso por usuario y acción.

## Estructura

- `roles`: una fila y un JSON por plantilla.
- `users`: rol global y excepciones globales.
- `tenant_memberships`: una fila por usuario y tenant, con rol y excepciones locales.

Las tablas de sesiones administradas son infraestructura de autenticación, no un catálogo de permisos. Las modificaciones SQL directas deben incrementar `roles.security_version` o `users.authorization_version`; los servicios de GFrame lo hacen al modificar esos datos.
