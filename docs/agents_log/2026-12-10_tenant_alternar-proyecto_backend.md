# 2026-12-10 - Alternar entre proyectos: mis-proyectos por unidad (Backend)

## Contexto

Task 24. Rama: `feature/koke/alternar-proyecto-dashboard/2026-12-10`.
Un propietario puede tener unidades en varios proyectos y debe poder alternar
entre ellos desde el dashboard. El frontend usa `GET /api/mis-proyectos` para
el selector. Sin cambios de base de datos.

## Cambios realizados

- `SuperadminRepository::listarProyectosDelUsuario()` (no superadmin) obtiene
  los IDs con `AccesoProyectoService::proyectosIdsDe()`: membresía activa,
  proyecto legado y unidades con vínculo vigente. Antes omitía los proyectos
  donde el usuario solo tenía una unidad (`unidad_usuario`), aunque la
  autorización sí le daba acceso. Se inyecta `AccesoProyectoService`.
- `SuperadminController::misProyectos()` agrega `unidades` a cada proyecto:
  `[{unidad_principal_id, unidad, agrupacion, tipo_vinculo}]`, solo vínculos
  vigentes, usando `ListarVinculosUsuarioUseCase` (sin consultas en el
  controlador). Para staff sin unidad queda `[]`.
- Nuevo `tests/Feature/MisProyectosTest.php` (4 casos).

## Decisiones de diseño

- Una única fuente de verdad: el selector lista exactamente los proyectos que
  `AccesoProyectoService` autoriza.
- Se mantiene el filtro de proyectos en estado `completo`.
- Campo `unidades` aditivo: clientes existentes no se ven afectados.

## Verificación

- `MisProyectosTest`: propietario con unidades en 2 proyectos (uno sin
  membresía), proyecto ajeno no listado, vínculo cerrado excluido, roles
  distintos por proyecto.
- Suite completa: 412 tests OK.
- Nota: con el `memory_limit` por defecto (128M) `ReportesDiariosTest` agota
  memoria en dompdf al correr la suite completa con `php artisan test`; con
  `-d memory_limit=1G` pasa. No relacionado con esta task.

## Pendientes

- Prueba manual con un propietario con unidades en dos proyectos.
- Push de la rama (manual).
