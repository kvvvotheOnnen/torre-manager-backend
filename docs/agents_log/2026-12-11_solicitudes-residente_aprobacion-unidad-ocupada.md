# 2026-12-11 - Solicitudes de residente: aprobación bloqueada si la unidad está ocupada

- **Branch:** `feature/koke/aprobacion-unidad-ocupada/2026-12-11` (desde `dev`).

## Contexto
En dev se aprobaron dos solicitudes de autorregistro de propietario para la misma unidad. Al aprobar la segunda, el propietario anterior quedó dado de baja sin aviso: `AsignarVinculoUnidadUseCase` cierra el propietario o arrendatario activo con `cerrarActivosDeTipo`. La verificación de disponibilidad solo se aplicaba a las solicitudes de unidad adicional (origen propietario). Decisión del usuario: bloquear y avisar.

## Cambios
`AprobarSolicitudUseCase`:
- La regla `DisponibilidadUnidad::estaDisponible` se aplica a toda solicitud de propietario o arrendatario, sea cual sea su origen.
- **Propietario:** se bloquea si la unidad ya tiene un propietario activo.
- **Arrendatario:** se bloquea si la unidad ya tiene ocupación activa (arrendatario, residente o familiar). Un propietario no impide el arriendo.
- Responde 422 con un mensaje que indica liberar la unidad desde Cambio de unidad. La solicitud queda pendiente.
- El vínculo «residente» no es solicitable y sigue permitiendo varios activos.

`SolicitudResidenteTest`:
- `test_aprobar_propietario_cierra_el_anterior` se reemplazó por `test_aprobar_propietario_con_unidad_ocupada_falla_sin_reemplazar`.
- Nuevo `test_aprobar_arrendatario_con_unidad_arrendada_falla_sin_reemplazar`.
- Nuevo `test_aprobar_arrendatario_en_unidad_con_propietario_es_permitido`.
- Nuevo helper `vincular()`.

## Decisiones
- Se reutiliza la regla única de `DisponibilidadUnidad`, sin consultas nuevas.
- `AsignarVinculoUnidadUseCase` no se modificó: el reemplazo explícito sigue disponible para los flujos administrativos que lo usan a propósito.
- Frontend sin cambios: el repositorio ya convierte el `message` de un 422 en `ServerFailure` y la pantalla lo muestra en un SnackBar.

## Verificación
- Sin el cambio fallan los 2 tests de bloqueo; con él pasan.
- `SolicitudResidenteTest`: 15 tests pasan.
- Suite completa: 516 tests pasan.
- Pint sin observaciones.

## Pendientes
- Los datos de dev afectados (la unidad quedó con el segundo propietario) no se tocaron; se corrigen desde Cambio de unidad si corresponde.
- Evaluar que el asistente de registro oculte o advierta las unidades ocupadas según el tipo de vínculo.
