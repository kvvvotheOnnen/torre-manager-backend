# 2026-12-09 — Reservas: bloquear días pasados (backend)

- **Fecha:** 2026-12-09
- **Rama:** `feature/koke/reservas-bloquear-dias-pasados/2026-12-09`
- **Módulo:** Reservas de espacios comunes

## Contexto

Los días anteriores a hoy aparecían como disponibles en el calendario y podían
intentarse reservar. El backend ya rechazaba fechas pasadas al crear, pero el
calendario no reflejaba el bloqueo. Se agrega el estado `pasado` y se usa la
zona horaria `America/Santiago` para definir el día actual.

## Cambios

### `EstadoDia`
- Nuevo caso `Pasado` con etiqueta de API `No disponible`.

### `ObtenerCalendarioEspacioUseCase`
- Calcula `hoy` con `now('America/Santiago')->toDateString()`.
- Un día anterior a hoy sin reserva se devuelve como `pasado`.
- Un día pasado con reserva conserva su estado histórico (`propio`,
  `pendiente` u `ocupado`).
- Hoy y los días futuros mantienen la lógica anterior.

### `ValidarFechaReservaService`
- La comparación de fecha pasada usa la misma referencia de zona horaria
  (`America/Santiago`), para que calendario y creación sean consistentes.

## Verificación

- `php artisan test --filter=Reservas`: 20 pruebas aprobadas.
- Se agregaron pruebas para:
  - día anterior como `pasado`;
  - hoy disponible incluso a las 23:30 de Chile;
  - reserva pasada rechazada con 422;
  - reserva histórica que conserva su estado en el calendario.

## Pendientes

- Probar visualmente en el frontend.
- No se hizo push.
