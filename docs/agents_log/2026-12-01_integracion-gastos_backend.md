# Integración de gastos comunes — Backend

- **Fecha:** 2026-12-01
- **Branch:** `feature/martin/prueba-integracion-gastos/2026-12-01`
- **Origen integrado:** `origin/feature/koke/gastos-comunes-recaudado-vs-gastos/2026-12-01`

## Contexto

Se creó una rama de prueba para unir el trabajo de control de acceso, reservas
y comunicados con el módulo de gastos comunes de Koke.

## Cambios

- Merge `--no-ff` de la rama de gastos comunes.
- Conflicto único en `app/Providers/AppServiceProvider.php`.
- Se conservaron los listeners de reservas, comunicados y gastos comunes.
- El resto de archivos compartidos se integró automáticamente, incluidos
  capacidades, funciones, módulos y rutas.

## Verificación

- `vendor/bin/pint --dirty`: sin cambios pendientes.
- `php artisan test`: 273 tests, 1.260 aserciones, 0 fallos.
- No se aplicaron migraciones en la base local.

## Pendientes

- Validar el flujo completo de gastos comunes con la base local cuando se
  aprueben las migraciones.
- Revisar manualmente el dashboard con ambos módulos habilitados.
