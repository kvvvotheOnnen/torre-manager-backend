# Dashboard de métricas - Gráficos del administrador

- **Fecha:** 2026-12-08
- **Branch:** `feature/koke/dashboard-metricas/2026-12-08`
- **Repositorio:** `torre-manager-backend`

## Contexto

El dashboard central del administrador mostrará gráficos en lugar de tarjetas
numéricas. Para el gráfico de línea de recaudación se necesita exponer la serie
histórica que ya calcula el módulo de gastos comunes.

## Cambios realizados

- Nuevo entity `MetricasRecaudacionDashboard` con período, nombre, monto
  recaudado y unidades pagadas/total.
- `MetricasGastosComunesDashboard` ahora incluye la lista `recaudacion`.
- `ObtenerMetricasOperativasDashboardUseCase` mapea la serie existente de
  `MetricasGastoComun::recaudacion()`.
- `DashboardMetricasController` serializa la serie en
  `GET /api/dashboard/metricas`.
- Pruebas actualizadas para verificar la serie.

No se agregaron endpoints, dependencias ni migraciones.

## Verificación

- `DashboardMetricasTest`: 5 pruebas en verde (36 assertions).
- Suite completa backend: **349 pruebas en verde** (1670 assertions).
- `pint` aplicado sobre los archivos modificados.

## Pendientes

- Rediseño visual del dashboard de residente queda para una tarea posterior.
