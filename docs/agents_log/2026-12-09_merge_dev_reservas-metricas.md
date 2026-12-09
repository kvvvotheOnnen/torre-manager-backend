# 2026-12-09 — Merge de reservas y métricas a dev (backend)

- **Fecha:** 2026-12-09
- **Rama:** `dev`
- **Rama integrada:** `feature/koke/merge-reservas-metricas/2026-12-09`

## Contexto

Se integró la rama de merge de reservas y métricas en `dev`. Antes del merge
se creó la etiqueta local `backup/dev-pre-merge-reservas-metricas-2026-12-09`
apuntando al estado previo de `dev`.

## Merge

- `dev` era ancestro de la rama integrada; no hubo conflictos.
- Se usó `--no-ff` para conservar un commit de merge explícito.
- `origin/dev` no tenía commits nuevos al momento del merge.
- No se realizó push.

## Verificación

- `git diff feature/koke/merge-reservas-metricas/2026-12-09..HEAD`: sin
  diferencias de contenido.
- Árbol de trabajo limpio.
- `php artisan test --filter=Reservas`: 17 pruebas aprobadas.
- `php artisan test --filter=GastosComunesPagos`: 7 pruebas aprobadas.
- `php artisan test --filter=SeederVanguardiaTest`: 1 prueba aprobada.
- `php artisan test --filter=FuncionesDashboard`: 5 pruebas aprobadas.
- `php artisan test --filter=Capacidades`: 8 pruebas aprobadas.

## Reversión

Si fuera necesario revertir después de un push:

```bash
git revert -m 1 <sha_del_merge>
```

## Pendientes

- Push manual de `dev`.
- Configurar las variables de Transbank y frontend en los `.env` de staging y
  producción después de validar el despliegue.
