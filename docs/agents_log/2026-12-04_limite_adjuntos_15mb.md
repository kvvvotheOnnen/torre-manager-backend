# 2026-12-04 - Límite de adjuntos de 15 MB

- Fecha: 2026-12-04
- Branch: feature/Namish017/s3-imagenes/2026-12-03
- Contexto: permitir adjuntos de hasta 15 MB en Alertas y Noticias, manteniendo el límite funcional en Laravel y el margen técnico en PHP y Nginx. El asistente no se modifica.

## Cambios realizados

- `config/archivos.php`: el valor por defecto de `ARCHIVOS_MAX_KB` pasa de 5120 a 15360.
- `.env.example`, `deploy/env.production.example` y `deploy/env.staging.example`: `ARCHIVOS_MAX_KB=15360`.
- `.env` local: se agregó `ARCHIVOS_MAX_KB=15360`; el archivo no se versiona.
- `docker/php/uploads.ini`: `upload_max_filesize=16M` y `post_max_size=20M`; `memory_limit` se mantiene en 256M.
- `docker/nginx/default.conf`, `prod.conf` y `staging.conf`: `client_max_body_size 20m`.
- `.dockerignore`: se excluyó `public/storage` para evitar el error de build provocado por el junction de Windows.

## Decisiones

- El límite funcional es 15 MB y se valida en Laravel con `max:15360`.
- PHP y Nginx tienen un margen mayor para cubrir el overhead del multipart y los campos del formulario.
- No se creó un comunicado real de prueba para no enviar notificaciones a los residentes.
- El asistente y sus PDFs locales quedaron fuera del cambio.

## Verificación

- PHP dentro del contenedor: `upload_max_filesize=16M`, `post_max_size=20M`, `memory_limit=256M`.
- Laravel: `config('archivos.max_kb') = 15360`; `driver=s3`, `disco=s3`, `documentos_disco=public`.
- Nginx: `client_max_body_size 20m` y `nginx -t` correcto.
- Validación con PDF de 6 MB: pasa.
- Validación con PDF de 16 MB: rechazada por el límite de 15360 KB.
- `flutter analyze lib/features/alertas_noticias`: sin problemas.
- `php artisan test --filter=ComunicadosTest`: 8 tests, 71 assertions, correcto.
- `php artisan test`: 313 tests, 1454 assertions, correcto.
- La imagen Docker de app se reconstruyó y el contenedor se recreó; Nginx se reinició.

## Pendientes

- Probar la subida real desde la interfaz con un PDF cercano a 15 MB.
- Actualizar `docs/almacenamiento-s3.md` si menciona el límite anterior de 5 MB.
- Revisar la advertencia de `composer.lock` no sincronizado con `composer.json`; no bloqueó el build.
- Configurar y validar el límite en staging y producción.
