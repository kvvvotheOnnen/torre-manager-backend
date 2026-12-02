# Backend - Reserva de espacios comunes

- **Fecha:** 2026-12-01
- **Branch:** `feature/martin/control-acceso-notificaciones/2026-11-24`
- **Contexto:** Implementar el módulo de reserva de espacios comunes reutilizando `instalaciones_extra` como catálogo de espacios, con reserva por día completo, flujo de aprobación, términos y condiciones y notificaciones.

## Cambios realizados

- Migración `2026_12_01_000001_add_configuracion_reserva_to_instalaciones_extra_table`: agrega `imagen`, `reservable`, `requiere_aprobacion` y `dias_anticipacion` a `instalaciones_extra`.
- Migración `2026_12_01_000002_create_reservas_table`: crea `reservas` con proyecto, espacio, unidad, usuario, fecha, cantidad de personas, motivo, responsable, términos, estado, decisión y campos de auditoría. Incluye índice único parcial para impedir dos reservas activas del mismo espacio en la misma fecha.
- Modelos `Reserva` e `InstalacionExtra` actualizados con relaciones y casts. Factory `ReservaFactory`.
- Feature `src/Features/Reservas` con Clean Architecture:
  - Entidades `Reserva`, `EspacioReservable`, `DiaCalendario`, `CalendarioEspacio`, `UnidadReservable`, `TerminosReserva` y enums `EstadoReserva`/`EstadoDia`.
  - Repositorio de dominio, implementación Eloquent, validación de fechas y casos de uso para listar espacios, unidades, calendario, crear, aprobar, rechazar, cancelar y listar.
  - Eventos `ReservaSolicitada`, `ReservaAprobada`, `ReservaRechazada` y `ReservaCancelada`, con listeners de notificación a administradores/conserjes y al residente.
- Endpoints en `routes/api.php`:
  - `GET /api/reservas/espacios`, `GET /api/reservas/espacios/{id}/calendario`.
  - `GET /api/reservas/mis-unidades`, `GET /api/reservas/mis-reservas`, `GET /api/reservas/terminos`, `POST /api/reservas`, `POST /api/reservas/{id}/cancelar`.
  - `GET /api/reservas`, `POST /api/reservas/{id}/aprobar`, `POST /api/reservas/{id}/rechazar`.
- Controlador `ReservasController`, requests de creación/rechazo/calendario y middleware `EnsureAlgunaCapacidad` con alias `puede_alguna`.
- `config/funciones.php`: ambas funciones de reservas apuntan a `/reservas`; gestión se titula "Gestión de reservas".
- Tests feature `ReservasTest` para calendario, creación, validaciones, duplicados, notificaciones, aprobación, rechazo, cancelación, aislamiento por proyecto y módulo deshabilitado.

## Decisiones de diseño

- Una sola reserva activa por espacio y día; los estados activos son `pendiente` y `aprobada`.
- El calendario expone `disponible`, `pendiente`, `ocupado` y `propio`. Los datos de la reserva solo se entregan al gestor o al dueño de la reserva.
- La aprobación revalida el día para evitar conflictos. El rechazo exige motivo.
- Los términos se guardan con versión (`2026-12-01`) y aceptación explícita.
- La capacidad del espacio se valida contra `cantidad_personas`.
- Autorización exclusivamente por capacidades `reservas.solicitar` y `reservas.gestionar`, con validación automática del módulo `instalaciones_extra`.

## Verificación

- `php -l` sobre los archivos nuevos: sin errores.
- `vendor/bin/pint --dirty`: sin cambios pendientes.
- `php artisan test`: 231 tests aprobados, 971 aserciones, 0 fallos.
- `php artisan migrate --force` aplicado en PostgreSQL local: migraciones `2026_12_01_000001` y `2026_12_01_000002` en estado `Ran`.
- Verificación de datos existentes: 3 espacios reservables tras aplicar los valores por defecto.

## Pendientes
- Exponer en Superadmin la edición de `imagen`, `reservable`, `requiere_aprobacion` y `dias_anticipacion`; por ahora se usan los valores por defecto.
- Evaluar endurecimiento de concurrencia para traducir una violación del índice único a `409` en lugar de error interno.
- Validación manual del flujo completo desde la app Flutter.
