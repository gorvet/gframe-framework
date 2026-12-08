# Panel administrativo

![Estructura del panel con navegación y módulos instalados](assets/4.3.1/panel-administrativo.png)

*Panel nativo de Estudio Nexo con sus entradas de navegación y acceso a la cuenta. El escritorio es el punto de partida; las herramientas de negocio se añaden desde los módulos del proyecto. Captura de GFrame 4.3.1.*

`admin-panel` proporciona la plantilla `admin`, el escritorio `/admin`, la barra superior, el menú lateral y el cambio de tema. Se incluye en los perfiles `managed`, `intranet` y `saas`.

La barra lateral conserva su posición de desplazamiento al recargar o cambiar de página. La posición se guarda en `sessionStorage`, por pestaña y ruta base de la aplicación. Si el navegador bloquea ese almacenamiento, el menú sigue funcionando sin guardar la posición.

### Navegación contextual por módulo

En un panel con muchos destinos, conserva los accesos generales y agrupa las páginas que comparten un módulo. Fuera del módulo, el enlace principal lleva a su vista de entrada. Al pasar el puntero por ese enlace, sus subopciones pueden aparecer en un panel lateral temporal que se mantenga visible al mover el puntero hacia él. Añade un botón separado para abrir las subopciones con teclado o en pantallas táctiles. En el menú móvil, muéstralas debajo del enlace principal.

Al navegar al módulo, muestra sus subopciones desplegadas dentro de la barra lateral. Determina la rama abierta por la vista actual y marca el enlace exacto con `aria-current="page"`. Si el menú se desplaza por separado, comprueba que la vista previa pueda sobresalir de la barra, se ajuste a la altura disponible y se cierre con Escape.

Con el menú expandido, los enlaces principales mantienen una sangría de 10 px que aumenta a 15 px al pasar el ratón, para evitar un desplazamiento excesivo del texto y los iconos.

## Crear una pantalla administrativa

Añade una ruta a `config/routes/routes_web.php`:

```php
Route::get('admin/reportes', 'reportes/ReportController@index')
    ->template('admin')
    ->view('reportIndex')
    ->middleware(['auth', 'can:reports.view'])
    ->registerFinal();
```

Crea el controlador `app/controllers/reportes/ReportController.php` y la vista `app/views/reportes/reportIndex.php`. Por ejemplo:

```php
<div class="col-12">
    <div class="pagetitle"><h1>Reportes</h1></div>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Resultados del reporte</h2></div>
        <div class="card-body pt-3">Contenido del reporte.</div>
    </div>
</div>
```

La plantilla ya contiene header, sidebar y contenedor principal. No los repitas en la vista. Concede `reports.view` a los roles autorizados, según [roles y permisos](permisos.md).

Los recursos específicos se declaran en `reportIndex.meta.php`. La plantilla carga sus propios CSS y JS automáticamente. Consulta [metadatos](meta.md).

## Personalizar el escritorio

Crea `app/controllers/admin-panel/AdminController.php`:

```php
<?php
namespace App\Controllers\AdminPanel;

class AdminController extends \GFrame\Modules\AdminPanel\Controllers\AdminController
{
    public function index(): array
    {
        return ['data' => ['welcome' => 'Bienvenido al panel']];
    }
}
```

Crea `app/views/admin-panel/adminIndex.php` para mostrar esos datos:

```php
<div class="col-12">
    <div class="pagetitle"><h1>Escritorio</h1></div>
    <p><?= htmlspecialchars($data['data']['welcome'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
</div>
```

El arreglo devuelto por la acción llega completo a `$data`; por eso el ejemplo accede a `$data['data']['welcome']`. El nombre explícito de la vista es `adminIndex`. Las personalizaciones tienen prioridad sobre los originales del módulo. Consulta [estructura runtime](modulos-runtime.md).

## Añadir enlaces al menú

Crea un fragmento propio, por ejemplo `app/views/admin-panel/parts/menu-items/reportes.php`:

```php
<?php
$actorID = (int)($_SESSION['auth']['id'] ?? 0);
$access = (new \GFrame\Auth\RolePermissionService(new \GFrame\Auth\RoleModel()))
    ->authorize($actorID, 'reports.view');
if (($access['status'] ?? '') !== 'success') return;
$url = rtrim((string)site_url, '/') . '/admin/reportes';
?>
<li class="nav-item">
    <a class="nav-link" href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>">
        <span>Reportes</span>
    </a>
</li>
```

El panel incluye esos fragmentos en Administración. Para situar un enlace antes de esa sección, declara `$menuSection = 'user';` en el fragmento.

La comprobación del menú solo controla visibilidad; la ruta también debe exigir el permiso. Usa nombres propios para no colisionar con fragmentos publicados por otros módulos.

