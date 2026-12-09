# Dashboard de métricas - Segmento 2: métricas operativas

- **Fecha:** 2026-12-08
- **Branch:** `feature/koke/dashboard-metricas/2026-12-08`
- **Repositorio:** `torre-manager-backend`

## Contexto

Se incorpora el endpoint que alimentará la parte central de los dashboards de
administrador y conserje, reemplazando la grilla redundante de módulos.

## Cambios realizados

- Nuevo `GET /api/dashboard/metricas`.
- Entidades de métricas operativas: gastos comunes, votaciones, unidades y pendientes.
- Caso de uso que compone métricas reutilizando los repositorios de cada módulo.
- Filtro por capacidad y estado del módulo:
  - gastos comunes: `gastos.ver_metricas`;
  - votaciones: `votaciones.ver`;
  - unidades: `residentes.gestionar`;
  - reservas: `reservas.gestionar`;
  - paquetería: `paqueteria.ver`;
  - marketplace: `marketplace.aprobar`.
- Se agregaron conteos de reservas y paquetes pendientes.
- Se agregó resumen de votaciones por estado y total de votos.
- Se agregó resumen de unidades con y sin vínculos activos.
- Superadmin queda explícitamente fuera del endpoint con `403`.
- Pruebas de admin, conserje, módulo deshabilitado, proyecto ajeno y superadmin.

## Decisiones de diseño

- El endpoint devuelve `null` en las secciones no autorizadas o con módulo deshabilitado.
- El acceso al proyecto se valida con `DashboardRepositoryInterface`.
- Las métricas de gastos se obtienen desde el caso/repositorio existente para no duplicar cálculos.
- Las unidades con residentes consideran cualquier vínculo activo en `unidad_usuario`.
- El conserje no recibe gastos ni votaciones porque no posee esas capacidades.

## Verificación

- `DashboardMetricasTest`: 5 pruebas en verde.
- Suites relacionadas (`Paqueteria`, `Reservas`, `Votaciones`): 42 pruebas en verde.
- `pint` aplicado sobre los archivos nuevos/modificados.

## Pendientes

- Segmento 3: resumen backend del dashboard de residente.
