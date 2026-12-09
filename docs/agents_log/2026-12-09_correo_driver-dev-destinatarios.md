# 2026-12-09 - Correo - Driver de desarrollo y destinatarios reales

## Contexto

Se verificó el subdominio `mail.torremanager.online` en Resend. Para poder probar el flujo de correos sin enviar mensajes reales en desarrollo y para que las notificaciones lleguen a los administradores correctos, se agregó un driver de correo configurable y se corrigió el destinatario de la notificación de solicitudes.

Rama: `feature/koke/gastos-comunes-multas/2026-12-09`

## Cambios realizados

- Nuevo `config/correo.php`:
  - `CORREO_DRIVER` selecciona la implementación.
  - Por defecto usa `log` en `local`/`testing` y `resend` en producción.
- Nuevo `CorreoLogRepository`:
  - No envía correos reales.
  - Registra solo el asunto como metadato; no escribe destinatario ni HTML para no filtrar PII.
- `AppServiceProvider`: binding condicional `log` → `CorreoLogRepository`, `resend` → `CorreoResendRepository`.
- `RegistroResidenteRepositoryInterface`: nuevo método `emailsAdministradoresProyecto`.
- `RegistroResidenteRepository`: resuelve los correos únicos de administradores activos del proyecto.
- `RegistrarSolicitudResidenteUseCase`: la notificación de nueva solicitud se envía a cada administrador del proyecto, no al remitente de Resend.
- Ejemplos de entorno:
  - `.env.example`: `CORREO_DRIVER=log` y remitente verificado.
  - `deploy/env.production.example` y `staging.example`: `CORREO_DRIVER=resend` y remitente verificado.

## Decisiones de diseño

- Se mantuvo el wrapper propio de correo y se seleccionó la implementación por configuración, sin cambiar los casos de uso.
- El driver `log` evita gastar cuota de Resend y no envía correos reales en desarrollo.
- La notificación sigue siendo best-effort: un fallo de correo no bloquea el registro de la solicitud.

## Verificación

- `php artisan test --filter=RegistroResidente`: 10 pruebas aprobadas.
- `php artisan test --filter=Solicitudes`: 11 pruebas aprobadas.
- `vendor/bin/pint --dirty`: aplicado.
- En local, `config('correo.driver')` resuelve `log` y el binding entrega `CorreoLogRepository`.

## Pendientes

- Actualizar manualmente los `.env` de los servidores de desarrollo y producción:
  - `RESEND_FROM_ADDRESS=no-reply@mail.torremanager.online`
  - `CORREO_DRIVER=resend` en producción; en desarrollo usar `log` o `resend` según si se desean envíos reales.
  - `RESEND_API_KEY` configurada en cada entorno.
