# 2026-12-10 · Reportes · Merge de la task 31 a dev (backend)

- **Rama origen:** `feature/koke/reportes-automaticos-pagos-gc/2026-12-10`
- **Rama destino:** `dev`
- **Respaldo:** `backup/dev-pre-reportes-automaticos-2026-12-10` (dev antes del merge)

## Contexto
Integración de la task 31: reportes PDF diario y mensual de pagos de gastos comunes, guardados automáticamente en el almacenamiento de reportes.

## Cambios
- Merge `--no-ff` sin conflictos: dev no había avanzado desde la creación de la rama. No hay migraciones nuevas.

## Verificación
- Suite completa: 459 tests OK. Pint --test sobre los PHP de la task: OK.
- `schedule:list`: `reportes:generar-pagos-gastos-comunes` a las 00:20 de Santiago (03:20 UTC).
- Staging (revisión de solo lectura): el disco `reportes` usa S3 y tiene bucket, credenciales y región definidos; la lectura funciona. Tras el push a dev, el despliegue de staging activa la tarea programada.

## Pendientes
- Push manual de `dev` (lo hace el usuario).
- Producción sigue en v1.0.0 y no tiene configuración S3; se resolverá en la integración a main.
