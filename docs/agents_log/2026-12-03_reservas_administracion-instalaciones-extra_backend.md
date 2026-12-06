# Backend - Aprobación obligatoria de reservas de instalaciones extra

- **Fecha:** 2026-12-03
- **Branch:** `feature/koke/administracion-instalaciones-extra/2026-12-03`
- **Contexto:** El flujo de reserva de espacios comunes ya existía con estados pendiente, aprobada, rechazada y cancelada. Se ajusta para que toda solicitud nueva quede pendiente de aprobación y para limitar el motivo de rechazo a 100 caracteres.

## Cambios realizados

- `CrearReservaUseCase`: toda reserva nueva se crea en estado `pendiente`, sin importar el valor de `requiere_aprobacion`. Siempre se emite el evento `ReservaSolicitada` para notificar a administradores y conserjes.
- `RechazarReservaRequest`: el motivo de rechazo queda limitado a 100 caracteres.
- `RechazarReservaUseCase`: se agrega validación de dominio equivalente con `mb_strlen`.
- `ReservasTest`:
  - Nuevo test que verifica que una reserva queda pendiente aunque el espacio tenga `requiere_aprobacion = false`, y que se genera la notificación.
  - Nuevo test que verifica rechazo con 101 caracteres (`422`) y con 100 caracteres (éxito).

## Decisiones de diseño

- La aprobación por administrador o conserje es obligatoria para reservas nuevas.
- La columna `requiere_aprobacion` se mantiene por compatibilidad, pero deja de influir en el estado inicial.
- Las reservas ya aprobadas existentes no se modifican; la regla aplica a solicitudes nuevas.
- El límite de 100 se aplica en request y dominio. No se cambia la columna de base de datos para evitar una migración destructiva sobre datos existentes.

## Verificación

- `php artisan test --filter=ReservasTest`: 9 tests aprobados, 60 aserciones.
- `vendor/bin/pint --dirty`: sin cambios pendientes.
- Suite completa: 290 de 291 tests aprobados. El único fallo (`AsistenteTest::test_admin_puede_subir_un_pdf_a_su_proyecto`) se reprodujo sobre `dev` sin estos cambios, por lo que es preexistente y ajeno a esta tarea.

## Pendientes

- Validación manual del flujo completo con residente, administrador y conserje.
- Endurecer la traducción de violaciones del índice único a una respuesta `409` ante concurrencia.
- Evaluar paginación del historial de reservas.
