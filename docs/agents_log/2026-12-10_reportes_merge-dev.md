# 2026-12-10 - Merge acotado de reportes a dev (backend)

## Contexto

Integración del módulo de reportes diarios a `dev` para validación en staging, con rollback preparado.

## Alcance

- Se creó `integration/reportes-dev-2026-12-09` desde `dev` y se hizo cherry-pick únicamente de los commits de reportes (`23dcdfe..feature/koke/reportes/2026-12-10`, 6 commits).
- No se incluyó el trabajo no liberado de Martin (visitas pasadas, PDF de operaciones, marketplace) ni los merges de `main`.
- Se mergeó a `dev` con `--no-ff`.

## Referencias

- `dev` pre-merge: `7d36161aee46068500f11f0e54a34c636b49c3d4`
- Merge en `dev`: `4922aec4a0291eacc9540a592078c7dcd16e66fc`
- Rama de respaldo local: `backup/dev-pre-reportes-2026-12-09`
- Rama de integración local: `integration/reportes-dev-2026-12-09`

## Verificación

- Suite completa en contenedor: 389 pruebas aprobadas (1972 aserciones).
- `vendor/bin/pint --dirty`: sin cambios pendientes.
- Diff `dev..integration` acotado a reportes; sin archivos de control de acceso, paquetería ni marketplace.

## Rollback

- Código: `git revert -m 1 4922aec4a0291eacc9540a592078c7dcd16e66fc` sobre `dev` y push.
- Las migraciones de reportes son aditivas; no es necesario revertir la BD. El deploy deja un dump previo a migrar.
- Si hace falta limpieza manual: `migrate:rollback --step=2 --force` solo después del revert de código.

## Pendientes

- Push de `dev` (manual) para disparar el deploy de staging.
- Validar primero con disco local y luego activar `REPORTES_DRIVER=s3` en staging.