## Sustituir partes del panel

| Archivo del proyecto | Personalización |
| --- | --- |
| `app/views/admin-panel/parts/menu.php` | Enlaces iniciales, incluido Escritorio. |
| `app/views/admin-panel/parts/brand.php` | Identidad en la cabecera de escritorio y el menú lateral móvil. |
| `app/views/admin-panel/parts/navbar.php` | Identidad y estructura de la barra superior. |
| `app/views/admin-panel/parts/aside.php` | Estructura completa del menú lateral. |
| `app/views/templates/adminTemplate.php` | Envoltura completa del panel. |

Copia el original correspondiente si necesitas partir de su estructura. Sin personalización, se utiliza el del paquete. El [footer](footer.md) se configura por separado.

Los módulos pueden aportar acciones en `parts/header-actions/` y sus recursos en `app/views/templates/meta/admin/`. La campana de Notificaciones aparece solo cuando se instala ese módulo.

### Buscador y accesos rápidos

Para activar el buscador, añade `'admin_panel' => ['navigation_search' => true]` a `config/app.php`. El buscador filtra los enlaces del menú lateral que el servidor ya mostró al usuario.

Para añadir accesos rápidos, crea `app/views/admin-panel/parts/quick-links.php` y devuelve un arreglo de elementos con `label`, `url` e `icon` opcional. Filtra los destinos en el servidor según los permisos y devuelve un arreglo vacío cuando no haya enlaces autorizados. Cada destino conserva su propio control de acceso.

### Logotipos del panel

El parcial nativo muestra el nombre del sitio. Para usar dos logotipos, crea `app/views/admin-panel/parts/brand.php` con las rutas de las imágenes de tu proyecto:

```php
<?php $name = htmlspecialchars((string)site_name, ENT_QUOTES, 'UTF-8'); ?>
<img class="admin-brand-light" src="<?= htmlspecialchars(site_url . 'public/img/logo-claro.svg', ENT_QUOTES, 'UTF-8') ?>" alt="<?= $name ?>">
<img class="admin-brand-dark" src="<?= htmlspecialchars(site_url . 'public/img/logo-oscuro.svg', ENT_QUOTES, 'UTF-8') ?>" alt="<?= $name ?>">
```

La hoja de estilos del panel selecciona la imagen según `data-bs-theme`. Para usar el mismo logotipo en ambos temas, deja una sola imagen sin las clases de tema. El enlace al inicio pertenece a los parciales que incluyen `brand.php`.

## Estilos y botones

### Migas de pan en el título

Dentro de `.pagetitle`, incluye el parcial antes del título. La jerarquía se declara explícitamente con etiquetas y enlaces; no se calcula a partir de la URL.

```php
<div class="pagetitle">
    <?php
    $base = rtrim((string)site_url, '/');
    $breadcrumbs = [
        ['label' => 'Escritorio', 'url' => $base . '/admin'],
        ['label' => 'Reservas', 'url' => $base . '/admin/reservas'],
        ['label' => 'Detalle de reserva'],
    ];
    include \GFrame\Modules\ModuleRuntime::file('views', 'admin-panel/parts/breadcrumbs.php', 'admin-panel');
    ?>
    <div class="d-flex align-items-center flex-wrap">
        <h1>Detalle de reserva</h1>
    </div>
</div>
```

El último elemento se muestra como pantalla actual, sin enlace y con `aria-current="page"`. Una lista vacía no produce navegación. Las etiquetas se imprimen como texto escapado y solo se admiten enlaces HTTP, HTTPS o relativos sin caracteres de control. Usa destinos que el usuario pueda visitar. El parcial puede personalizarse en `app/views/admin-panel/parts/breadcrumbs.php`, conservando su contrato accesible.

Para mostrar un icono, añade `'icon' => 'gicon-house'` al elemento correspondiente. El icono es decorativo y `label` sigue identificando el destino para lectores de pantalla.

Junto al título van las acciones principales y secundarias de la vista, como crear o exportar. El regreso se resuelve con las migas de pan o la barra lateral.

### Tarjetas con cabecera obligatoria

Las tarjetas de contenido administrativo, incluidos formularios, filtros, listados y estados vacíos, deben usar una cabecera real. El título va en `.card-header`, antes de `.card-body`. Las miniaturas de medios son elementos de selección y conservan su composición propia.

```html
<div class="card mb-4">
    <div class="card-header">
        <h2 class="card-title">Capturas de pago</h2>
    </div>
    <div class="card-body">
        <p class="mb-0">Sin capturas adjuntas.</p>
    </div>
</div>
```

