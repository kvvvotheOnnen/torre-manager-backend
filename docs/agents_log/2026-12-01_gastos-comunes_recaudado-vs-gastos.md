# 2026-12-01 — Gastos comunes: métrica recaudado vs gastos hechos

## Contexto

- **Branch:** `feature/koke/gastos-comunes-recaudado-vs-gastos/2026-12-01`
- Se pidió una nueva métrica en el módulo de gasto común de administrador:
  “gasto común recaudado versus gastos hechos”.
- Los “gastos hechos” corresponden al gasto ordinario del período seleccionado
  (`gastos_comunes_periodos.total_gastos_ordinarios`). Por defecto se selecciona
  el último período generado, por lo que coincide con la última boleta.
- El “recaudado” es el monto recaudado actual (suma de `total_a_pagar` de las
  boletas pagadas).

## Cambios realizados

- `src/Features/GastosComunes/Domain/Entities/MetricasGastoComun.php`
  - Nuevo campo `montoGastosOrdinarios` y su getter.
- `src/Features/GastosComunes/Data/Repositories/GastosComunesRepository.php`
  - `datosMetricasPeriodo()` lee `total_gastos_ordinarios` del período
    seleccionado y lo incluye en el resultado; sin período devuelve 0.
  - `obtenerMetricas()` propaga el nuevo dato a la entidad.
- `app/Http/Controllers/Api/GastosComunesAdminController.php`
  - `serializarMetricas()` expone `monto_gastos_ordinarios`.
- `tests/Feature/GastosComunesMetricasTest.php`
  - Aserciones del nuevo campo y caso de cambio de período seleccionado.

## Decisiones de diseño

- El gasto ordinario sigue al período seleccionado para mantener coherencia con
  el selector y la serie de recaudación.
- No se requiere migración: el dato ya existía en la tabla de períodos.
- No se modifica el cálculo de recaudación existente.

## Verificación

- `php artisan test --filter=GastosComunes`: 27/27 tests OK.
- `php artisan test --filter=GastosComunesMetricas`: 6/6 tests OK.

## Pendientes

- Push manual de la rama.
