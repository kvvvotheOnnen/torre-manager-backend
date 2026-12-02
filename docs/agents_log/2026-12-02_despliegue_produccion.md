# 2026-12-02 - Despliegue a producción

- Fecha: 2026-12-02
- Branch: feature/koke/despliegue-produccion/2026-12-02
- Contexto: preparación del despliegue del backend Laravel en el VPS con Docker Compose y el Traefik existente de Coolify, usando GitHub Actions.

## Cambios realizados

- Se agregó `docker/php/uploads.ini` con límites de subida alineados al backend: PDFs de hasta 10 MB e imágenes de hasta 5 MB.
- El `Dockerfile` copia la configuración de subidas a `conf.d`.
- El nginx de desarrollo y el de producción permiten cuerpos de hasta 14 MB.
- Se agregó `docker-compose.prod.yml` con app, nginx API, scheduler y PostgreSQL.
- Se agregó `docker/nginx/prod.conf` con alias de `/storage` y límites de subida.
- Se agregó `deploy/env.production.example` como plantilla sin secretos.
- Se agregó el workflow de despliegue por SSH para la rama `main`.
- Se configuró `trustProxies` para que Laravel reconozca HTTPS detrás de Traefik.

## Decisiones

- Dominio único: el frontend y `/api`, `/storage` y `/up` se enrutan por Traefik.
- Solo `main` despliega a producción; `dev` queda como rama de integración.
- Los repositorios se mantienen públicos.
- Los refuerzos de seguridad y la migración a S3 quedan para una fase posterior.
- Se reutilizan las credenciales de integración existentes para Resend y Transbank.
- La base de datos local se migrará con dump/restore y los archivos con rsync.

## Verificación

- DNS del dominio apunta al VPS.
- Configuración de Compose, nginx y workflows validada localmente.
- Imagen reconstruida y límites de subida verificados dentro del contenedor.
- Clon del backend y `.env` de producción preparados en el servidor.
- Secrets de Actions configurados sin exponer valores.
- Workflow de backend completado correctamente.
- HTTPS emitido con Let's Encrypt y redirección de `www` verificada.
- Base de datos y archivos restaurados; los conteos coinciden con el entorno local.
- Login y endpoints autenticados verificados con los usuarios demo.
- El PDF del asistente quedó en almacenamiento privado y su texto en la base de datos.
- La limpieza programada detectó PDFs huérfanos no referenciados; se eliminarán según el comportamiento del comando.

## Pendientes

- Sin bloqueos para producción.
- La migración a S3 y los refuerzos de seguridad quedan para una fase posterior.
