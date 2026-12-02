# 2026-12-01 — Gastos comunes: métricas (task 16)

## Contexto

- **Branch:** `feature/koke/metricas-gasto-comun/2026-12-01`
- La task 16 pide dos métricas: unidades totales vs unidades pagadas y dinero
  recaudado por período mensual. Los pagos reales se implementarán en la task
  17.

## Cambios realizados

- Se agregó el estado `Pagada` a `EstadoBoletaGastoComun`.
- Nuevas entidades de dominio:
  - `MetricasGastoComun`
  - `PeriodoMetricaGastoComun`
  - `PuntoRecaudacionGastoComun`
- Nuevo caso de uso `ObtenerMetricasGastoComunUseCase`.
- Repositorio:
  - Lista períodos con boletas.
  - Calcula unidades totales, pagadas, porcentaje, monto recaudado y emitido.
  - Devuelve serie de recaudación de los últimos 6 períodos.
- Endpoint `GET /api/admin/gastos-comunes/metricas?periodo=YYYY-MM`.
- Nueva capacidad `gastos.ver_metricas` mapeada al módulo `gastos_comunes`.
- Tests de métricas: sin períodos, boletas pagadas, selección de período,
  módulo deshabilitado y acceso de residente.

## Decisiones de diseño

- La señal de pago es `boleta.estado = 'pagada'`. La task 17 actualizará ese
  estado al confirmar un pago.
- No se creó una tabla de pagos en esta task.
- Si no hay períodos generados, se muestran las unidades actuales del proyecto
  y métricas en cero.
- La serie de recaudación se limita a los últimos 6 períodos con boletas.

## Verificación

- `php artisan test --filter=GastosComunes`: 19 tests OK.
- `php artisan test`: 243/244. Falla la conocida y ajena
  `AsistenteTest::test_admin_puede_subir_un_pdf_a_su_proyecto` (422).
- `vendor/bin/pint --dirty`: OK.

## Pendientes

- Task 17: marcar boletas como pagadas al confirmar el pago.
- Más gráficos en la sección de métricas.
