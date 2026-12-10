# 2026-12-10 - Ciclo del arrendatario entre proyectos (Backend)

## Contexto

Task 25. Rama: `feature/koke/arrendatario-unico-global/2026-12-10`.
Regla: un arrendatario arrienda una sola unidad a nivel global. Para cambiar de
proyecto, el admin del proyecto A libera la unidad, el usuario queda huérfano y
el admin del proyecto B lo anexa. Se auditó el flujo y se encontraron dos
brechas.

## Hallazgos

- Funcionaba: liberar cierra solo ocupaciones; el huérfano aparece en la
  búsqueda y puede anexarse en otro proyecto.
- Brecha 1: al liberar (o cerrar un vínculo) la membresía `proyecto_usuario`
  seguía `activo` y el proyecto legado no se limpiaba: el ex-arrendatario
  conservaba acceso al proyecto A.
- Brecha 2: "un solo arriendo" solo se cumplía al anexar (indirectamente).
  `AsignarVinculoUnidadUseCase` no lo validaba, por lo que
  `POST /api/admin/unidades/{id}/vinculos` y la aprobación de solicitudes
  permitían un segundo arriendo vigente.

## Cambios realizados

- `MembresiaProyectoRepository::desactivarSiSinVinculos()`: si el usuario no
  tiene vínculos vigentes en el proyecto, pasa su membresía
  residente/propietario a `inactivo` y limpia `usuarios.proyecto_id` si apunta a
  ese proyecto. No toca membresías de staff.
- `LiberarUnidadUseCase` y `CerrarVinculoUnidadUseCase` lo invocan en la misma
  transacción.
- `VinculoUnidadRepository::tieneArriendoActivoFueraDe()` y validación en
  `AsignarVinculoUnidadUseCase` (arrendatario sin fecha fin):
  `ResidenteYaVinculadoException::porqueYaArrienda()`.
- `VinculoUnidadController::store` responde 409; `AprobarSolicitudUseCase` la
  convierte en `SolicitudInvalidaException` (422, la solicitud sigue pendiente).

## Decisiones de diseño

- Sin cambios de esquema: `estado = inactivo` ya existía y `asegurar()` la
  reactiva al anexar en otro proyecto.
- Renovar el arriendo en la misma unidad sigue permitido.
- `MoverResidenteDeUnidadUseCase` no cambia (opera dentro del mismo proyecto).
- El criterio de huérfano no se modifica (propietarios multi-proyecto se verán
  después).

## Verificación

- Nuevo `ArrendatarioEntreProyectosTest` (7 casos): flujo completo A→B, conserva
  acceso con otro vínculo en A, limpia legado, 409 en vínculo manual, aprobación
  rechazada sin vincular, renovación en la misma unidad, cierre de vínculo revoca
  acceso.
- Ajustado `test_liberar_unidad_cierra_solo_ocupaciones_y_mantiene_propietario_y_usuarios`.
- Suite completa: 415 tests OK (`phpunit` con `memory_limit=1G`).

## Pendientes

- Frontend: un huérfano cae en la pantalla de solicitud y ve "Tu solicitud fue
  aprobada… Recarga para entrar", lo que confunde. Proponer un estado específico.
- Anexar como propietario a usuarios con unidades en otros proyectos.
- Prueba manual y push de la rama (manual).
