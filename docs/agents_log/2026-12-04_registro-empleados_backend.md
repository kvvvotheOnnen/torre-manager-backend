# Módulo de registro de otros empleados (Backend)

- Fecha: 2026-12-04
- Branch: `feature/kvvvotheOnnen/registro-empleados/2026-12-04`

## Contexto

El módulo global `registro_empleados` ya existía en el catálogo de módulos, pero
no tenía endpoints ni lógica real. Se implementó el backend para registrar
personal de aseo, jardinería y otros trabajadores del proyecto, con sueldo bruto
y trazabilidad de acciones.

## Cambios realizados

- Migraciones:
  - `empleados`: proyecto, nombre completo, ocupación, RUT único por proyecto,
    teléfonos, sueldo bruto nullable y auditoría básica.
  - `empleados_historial`: snapshot del trabajador, acción, sueldo anterior/nuevo,
    usuario y fecha.
- Modelos Eloquent `Empleado` y `EmpleadoHistorial`.
- Feature `src/Features/Empleados`:
  - Entidades, repositorio e implementación.
  - Casos de uso para listar, crear, actualizar sueldo, eliminar y listar
    historial.
  - Validación de RUT con `Rut`/`RutChileno`, teléfonos y sueldo entero positivo.
- Controlador `EmpleadosController` y requests de alta/actualización de sueldo.
- Rutas:
  - `GET /api/empleados`
  - `GET /api/empleados/historial`
  - `POST /api/empleados`
  - `PATCH /api/empleados/{id}/sueldo`
  - `DELETE /api/empleados/{id}`
- Capacidades:
  - `empleados.ver`
  - `empleados.gestionar`
  - Asignadas solo a administrador; superadmin conserva comodín.
- Módulo `registro_empleados` mapeado en `config/modulos.php`.
- Función declarada en `config/funciones.php`.
- Tests de feature para alta, sueldo, eliminación, historial, RUT duplicado,
  permisos y aislamiento por proyecto.

## Decisiones de diseño

- El sueldo se guarda como entero CLP (`bigInteger`).
- La eliminación es real; el historial conserva nombre, RUT y último sueldo.
- El historial registra `creado`, `sueldo_actualizado` y `eliminado`.
- No se permite editar datos personales en esta tarea, solo el sueldo.

## Verificación

- `php artisan test`: 322 pruebas aprobadas.
- Migraciones ejecutadas en local:
  - `2026_12_04_000001_create_empleados_table`
  - `2026_12_04_000002_create_empleados_historial_table`
  - `2026_12_04_000003_add_ocupacion_to_empleados_table`

## Pendientes

- Push manual de la rama.
- Validación manual desde el frontend en entorno local.
