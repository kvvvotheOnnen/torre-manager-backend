# Optimización de tiempos de carga (entorno local)

- **Fecha:** 2026-11-25
- **Branch:** `feature/martin/control-acceso-notificaciones/2026-11-24`
- **Repositorio:** `torre-manager-backend`

## Contexto

El usuario reportó que los contenidos y el inicio de sesión tardaban en cargar.
Las mediciones contra el entorno local mostraron picos de 2.4 a 3.4 segundos en
peticiones seguidas de una pausa, incluso en la ruta de salud `/up`, que no toca
base de datos ni lógica de negocio.

## Diagnóstico

- Las ráfagas de peticiones respondían en 0.19–0.25 s y las peticiones aisladas
  volvían a tardar entre 1.5 y 3.5 s.
- El contenedor estaba ocioso (CPU en 0 %), sin xdebug.
- La causa era la revalidación de opcache: el código vive en un bind mount de
  Windows y el valor por defecto de `opcache.revalidate_freq` (2 s) obligaba a
  revisar los timestamps de todo el árbol de archivos cada pocos segundos.

## Cambios

- Nuevo `docker/php/opcache.ini` con memoria de 192 MB, 30000 archivos
  acelerados y `opcache.revalidate_freq=60`.
- `docker-compose.yml`: se monta ese archivo como `zz-opcache.ini` en el
  contenedor `app`.
- Contenedor recreado con `docker compose up -d app`.

## Resultado

Las peticiones con pausas de 5 segundos pasaron de 2.4–3.4 s a 0.21–0.30 s.
Los cambios de código siguen viéndose, con hasta un minuto de retraso; basta
reiniciar el contenedor para aplicarlos al instante.

## Pendientes

- Los entornos Linux de producción no padecen este problema (no hay bind mount
  de Windows), pero conviene mantener opcache con valores similares.
- Opcional: devolver `no_leidas` en `GET /api/notificaciones` para eliminar la
  segunda petición al abrir la bandeja.
