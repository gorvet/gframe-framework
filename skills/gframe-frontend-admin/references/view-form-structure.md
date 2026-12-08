# Admin View and Form Structure

## Names for New Components

For new GFrame-owned HTML IDs/classes, use kebab-case with a meaningful component prefix, for example `article-form`, `article-content` and `article-list-mount`. Preserve existing selectors such as `userModal`, dynamic ID formats and third-party classes. This convention applies to new components, not a bulk migration of working markup.

Keep data attributes kebab-case (`data-user-id`) and map them explicitly to request keys (`user_id`) and code variables (`userID`). Native field names and array suffixes are the endpoint contract; do not derive them automatically from the DOM id. Labels, aria references, JS selectors and CSS must point to the same actual id. IDs must be unique in the rendered document, including repeated/dynamic fragments; a static source inventory cannot prove that uniqueness.

Before any existing rename, check template/JS/CSS references, external callers, named PHP arguments and inherited signatures as applicable. If changing a public name is outside the requested task, preserve it. See the matching-package shared naming reference for PHP/JS/SQL conventions.

## Basic Screen Structure

View, section, modal and card titles never end with a full stop. Apply this to literal headings, title variables and server-rendered title attributes. Preserve question/exclamation marks and punctuation within the title; explanatory paragraphs and body messages retain normal sentence punctuation. Check dynamic title producers as well as visible heading markup.

Native Auth labels inherit common.css size, weight and color; do not add a login-specific label override. Auth cards with the native colored header have no exterior border. The Auth home link reads “Ir al inicio” and uses primary/primary-hover; this wording change does not apply to error actions. Auth/error shells include their compact footer in the viewport height and allow scrolling for short viewports or expanded content. Keep project branding/backgrounds separate and do not style browser password-manager popups as application DOM.

Typical admin screens keep this order:

1. page title and top actions
2. filters or form controls
3. main content mount
4. modals for secondary edit flows when needed

Keep hierarchy readable and avoid deeply nested wrappers.

### Migas de pan y tarjetas

Las migas de pan son opcionales y van al inicio de `.pagetitle`, antes del título y sus acciones. Usa el parcial `admin-panel/parts/breadcrumbs.php` mediante `ModuleRuntime::file('views', ..., 'admin-panel')`, con `$breadcrumbs` como lista de `['label' => ..., 'url' => ...]`. El último elemento representa la pantalla actual y no lleva enlace. Define la jerarquía explícitamente; no la deduzcas de segmentos de URL ni añadas destinos sin permiso. El parcial escapa etiquetas y enlaces. Consulta `docs/panel-administrativo.md` para el ejemplo completo.

Junto al título de la vista coloca únicamente sus acciones principales y secundarias, como crear o exportar. Resuelve el regreso mediante las migas de pan o la navegación lateral. Cuando el bloque tenga acciones, conserva su orden y deja que se reorganicen en pantallas estrechas.

Las tarjetas de contenido de administración deben tener un `.card-header` como hijo directo de `.card`, con el título semántico `h2.card-title` dentro; después va `.card-body`. Este contrato también se aplica a filtros, formularios, listados y estados vacíos. No coloques el título de la tarjeta dentro de `.card-body` ni simules una cabecera coloreando un `h2` del cuerpo. Las subsecciones del contenido conservan sus propios encabezados. Las miniaturas de medios son elementos de selección, no paneles de contenido.

El módulo administrativo aporta el fondo tenue de `.card-header` usando la paleta existente, para claro y oscuro. Conserva los colores explícitos de estado. Para botones outline con fondo tenue, añade el modificador opcional `.btn-outline-subtle` a `.btn.btn-outline-primary` u otra variante outline; no reemplaces las variantes Bootstrap existentes ni sus estados interactivos.

Usa la variante secundaria con relleno para las acciones secundarias sobre una alerta. En cambio, los controles de filtrado usan las variantes outline primaria y secundaria indicadas en [Filtros y paginación](list-filter-pagination.md). Para acciones compactas de consulta en la cabecera de una tarjeta, como «Ver datos», usa un botón pequeño tipo pill. Las acciones de cada fila conservan el patrón contextual del listado.

Supporting text is optional: add a subtitle only when it provides useful information, never merely to fill the title area. For Notifications, summaries open the server-rendered detail modal through the protected AJAX endpoint; keep read-state changes CSRF-protected and row padding inside the highlighted background.

## Mandatory reference and acceptance gate

Before changing an admin screen, compare its markup with an approved screen of the same type. In the framework repository, the approved list reference is `resources/modules/notification-campaigns/application/app/views/notification-campaigns/index.php` and `_list.php`; in applications, use the corresponding runtime views, project overrides or the user's explicit reference. Do not use an unfinished screen as a design reference or create another title, spacing, card or pagination convention. Keep these conventions in this skill, not duplicated in `AGENTS.md`.

When the user requests original files from Bebots, Dane or Base Confías, copy the specified originals rather than reinterpreting them. Apply only the explicitly agreed exceptions.

