# Dashboard de métricas - Cierre backend

- **Fecha:** 2026-12-08
- **Branch:** `feature/koke/dashboard-metricas/2026-12-08`
- **Repositorio:** `torre-manager-backend`

## Contexto

Cierre de la implementación backend de métricas para los dashboards de
administrador, conserje y residente.

## Entregado

- `GET /api/dashboard/metricas` para administrador y conserje.
- `GET /api/dashboard/residente` para residente y propietario.
- Filtro por capacidad y estado del módulo.
- Métricas de gastos comunes, votaciones, unidades, reservas, paquetes y marketplace.
- Resumen de deuda, próximo gasto, noticias y votaciones para el residente.
- Superadmin excluido de ambos endpoints.
- Pruebas de integración de ambos endpoints.

## Verificación final

- `php artisan test`: **349 pruebas en verde** (1667 assertions).
- `pint` aplicado sobre todos los archivos nuevos/modificados.
- Rutas verificadas con `php artisan route:list --path=dashboard`.

## Commits del segmento

- `24929e7` feat(dashboard): agregar metricas operativas para admin y conserje
- `b5a224b` feat(dashboard): agregar resumen de metricas para residente

## Pendientes

- Ninguno para esta feature. Los push quedan a cargo del usuario.
