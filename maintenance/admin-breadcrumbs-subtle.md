# Migas de pan y superficies sutiles

- Alcance: originales de `admin-panel`, migas en sus pantallas administrativas y variantes aditivas; sin actualizar aplicaciones instaladas.
- Skills: `skills/gframe-orchestrator`, `skills/gframe-framework-maintenance`, `skills/gframe-frontend-admin`, `skills/gframe-ui-design-clean` y sus referencias aplicables.
- Contrato confirmado: parcial opcional dentro de `.pagetitle`, etiquetas escapadas, último elemento actual sin enlace; botones outline existentes intactos; las tarjetas de contenido administrativo requieren cabecera real con título antes del cuerpo. Actualizar la skill canónica y la ayuda local, sin publicar una versión ni editar el core instalado del sitio.
- Comprobaciones previstas: renderizado PHP de migas vacías, escapado y enlaces; pruebas del panel; publicación de recursos; revisión visual clara/oscura y móvil en una página temporal.

## Verificación

- PHPUnit: 69 pruebas y 496 aserciones correctas (migas, panel/publicación, usuarios, runtime, campañas, medios y cuenta).
- Lint completo: 546 archivos PHP válidos. Skills: 14 válidas, 80 enlaces locales comprobados. `git diff --check` correcto.
- Chromium: vista de usuarios real y tarjeta de ejemplo en una página temporal, claro/oscuro y anchos de 375/1280 px, sin desbordamiento horizontal. Título largo ajustado; outline anterior transparente; modificador al 5 %, hover de Bootstrap y contorno de foco de teclado comprobados. No se verificaron todas las pantallas con datos de negocio ni todos sus estados.
- Ayuda local: HTTP 200 en `https://localhost/gframe-docs/modulos/admin-panel`; verificadas las secciones de migas, cabeceras obligatorias y botones. `APP_ENV=local` y `DOCS_REPOSITORY` ya seleccionan este repositorio, sin copiar guías ni modificar el paquete instalado.
- Auditoría editorial de la guía: sin errores críticos; advertencias de sintaxis/indentación de ejemplos revisadas manualmente.
- Se conservan los cambios previos en `docs/comandos.md`, `phpunit.xml` y `tests/bootstrap.php`.
