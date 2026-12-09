# Dashboard de métricas - Segmento 3: resumen del residente

- **Fecha:** 2026-12-08
- **Branch:** `feature/koke/dashboard-metricas/2026-12-08`
- **Repositorio:** `torre-manager-backend`

## Contexto

Se incorpora el resumen que alimentará la parte central del dashboard de
residente: deudas, próximo gasto común, últimas noticias y votaciones.

## Cambios realizados

- Nuevo `GET /api/dashboard/residente`.
- Entidades de resumen: deuda, próximo gasto, noticia y votación.
- Cálculo del próximo gasto común desde la última boleta pendiente.
- Se agregó `fecha_generacion` a la boleta, tomada de `periodo.generado_at`
  con respaldo en `created_at`.
- Se expone `fecha_generacion` también en el listado de boletas del residente.
- Últimas 5 noticias publicadas y visibles para el usuario.
- Votaciones activas + cerradas de los últimos 7 días, máximo 5:
  - `vigente` con más de 3 días;
  - `por_caducar` con 3 días o menos;
  - `finalizada` para votaciones cerradas.
- Filtro por capacidad y estado del módulo para gastos, noticias y votaciones.
- Superadmin queda explícitamente fuera con `403`.
- Pruebas de resumen completo, módulos deshabilitados, proyecto ajeno y superadmin.

## Decisiones de diseño

- La boleta activa se interpreta como la última boleta pendiente del residente.
- Si no hay boletas pendientes, `proximo_gasto_comun` se devuelve como `null`.
- Las noticias se obtienen con la visibilidad ya resuelta por el repositorio de comunicados.
- El semáforo se calcula en backend para mantener la regla fuera del cliente.
- Las votaciones programadas no se incluyen en el resumen del residente.

## Verificación

- `DashboardResidenteTest`: 4 pruebas en verde.
- `pint` aplicado sobre los archivos nuevos/modificados.

## Pendientes

- Segmento 4: capa de datos y blocs del frontend.
