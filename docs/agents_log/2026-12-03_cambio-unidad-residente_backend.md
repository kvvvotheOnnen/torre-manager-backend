# Backend - Cambio de unidad de residente y liberación de unidades

- **Fecha:** 2026-12-03
- **Branch:** `feature/koke/cambio-unidad-residente/2026-12-03`
- **Contexto:** Implementar el módulo de administración para mover vínculos de ocupación entre unidades y liberar una unidad cerrando solo sus ocupaciones, preservando usuarios, membresías e historial.

## Cambios realizados

- `Features\Acceso`:
  - Extensión de `VinculoUnidad` con RUT y correo del usuario.
  - Nueva entidad `UnidadConOcupantesActivos`.
  - Nuevas excepciones `UnidadOcupadaException` y `VinculoNoModificableException`.
  - Nuevos métodos de repositorio para listar ocupaciones activas, listar unidades con ocupantes, verificar disponibilidad, bloquear unidades, cerrar ocupaciones en lote y resincronizar el residente legacy.
  - Nuevos casos de uso `ListarOcupantesConUnidadUseCase`, `ListarUnidadesConOcupantesUseCase`, `MoverResidenteDeUnidadUseCase` y `LiberarUnidadUseCase`.
  - `CerrarVinculoUnidadUseCase` ahora resincroniza el residente legacy restante en vez de vaciarlo siempre.
- Nuevo controlador `CambioUnidadResidenteController` con endpoints:
  - `GET /api/admin/cambio-unidad/ocupantes`
  - `GET /api/admin/cambio-unidad/unidades`
  - `POST /api/admin/cambio-unidad/vinculos/{vinculo}/mover`
  - `POST /api/admin/cambio-unidad/unidades/{unidad}/liberar`
- Capacidades nuevas `residentes.cambiar_unidad` y `residentes.liberar_unidad`, mapeadas al módulo global `cambio_unidad_residente`.
- Los endpoints existentes de vínculos de unidad quedan protegidos por la capacidad del módulo.
- Tests nuevos en `CambioUnidadResidenteTest` para listados, búsqueda, movimiento, disponibilidad, propietarios, legacy, liberación, aislamiento por proyecto, módulo deshabilitado, conserje y cierre parcial.

## Decisiones de diseño

- Solo se mueven y liberan vínculos de ocupación (`arrendatario`, `residente`, `familiar`).
- Una unidad disponible es aquella sin ocupantes activos; puede conservar propietario.
- Liberar una unidad no toca el propietario ni elimina usuarios o membresías.
- El movimiento es por vínculo específico, preservando su tipo.
- Las unidades de origen y destino se bloquean con `lockForUpdate` en orden determinista.
- Se reutilizan los eventos existentes de asignación y cierre para notificar.
- Las mascotas quedan fuera de alcance; hoy están asociadas a la unidad.

## Historial de cambios

- Migración `2026_12_03_000002_create_historial_cambios_unidad_residente_table` con proyecto, actor, tipo, resumen, datos JSON y timestamps.
- Modelo `HistorialCambioUnidadResidente`, entidad de dominio, repositorio, implementación y caso de uso de listado.
- `MoverResidenteDeUnidadUseCase` y `LiberarUnidadUseCase` reciben el administrador que ejecuta la acción y registran el historial dentro de la misma transacción.
- Nuevo endpoint `GET /api/admin/cambio-unidad/historial`, limitado a 100 registros y con filtro opcional `tipo=mover|liberar`.
- Nueva capacidad `residentes.ver_historial_unidad`, asignada solo a administrador y mapeada al módulo `cambio_unidad_residente`.
- No se registran operaciones fallidas, no hay backfill y no se auditan los endpoints legacy de vínculos.

## Reasignación de registros al mover

- Al mover un residente se reasignan dentro de la misma transacción:
  - Reservas futuras en estado `pendiente` o `aprobada`.
  - Paquetes en estado `pendiente` con el residente asignado.
- Las reservas de hoy, pasadas, rechazadas o canceladas conservan la unidad de origen.
- Los paquetes retirados y los paquetes sin residente asignado conservan la unidad de origen.
- Los registros de otros residentes no se tocan.
- La reasignación se refleja en `datos.reasignaciones` del historial, con cantidad e IDs.
- Tests agregados para reservas futuras, reservas de hoy/ajenas, paquetes pendientes/retirados/ajenos e historial.

## Verificación

- `php artisan test --filter='CambioUnidadResidenteTest|ReservasTest|PaqueteriaTest'`: 41 tests aprobados, 203 aserciones.
- `vendor/bin/pint --dirty`: sin cambios pendientes.
- Suite completa: 307 de 308 tests aprobados, 1434 aserciones. El único fallo (`AsistenteTest::test_admin_puede_subir_un_pdf_a_su_proyecto`) es preexistente y ajeno a este cambio.

## Pendientes

- Validación manual del flujo completo en staging, incluido el historial.
- Evaluar una eventual migración para que las mascotas dependan de los ocupantes y no de la unidad.
- Evaluar el manejo de colisiones de unicidad ante movimientos repetidos el mismo día.
