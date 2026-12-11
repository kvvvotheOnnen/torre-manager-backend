# 2026-12-11 - Dashboard: recaudación de instalaciones extra (Backend)

- **Branch:** `feature/koke/recaudacion-instalaciones/2026-12-11` (desde `dev`).

## Contexto
Un pago de reserva de instalación extra no se reflejaba en la cifra «Recaudado» del dashboard de administrador.
- El pago estaba correctamente aprobado en `reservas_pagos`.
- «Recaudado» suma solo las boletas de gasto común pagadas del periodo, por diseño, y ninguna métrica leía los pagos de reservas.
- Decisión del usuario: mostrar una tarjeta aparte, sin mezclar con gasto común.

## Cambios
- **Capacidad `reservas.ver_recaudacion`:** solo administrador, en `config/capacidades.php`; mapeada a `instalaciones_extra` en `config/modulos.php`. Se separa de `reservas.gestionar` porque el conserje también tiene esa capacidad y aquí se exponen montos.
- **`ReservasRepositoryInterface::resumenRecaudacionMesEnCurso()`** y su implementación:
  - suman `monto` y cuentan los pagos `aprobado` con `pagado_en` dentro del mes calendario en curso en `reportes.zona`;
  - el rango sale de `PeriodoPagos::mesCalendario()` y se convierte a UTC;
  - devuelven la nueva entidad `ResumenRecaudacionReservas`.
- **`ObtenerMetricasOperativasDashboardUseCase`:** agrega `MetricasRecaudacionReservasDashboard` cuando el usuario tiene la capacidad y el módulo está habilitado.
- **`DashboardMetricasController`:** serializa `recaudacion_reservas: {periodo, periodo_nombre, monto_recaudado, pagos}`, o `null`.

## Decisiones
- La zona horaria se resuelve en la capa de datos, igual que en reportes. El dominio no lee configuración.
- Se cuenta por `pagado_en` y no por la fecha de la reserva: es dinero efectivamente recibido en el mes.
- El nuevo parámetro de `MetricasOperativasDashboard` es opcional, así que los constructores existentes no cambian.

## Verificación
`DashboardMetricasTest` (7 tests):
- montos y cantidad del mes, excluyendo pagos rechazados, iniciados, de otro proyecto y de otro mes, con los bordes de mes en hora de Chile;
- sin pagos, la métrica es 0;
- el conserje recibe `null`;
- con el módulo deshabilitado, `null`.

Resultados:
- suite completa: 518 tests pasan;
- Pint sin observaciones.

## Pendientes
- Verificar en dev, después del deploy, que el proyecto 9 muestre $30.000 y 1 pago en diciembre.
