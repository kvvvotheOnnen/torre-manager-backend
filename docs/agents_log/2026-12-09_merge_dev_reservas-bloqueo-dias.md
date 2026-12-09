# 2026-12-09 — Merge de bloqueo de días a dev (backend)

- **Fecha:** 2026-12-09
- **Rama:** `dev`
- **Rama integrada:** `feature/koke/reservas-bloqueo-dias/2026-12-09`

## Contexto

Se integraron en `dev` el bloqueo de días pasados, el bloqueo/desbloqueo de
días por administrador y conserje, el historial de bloqueos y la migración
`reservas_bloqueos`.

Antes del merge se creó la etiqueta local:

`backup/dev-pre-merge-reservas-bloqueo-dias-2026-12-09`

## Merge

- `dev` era ancestro de la rama integrada.
- Sin conflictos.
- Se usó `--no-ff` para conservar un commit de merge explícito.
- No se hizo push.

## Verificación

- `git diff feature/koke/reservas-bloqueo-dias/2026-12-09..HEAD`: sin
  diferencias de contenido.
- Árbol de trabajo limpio.
- `php artisan test --filter=Reservas`: 25 pruebas aprobadas.
- `php artisan test --filter=ReservasBloqueos`: 5 pruebas aprobadas.
- `php artisan test --filter=ReservasPagos`: 6 pruebas aprobadas.
- `php artisan test --filter=FuncionesDashboard`: 5 pruebas aprobadas.
- `php artisan test --filter=Capacidades`: 8 pruebas aprobadas.

## Despliegue pendiente

- Al hacer push de `dev`, el workflow de staging ejecutará build, migraciones,
  `config:cache` y reinicio.
- La migración `2026_12_09_000004_create_reservas_bloqueos_table` se aplicará
  automáticamente en staging.
- No hay nuevas variables de entorno para esta funcionalidad.

## Reversión

```bash
git reset --hard backup/dev-pre-merge-reservas-bloqueo-dias-2026-12-09
```

Después de un push, usar `git revert -m 1 <sha_del_merge>`.
