# 2026-12-02 - Corrección de workflows de despliegue

- Fecha: 2026-12-02
- Branch: feature/koke/fix-workflows-main/2026-12-02
- Contexto: los workflows SSH ejecutaban el backup de la base de datos, pero los comandos posteriores no se ejecutaban porque `docker compose exec` consumía el resto del stdin del heredoc. Esto impedía aplicar migraciones y refrescar caches en los despliegues.

## Cambios realizados

- Se preconstruye la imagen de la aplicación antes de levantar los servicios.
- Se levantó el stack con `docker compose up -d` usando `/dev/null` como stdin.
- Se agregó `/dev/null` a los `docker compose exec`, backup, migraciones, caches y restart.
- Se movió el PDF de ejemplo del seeder desde `docs/ejemplos` a `database/seeders/assets`, ruta que sí se incluye en la imagen Docker.
- Se actualizó la ruta del PDF en `DocumentoReglamentoSeeder`.

## Decisiones

- El cambio es solo de infraestructura de despliegue y seed; no altera la lógica de negocio.
- La base de datos de producción no se recrea ni se modifica por este cambio.
- Se tomó un backup manual de producción antes de preparar el despliegue.

## Verificación

- Workflows y configuración validados localmente.
- Seed completo validado en staging.
- Pendiente el push de `main` y la verificación del próximo despliegue de producción.

## Pendientes

- Push de `main`.
- Verificar que el próximo deploy ejecute backup, migraciones, caches y restart.
