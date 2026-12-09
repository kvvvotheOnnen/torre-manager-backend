# 2026-12-09 — Reservas: bloqueo de días por administrador (backend)

- **Fecha:** 2026-12-09
- **Rama:** `feature/koke/reservas-bloqueo-dias/2026-12-09`
- **Módulo:** Reservas de espacios comunes

## Contexto

Se agregó la posibilidad de que el administrador bloquee y desbloquee días
para reservar una instalación específica. El bloqueo exige un motivo, que se
conserva en el historial, pero el residente solo ve el día como no disponible.

## Base de datos

- Nueva tabla `reservas_bloqueos` con proyecto, instalación, fecha, motivo,
  estado activo, usuario que bloquea, usuario/fecha de desbloqueo y timestamps.
- Índice único parcial para impedir dos bloqueos activos del mismo espacio y
  fecha.

## Dominio y casos de uso

- Entidad `BloqueoReserva`.
- Nuevo `EstadoDia::Bloqueado`.
- `DiaCalendario` incluye el bloqueo opcional.
- Casos de uso: bloquear día, desbloquear día y listar bloqueos.
- `CrearReservaUseCase` y `AprobarReservaUseCase` rechazan días bloqueados.
- `ObtenerCalendarioEspacioUseCase` marca el día como bloqueado y solo entrega
  el detalle del bloqueo a gestores.

## API y permisos

- `GET /api/reservas/bloqueos`
- `POST /api/reservas/bloqueos`
- `POST /api/reservas/bloqueos/{id}/desbloquear`
- Nueva capacidad `reservas.bloquear`, exclusiva de administrador.
- Acción `bloquear_dias` en las funciones de reservas.

## Consecuencias de permisos

- El conserje ahora también tiene `reservas.bloquear`: puede bloquear,
  desbloquear y ver el historial de bloqueos.
- No se le agregó `reservas.configurar_precio`; la edición del precio de
  referencia sigue siendo exclusiva de administrador.

## Verificación

- `php artisan test --filter=ReservasBloqueos`: 5 pruebas aprobadas.
- `php artisan test --filter=ReservasPagos`: 6 pruebas aprobadas.
- `php artisan test --filter=Reservas`: 25 pruebas aprobadas.
- `php artisan test --filter=FuncionesDashboard`: 5 pruebas aprobadas.
- `php artisan test --filter=Capacidades`: 8 pruebas aprobadas.
- Migración aplicada en local.

## Pendientes

- Probar visualmente el flujo completo con frontend.
- Merge a `dev` después de la revisión.
- No se hizo push.
