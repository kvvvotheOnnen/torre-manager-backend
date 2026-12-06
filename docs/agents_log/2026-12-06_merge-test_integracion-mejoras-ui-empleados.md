# 2026-12-06 · Integración en rama de test: mejoras UI + registro de empleados

- **Rama:** `merge-test-mejoras-ui-dev-`
- **Módulos:** Marketplace (operaciones), Empleados
- **Alcance:** backend (rutas, migraciones), integración para validación previa a `dev`

## Contexto

Se creó la rama de integración `merge-test-mejoras-ui-dev-` a partir de `dev` para
validar antes de integrar a `dev` (que despliega staging vía workflow). Sobre ella se
aplicaron:

1. `feature/martin/mejoras-ui/2026-12-05` (listado de operaciones de marketplace).
2. `feature/kvvvotheOnnen/registro-empleados/2026-12-04` (módulo de empleados).

## Cambios realizados

- Merge `--no-ff` de `feature/martin/mejoras-ui/2026-12-05` desde `dev` (fast-forward
  de contenido, sin conflictos).
- Merge `--no-ff` de `feature/kvvvotheOnnen/registro-empleados/2026-12-04`.
- Conflicto resuelto en `routes/api.php`: se conservaron ambos bloques, el de
  `marketplace.gestionar` (`GET marketplace/operaciones`) y los de `empleados.ver` /
  `empleados.gestionar`.
- Se verificó que el catálogo incluye `registro_empleados` en `config/funciones.php`,
  `config/modulos.php` (capacidades `empleados.ver` y `empleados.gestionar`) y
  `ModuloGeneral`.
- Las tres migraciones de empleados ya estaban aplicadas en la base local.
- Se limpiaron cachés (`optimize:clear`) y se reinició el contenedor `app`.

## Decisiones

- La rama de integración incluye solo `dev` + las dos features acordadas; no se
  incorporaron otras ramas.
- El comportamiento de "Instalaciones extra" se mantiene según el diseño de la rama de
  UI (acceso real vía "Gestión de reservas"); no se modificó en backend.

## Verificación

- `php -l routes/api.php`: sin errores.
- `php artisan migrate:status`: migraciones de empleados en estado `Ran`.
- `php artisan route:list --path=empleados`: 5 rutas.
- `php artisan route:list --path=marketplace/operaciones`: 1 ruta.
- Autoload de `Features\Empleados\Domain\UseCases\ListarEmpleadosUseCase`: OK.

## Pendientes

- Prueba funcional (smoke/E2E) de los módulos por parte del usuario en la plataforma.
- Si la validación pasa: `git switch dev && git merge --ff-only merge-test-mejoras-ui-dev-`
  y push manual a `origin/dev` (el workflow de staging ejecuta `migrate --force`).