El panel aplica un fondo primario extremadamente tenue a la cabecera en claro y oscuro. Al adaptar una vista anterior, mueve su título desde el cuerpo a la cabecera; no dupliques el título ni simules esa estructura con CSS. Los encabezados de subsecciones permanecen dentro del contenido. Las clases explícitas de estado o fondo conservan su prioridad.

### Edición con panel de publicación

Organiza el formulario con el contenido principal en una columna ancha y un panel a la derecha para Guardar, Vista previa, el estado de publicación y la portada, cuando corresponda. En móvil, coloca el panel después del contenido principal. Ambos lados pertenecen al mismo formulario y la vista previa conserva los cambios pendientes de guardar.

### Botones outline con fondo tenue

Añade `btn-outline-subtle` junto a la variante outline que necesites:

```html
<button type="button" class="btn btn-outline-primary btn-outline-subtle">Confirmar reserva</button>
<button type="button" class="btn btn-outline-danger btn-outline-subtle">Cancelar reserva</button>
```

El modificador aplica el color del botón con un 5 % de opacidad sobre la superficie existente. Se distribuye en `public/css/bootstrap-buttons-compat.css`, ya cargado por la plantilla administrativa. Conserva el borde y los estados hover, activo y deshabilitado de Bootstrap, con un contorno visible para el foco de teclado. Los botones que no incluyen el modificador conservan su aspecto.

Personaliza colores, tipografía, bordes y sombras en `public/css/variables.css`. Registra el CSS administrativo propio después de los recursos compartidos. No edites los originales dentro de Composer.

Si el diseño une la cabecera y el cuerpo en una sola superficie en modo claro, conserva esa misma relación en modo oscuro. Reutiliza las variables de superficie y de texto para los títulos, iconos, bordes, botones outline y textos de ejemplo en los campos. Comprueba también los estados de interacción y conserva los colores semánticos de las cabeceras de estado.

Los botones de acciones de listados usan:

```html
<button type="button" class="btn btn-outline-secondary btn-list-actions btn-sm">
    Acciones
</button>
```

Para un disparador compacto de tres puntos, añade `btn-list-actions-icon` al botón, incluye un icono decorativo y asigna una etiqueta accesible, como `aria-label="Acciones del registro"`. Activa el desplegable con `data-bs-toggle="dropdown"` y usa `dropdown-menu dropdown-menu-end list-actions-menu` para que los textos largos puedan ocupar varias líneas. En tablas desplazables, comprueba la apertura cerca del borde y, si se recorta, usa `data-bs-config='{"popperConfig":{"strategy":"fixed"}}'` en el botón.

Añade `dropdown-toggle` y los atributos de Bootstrap cuando abran un desplegable. En formularios, coloca Cancelar antes de la acción principal y alinea las acciones a la derecha. Los botones de SweetAlert están centrados.

## Persistencia del tema y del menú

El panel conserva estas preferencias en `localStorage`, dentro del navegador y del origen del sitio. No se guardan en la sesión PHP ni se sincronizan entre dispositivos.

| Preferencia | Clave | Valores | Aplicación |
| --- | --- | --- | --- |
| Tema | `gf-theme` | `light` o `dark` | Atributo `data-bs-theme` de `<html>` |
| Barra lateral de escritorio | `gf-sidebar` | `collapsed` o `expanded` | Atributo `data-gf-sidebar` de `<html>` |

`public/js/modules/admin-panel/preload.js`, declarado en `hjs` de `admin.meta.php`, restaura ambos atributos desde el header antes de que se dibuje la página. Después, `admin.js` atiende los controles y guarda sus cambios. El tema sigue la preferencia del sistema cuando no hay una elección explícita; los cambios se sincronizan entre pestañas del mismo sitio mediante el evento `storage`.

Después de cargar `admin.js`:

```js
GFTheme.get();               // 'light' o 'dark'
GFTheme.set('dark');         // Aplica y guarda.
GFTheme.set('light', false); // Aplica solo en esta página.
GFTheme.resetToSystem();     // Vuelve a seguir al sistema.
```

El menú de escritorio guarda su estado en `gf-sidebar`. En móvil abre temporalmente desde la izquierda, con fondo de bloqueo y control de cierre; no reutiliza el estado colapsado de escritorio.

Si el navegador impide usar `localStorage`, el panel mantiene sus controles en la página actual, pero no puede conservar la elección para la siguiente carga. El preload aplica el tema del sistema y deja la barra de escritorio desplegada cuando no hay preferencias válidas.

Para consultar los tokens y componentes, abre `public/css/colores.html` por HTTP desde el proyecto. El visor permite buscar y copiar valores, pero no modifica el CSS.


## Composición real del template

La plantilla administrativa no es una página completa duplicada en cada módulo. Su estructura runtime es:

