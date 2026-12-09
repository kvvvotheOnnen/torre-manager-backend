# 2026-12-09 - Gastos Comunes - Historial de pagos como módulo (Backend)

## Contexto

Se agregó el historial de pagos de gasto común del residente como una función propia del catálogo, para que aparezca como módulo en el panel y en la barra lateral.

Rama: `feature/koke/gastos-comunes-multas/2026-12-09`

## Cambios realizados

- `config/funciones.php`: nueva función `gastos_comunes_historial` (“Historial de pagos”), capacidad `gastos.ver_propio`, ámbito `unidad`, ruta `/residente/gastos-comunes/historial` y módulo `gastos_comunes`.
- No se agregaron endpoints ni migraciones: se reutiliza `GET /api/residente/gastos-comunes/estado-cuenta`, que ya incluye `pagos`.
- Test `FuncionesDashboardGastosTest`: residente y propietario ven las funciones de gasto común; administrador no ve las funciones de ámbito propio.

## Decisiones de diseño

- El ítem se declara en el catálogo de funciones para mantener el dashboard y la barra lateral gobernados por backend, sin listas hardcodeadas en Flutter.
- No se creó una capacidad nueva porque el historial pertenece al mismo ámbito y permiso que la consulta de gastos propios.

## Verificación

- `php artisan test --filter=FuncionesDashboard`: 7 pruebas aprobadas.
- `vendor/bin/pint --dirty`: sin cambios pendientes.

## Pendientes

- Si se requiere paginación o filtros por período/estado, evaluar un endpoint dedicado de pagos del residente.
