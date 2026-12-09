# Dashboard de conserje - Métricas adicionales

- **Fecha:** 2026-12-08
- **Branch:** `feature/koke/dashboard-metricas/2026-12-08`
- **Repositorio:** `torre-manager-backend`

## Contexto

Se amplió `GET /api/dashboard/metricas` para que el conserje vea solicitudes
de vinculación pendientes, control de acceso y el estado del marketplace.

## Cambios realizados

- Nuevas métricas:
  - `solicitudes_residentes_pendientes` con `residentes.gestionar` y módulo
    `solicitudes_residente`.
  - `control_acceso.visitas_esperadas_hoy` y `control_acceso.accesos_abiertos`
    con `control_acceso.bitacora` y módulo `control_acceso`.
  - `publicaciones_disponibles` con `marketplace.ver` y módulo `marketplace`.
- Nuevo conteo de solicitudes pendientes.
- Nuevo conteo de visitas esperadas para la fecha local del proyecto.
- Nuevo conteo de accesos abiertos (entradas sin salida).
- Nuevo conteo de publicaciones disponibles.
- Serialización y pruebas actualizadas para admin y conserje.

## Decisiones de diseño

- Las visitas esperadas consideran estados `autorizada` y `en_curso`.
- La fecha se calcula con la zona horaria configurada de control de acceso.
- Los accesos abiertos consideran registros de entrada sin salida asociada.
- No se agregaron endpoints ni migraciones.

## Verificación

- `DashboardMetricasTest`: 5 pruebas en verde (47 assertions).
- Suite completa backend: **349 pruebas en verde** (1681 assertions).
- `pint` aplicado sobre los archivos modificados.

## Pendientes

- Rediseño del dashboard de residente.