Use the common admin template and CSS without local heading size, weight or margin overrides. Keep New/Add beside the title, supporting text below it, and consecutive cards separated with the existing spacing (for example `mb-4`). Do not remove list padding with `p-0` by default. Keep standard admin form actions right-aligned, with Cancel before the primary action. A dedicated template or wizard can use its approved alignment. Creation and editing share the applicable form structure.

Before delivery, compare title/subtitle/actions, card spacing and padding, footer, assets and button order with the approved reference. Check empty, single-page and multi-page lists, including filtered AJAX replacement. Check responsive layout and themes when affected. Report unverified checks rather than claiming completion. The agent owns this verification; do not require the user to repeat these conventions for each screen.

The admin `.pagetitle` headings are inline-block. Put supporting text in `span.d-block` below the heading, inside the same title wrapper; use the existing title-and-adjacent-action structure. Campaign creation and editing share delivery controls. Group content separately from delivery, keep date and frequency on the same responsive row, and put channels last among the delivery fields, before preview/test and final actions. Use distinct emphasis for preview/test controls versus Cancel and the primary action. Notification header dropdowns are module-owned; admin header actions must not inherit the public mobile navigation drawer's static dropdown or full-height list rules.

### Edición con panel lateral de publicación

Usa este patrón cuando editar contenido y preparar su publicación son tareas de la misma vista. Coloca el contenido principal en una columna amplia y las tarjetas de acciones, estado de publicación y portada en una columna derecha. La proporción 8/4 de Bootstrap sirve como punto de partida. En pantallas estrechas, muestra primero el contenido y luego el panel, con el mismo orden de lectura y de foco.

Usa un solo formulario para las dos columnas. Guardar envía el contenido y sus opciones de publicación. Vista previa muestra los valores actuales sin guardar. Mantén las acciones de publicación en el panel y el regreso en las migas de pan o en la navegación lateral. Usa `h2.card-title` en las tarjetas de ambas columnas, incluso cuando el grupo tenga un encabezado de sección. Comprueba su tamaño, peso, icono y espaciado frente a una tarjeta aprobada del mismo tipo.

## Layout Preference

Prefer this order for layout decisions:

1. Bootstrap `container` or `container-fluid`
2. Bootstrap `row` and `col-*`
3. Flexbox for custom alignment or distribution
4. CSS Grid only as a last resort

Do not jump straight to `display: grid` for screens that Bootstrap columns or flexbox can solve cleanly.

## Semantic Structure

Use `section` for independently identifiable groups of content or component examples. Give each group a heading or accessible name and keep the project's section spacing. Inside card and modal bodies, repeated items and other small fragments, use `div`, `row`, and `col-*` for layout.

## Form Structure

Use standard Bootstrap form markup with clear labels. For related groups within one form, use `fieldset` and `legend`. A bordered fieldset can place the legend in the border, with its own internal spacing and the same surface as the card.

If HTML5 validation is active:

- add `class="needs-validation"`
- add `novalidate`
- keep stable `id` values on inputs if `validationFeedback()` maps messages by field id

When custom validation messages are used, keep a predictable target such as `.validation_<fieldId>`.

## Field Names and Selectors

Follow the shared [code and payload naming rules](../../gframe-core-architecture/references/naming-conventions.md). An HTML `id`, a submitted `name` and a PHP variable serve different consumers; they do not need identical spelling.

- Preserve existing DOM IDs and selector conventions, including `userRoleForm`, `managedUserRole`, `user-admin-tokens` and `all_items_pagination`. No universal DOM renaming is authorized by this guide.
- For a new field, choose an ID consistent with its component, keep it unique in the rendered page and match the label's `for`. Repeated rows should use classes and `data-*` rather than duplicate IDs.
- Use the endpoint's existing `name` contract; new business payload keys use snake_case, such as `role_id`. Preserve technical CSRF names.
- Use HTML `data-*` attributes such as `data-user-id`; match their existing JS lookup, such as `.data('user-id')`. Changing an ID also affects labels, validation targets, CSS, JS, ARIA references and tests.
- Do not rename a field, route key or selector merely to match `$userID`. Trace its producer and consumer first; see the [user-admin recipe](user-admin-ajax-recipe.md).

## Token and AJAX Bridge

Do not hand-build CSRF inputs in every form.

The normal pattern is:

- form contains business fields
- global `#tokens` form contains CSRF fields
- JS combines token data plus form serialization before sending AJAX

An existing local bridge is an exception to preserve, not a pattern to add to every new form. User-admin already supplies and serializes `#user-admin-tokens`.

## Partial Mount Pattern

For list-driven screens, keep a dedicated mount container such as:

```php
<div id="all_items">
  <?= $response['html'] ?? '' ?>
</div>
```

The backend owns the contents of that mount.

## Modal Pattern

For lightweight edits:

- keep add form on page when it improves speed
- keep edit form in Bootstrap modal when it prevents page navigation

Reuse server-rendered list HTML after the modal action succeeds.
