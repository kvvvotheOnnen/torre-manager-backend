# Backend - Eliminación del módulo Personas externas para oficios

- **Fecha:** 2026-12-03
- **Branch:** `feature/koke/administracion-instalaciones-extra/2026-12-03`
- **Contexto:** El módulo global "Personas externas para oficios" no tenía implementación funcional y su propósito queda cubierto por "Servicios recomendados". Se elimina del catálogo y se limpian referencias históricas en proyectos.

## Cambios realizados

- `ModuloGeneral`: se elimina el caso `PersonasExternasOficios` y sus textos de nombre y descripción.
- Migración `2026_12_03_000001_remove_personas_externas_oficios_from_proyectos`: recorre los proyectos por lotes y elimina el ID de `modulos` y `modulos_deshabilitados`. Es idempotente y no modifica el esquema.
- `DashboardModulosTest`: se ajustan los conteos de módulos de 13 a 12, se quita el ID de la lista esperada y se verifica su ausencia.
- Nuevo `ModuloPersonasExternasOficiosRemovalTest`: valida la limpieza de ambas columnas y la idempotencia de la migración.

## Integridad del cambio

- No existían rutas, controladores, capacidades, tablas, modelos, factories ni seeders asociados al módulo.
- El único estado persistido posible eran IDs en `proyectos.modulos` y `proyectos.modulos_deshabilitados`; las lecturas ya filtraban IDs desconocidos.
- No se modifica `servicios_recomendados` ni sus capacidades.

## Impacto en despliegue a dev

- Un push a `dev` dispara el workflow de staging, que genera un respaldo previo y ejecuta `php artisan migrate --force`.
- La migración correrá una sola vez en la base de staging, sin cambios de esquema ni bloqueos de tablas.
- Es idempotente y procesa por lotes; no afecta producción hasta que el cambio llegue a `main`.
- La rama actual no se despliega hasta que se integre y pushee a `dev`.

## Verificación

- `php artisan test --filter='DashboardModulosTest|SuperadminModulosProyectoTest|ModulosEnforcementTest'`: 16 tests aprobados, 102 aserciones.
- `php artisan test --filter=ModuloPersonasExternasOficiosRemovalTest`: 2 tests aprobados, 3 aserciones.
- Suite completa: 292 de 293 tests aprobados. El único fallo (`AsistenteTest::test_admin_puede_subir_un_pdf_a_su_proyecto`) es preexistente y ajeno a este cambio.
- `vendor/bin/pint --dirty`: sin cambios pendientes.
- Búsqueda final: el ID solo aparece en la migración de limpieza y en la aserción de ausencia del test.

## Pendientes

- Integrar y pushear a `dev` para validar la migración en staging.
- Ejecutar la migración localmente cuando la base de datos esté disponible.