```text
adminTemplate.php
├── <aside id="sidebar">
│   └── admin-panel/parts/aside.php
│       ├── admin-panel/parts/menu.php
│       └── app/views/admin-panel/parts/menu-items/*.php
└── <main id="main">
    ├── admin-panel/parts/navbar.php
    └── $content
```

Las piezas se resuelven mediante `ModuleRuntime::file()`: una personalización en `app/views/admin-panel/...` tiene prioridad y, si no existe, se utiliza el original del módulo. Sustituir una pieza significa reemplazar ese archivo completo; no existe mezcla automática entre bloques del original y la copia del proyecto.

El template ya incluye un único `<main>`, el contenedor de navegación y `#toastBox`. Las vistas administrativas deben entregar solo el contenido de la pantalla y no volver a crear esos elementos.

## Recursos de la plantilla

`admin.meta.php` carga la base visual del panel en este orden conceptual:

```text
Bootstrap
-> SweetAlert2
-> variables.css
-> compatibilidad de botones
-> common.css
-> puente SweetAlert2
-> GFrame Icons
-> Alerts
-> admin.css
-> JavaScript del panel
```

El preload del panel se carga en cabecera; jQuery, Bootstrap, SweetAlert2, Alerts y `admin.js` se cargan al final. Los módulos pueden aportar recursos adicionales mediante `app/views/templates/meta/admin/*.meta.php`.

No duplique esas dependencias en cada pantalla. Declare en la meta de la vista únicamente lo que esa pantalla necesita.

## Contrato de extensiones del menú

El panel descubre fragmentos PHP en:

```text
app/views/admin-panel/parts/menu-items/*.php
```

Cada fragmento se renderiza de forma aislada y su resultado se agrega al menú. Por defecto se coloca en la sección de administración. Para colocarlo antes de esa sección, el fragmento puede establecer `$menuSection = 'user';`.

Los únicos grupos interpretados actualmente son `user` y `admin`. Cualquier otro valor termina en administración.

El fragmento debe decidir si imprime o no su enlace según la autorización del usuario. Aun así, esa comprobación es solo de presentación: la ruta correspondiente debe conservar `auth`, `can:*` u otros middleware necesarios.

Evite efectos secundarios dentro de un fragmento de menú. Su trabajo es decidir visibilidad y producir marcado de navegación; no debe modificar datos ni ejecutar procesos de negocio.

## Sidebar de escritorio y drawer móvil

En escritorio, el botón de colapso cambia `data-gf-sidebar` entre `expanded` y `collapsed`. La preferencia se guarda en `localStorage` bajo `gf-sidebar` y se sincroniza entre pestañas mediante el evento `storage`. El botón actualiza `aria-expanded`, `aria-label` e icono según el estado.

Por debajo de 991.98 px el sidebar funciona como drawer. Al abrirlo se agrega un overlay, se bloquea el scroll del body, se conserva el elemento que tenía el foco y el foco pasa a un control del drawer. Tab y Shift+Tab permanecen dentro del menú, Escape lo cierra y al cerrar se devuelve el foco al control anterior.

Al volver a escritorio, un drawer abierto se cierra automáticamente. El estado móvil no sobrescribe la preferencia de colapso del escritorio.

## Contrato del tema

`GFTheme` es la API pública del controlador visual del panel:

| Método | Efecto |
| --- | --- |
| `GFTheme.get()` | Devuelve el tema aplicado |
| `GFTheme.set('light'|'dark')` | Aplica y persiste |
| `GFTheme.set(theme, false)` | Aplica sin persistir |
| `GFTheme.resetToSystem()` | Elimina la preferencia y vuelve al sistema |

La preferencia persistida vive en `gf-theme`. Sin preferencia explícita, el panel sigue `prefers-color-scheme`. Los cambios persistidos se sincronizan entre pestañas.

El tema se expresa mediante `data-bs-theme` y `color-scheme` en el elemento raíz. Los módulos deben integrarse con ese contrato en lugar de crear otro selector de tema.

## Crear una sección administrativa completa

Para una capacidad nueva del proyecto, el recorrido recomendado es:

```text
permiso
-> ruta protegida
-> controlador
-> vista
-> meta de vista
-> fragmento de menú
```

Ejemplo de archivos:

```text
config/Permissions.php
config/routes/routes_web.php
app/controllers/reportes/ReportController.php
app/views/reportes/reportIndex.php
app/views/reportes/reportIndex.meta.php
app/views/admin-panel/parts/menu-items/reportes.php
public/css/app/reportes/report-index.css
public/js/app/reportes/report-index.js
```

El enlace del sidebar es el último paso, no el mecanismo de seguridad. Pruebe también que un usuario sin permiso reciba el rechazo correcto aunque conozca directamente la URL.
