# 2026-12-10 — Reservas: historial del quincho en PDF (backend)

- **Branch:** `feature/koke/historial-quincho/2026-12-10`, creada desde `feature/koke/historial-paqueteria/2026-12-10`.

## Contexto

Se replica para las reservas de espacios comunes (módulo `instalaciones_extra`) el historial en PDF de paquetería:
- PDF diario y mensual automáticos.
- Recuperación de días o meses ya terminados.
- Vista previa en PDF de hoy, que no se guarda.

Acceso: administrador y conserje.

## Cambios

- **Capacidad `reservas.ver_historial`:**
  - Se asigna a administrador y conserje.
  - Se mapea al módulo `instalaciones_extra`.
  - Se expone como acción `historial` en las funciones `reservas_solicitar` y `reservas_gestionar`.
- **Dominio:**
  - Entidades `MovimientoReserva`, `ReporteHistorialQuincho` y `HistorialQuinchoGuardado`. La ruta del PDF es `reportes/{proyecto}/quincho/{tipo}/{clave}.pdf`.
  - Contratos `ConsultaMovimientosReservasInterface` y `GeneradorPdfHistorialQuinchoInterface`.
  - Casos de uso: consultar, guardar, recuperar, listar, descargar y vista previa.
- **Datos:**
  - `ConsultaMovimientosReservas` reúne:
    - solicitudes (`reservas.created_at`);
    - aprobaciones y rechazos (`decidido_en`, con el motivo del rechazo);
    - pagos aprobados (`reservas_pagos.pagado_en`, con el monto);
    - bloqueos (`created_at`);
    - desbloqueos (`desbloqueado_en`).
  - `HistorialQuinchoPdfDompdf` arma el PDF con:
    - tarjetas por tipo de movimiento y el monto pagado;
    - una tabla con espacio y día reservado;
    - una nota de que no se incluyen cancelaciones ni expiraciones.
- **HTTP:** `HistorialQuinchoController`, bajo `admin/reservas/historial-pdf`. Tiene las mismas rutas que el historial de paquetería.
- **Comando programado:** `reportes:generar-historial-quincho`, a las 00:40 America/Santiago. Omite los proyectos con `instalaciones_extra` deshabilitado.

## Decisiones de diseño

- Por decisión del usuario, solo se incluyen los movimientos que tienen fecha propia. Las cancelaciones y las expiraciones por falta de pago no guardan su hora, así que no aparecen. No se hizo migración.
- La decisión de una reserva que luego se canceló o expiró se informa como aprobación, salvo que tenga un motivo de rechazo.
- El reporte cubre todos los espacios reservables del proyecto, no solo el quincho.

## Verificación

- `php artisan test --filter=HistorialQuincho`: 9 tests OK.
- Suite completa: 485 tests OK.
- Pint aplicado a los archivos modificados.

## Pendientes

- Hay duplicación de código con el historial de paquetería. Si aparece un tercer historial, conviene extraer una base común.
- Frontend: la sección «Reportes PDF» en Reservas.
