# 2026-12-10 - Solicitud de unidad adicional por un propietario (Backend)

## Contexto

Task 29. Rama: `feature/koke/alternar-proyecto-dashboard/2026-12-10`.
Un propietario registrado no tenía cómo pedir otra unidad: el registro público
(`POST registro/solicitud`) crea una cuenta nueva y rechaza correos existentes.
Se reutiliza el módulo `solicitudes_residente` para que el administrador del
proyecto destino decida. Sin cambios de base de datos.

## Cambios realizados

- **Regla única de disponibilidad** (`Acceso`):
  - `VinculoUnidadRepository`: `estaDisponiblePara`, `idsUnidadesDisponibles`
    (misma consulta privada) y `esPropietarioDeAlgunaUnidad`.
  - Nuevo servicio `DisponibilidadUnidad`: propiedad → sin propietario actual;
    arriendo → sin ocupación actual (arrendatario/residente/familiar), aunque
    tenga dueño. Otros tipos no son solicitables (fail-safe).
- **Casos de uso** (`SolicitudesResidente`): `ListarProyectosSolicitudUnidadUseCase`,
  `ListarUnidadesDisponiblesUseCase` y `SolicitarUnidadAdicionalUseCase`.
  Validan: propietario vigente, separación de roles, proyecto completo con el
  módulo `solicitudes_residente` habilitado, unidad del proyecto, unidad
  disponible, un solo arriendo activo y sin solicitud pendiente duplicada.
- Nuevo origen `OrigenSolicitud::Propietario`; repositorio con
  `crearParaUsuarioExistente` y `existePendiente`;
  `RegistroResidenteRepository::moduloSolicitudesHabilitado`.
- `AprobarSolicitudUseCase`: para solicitudes de origen `propietario`, si la
  unidad ya no está disponible responde 422 y no reemplaza a nadie.
- Evento `SolicitudUnidadCreada` + listener `NotificarSolicitudUnidadCreada`
  (notificación en la app a los administradores del proyecto destino).
- Rutas `GET solicitudes-unidad/proyectos`,
  `GET solicitudes-unidad/proyectos/{id}/unidades?tipo=` y
  `POST solicitudes-unidad` (`SolicitudUnidadController`, `SolicitarUnidadRequest`).
- Capacidad `unidades.solicitar_adicional` (propietario) y función
  `solicitar_unidad` (ámbito `propio`, ruta `/residente/solicitar-unidad`).

## Decisiones de diseño

- Las rutas no usan `X-Proyecto-Id` ni `puede:`: el proyecto destino puede ser
  uno donde el usuario aún no es miembro. La autorización real (propietario
  vigente) vive en los casos de uso; la capacidad solo decide si se muestra la
  tarjeta del dashboard.
- Las unidades ocupadas no se solicitan: el administrador las libera con la
  herramienta existente. No hay traspasos en este flujo.
- El control al aprobar se limita al nuevo origen: el autoregistro mantiene su
  comportamiento actual (aprobar un propietario cierra al anterior, cubierto
  por `SolicitudResidenteTest`).
- Duplicado pendiente → 409 (igual que el registro); inválido → 422; no
  propietario → 403.

## Verificación

- Nuevo `tests/Feature/SolicitarUnidadAdicionalTest.php` (13 casos): flujo
  completo con aprobación y acceso al nuevo proyecto, listado por tipo, proyecto
  sin módulo, ocupante no propietario, usuario sin vínculo, unidad ocupada vía
  API, unidad de otro proyecto, arriendo duplicado, primer arriendo, tipo
  residente, duplicado pendiente, unidad ocupada antes de aprobar y función en
  el dashboard.
- Suite completa: 435 tests OK.

## Pendientes

- Prueba manual con datos de seed.
- Si el proyecto activo del usuario es uno donde no es propietario, la tarjeta
  no aparece (la capacidad se resuelve por proyecto activo).
- Push de la rama (manual).
