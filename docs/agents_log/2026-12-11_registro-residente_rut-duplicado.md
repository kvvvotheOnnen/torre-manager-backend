# 2026-12-11 - Registro de residente: RUT duplicado devolvía error 500

- **Branch:** `feature/koke/registro-rut-duplicado/2026-12-11` (desde `dev`).

## Contexto
En dev, un autorregistro de residente fallaba en el último paso con «ha ocurrido un error en el servidor». El log mostraba `duplicate key value violates unique constraint "usuarios_rut_unique"` en `RegistroResidenteRepository::crearCuentaYSolicitud()`. El RUT del residente principal ya estaba registrado.

## Causa
- `RegistrarSolicitudResidenteUseCase` valida duplicados con el RUT normalizado por `Rut::desde()->valor()`, que va sin puntos (`12345678-5`).
- El repositorio guardaba el RUT tal como venía del formulario, con puntos (`12.345.678-5`).
- `existeRut()` comparaba por igualdad exacta. Como los formatos no coincidían, nunca detectaba el duplicado. El `INSERT` violaba el índice único y la excepción sin capturar terminaba en un 500.

## Cambios
`RegistroResidenteRepository`:
- `existeRut()` compara sin puntos ni espacios y en mayúsculas. Así detecta también los RUT ya guardados con formato, sin migrar datos.
- `crearCuentaYSolicitud()` guarda el RUT normalizado en `usuarios` y en `solicitud_residente_personas`, igual que conserjes y empleados.
- Respaldo: una `UniqueConstraintViolationException` se traduce en un 422 por RUT o un 409 por correo, para cubrir registros simultáneos.
- `existeEmail()` compara sin distinguir mayúsculas. El correo se sigue guardando como se escribió, porque el login compara el correo exacto.

Tests nuevos en `RegistroResidenteTest`:
- RUT existente guardado con puntos;
- RUT con puntos en el formulario;
- RUT guardado normalizado;
- correo existente con otras mayúsculas.

## Decisiones
- No se migran los RUT existentes con puntos: la comparación tolerante los cubre. Una normalización de datos históricos sería una fase aparte.
- El correo no se pasa a minúsculas al guardarlo, para no romper el login, que compara el correo exacto.

## Verificación
- Sin la corrección fallan 3 de los tests nuevos, incluido el caso de dev; con ella pasan.
- `RegistroResidenteTest`: 14 tests pasan.
- Suite completa: 514 tests pasan.
- Pint sin observaciones.

## Pendientes
- Decidir qué hacer al aprobar un segundo propietario de una unidad que ya tiene uno activo. Hoy se cierra el vínculo del anterior sin aviso (`AsignarVinculoUnidadUseCase`).
- La lista de ocupantes de «Cambio de unidad» excluye propietarios por diseño (`TipoVinculo::esOcupacion()`).
- Evaluar si el login debe aceptar el correo sin distinguir mayúsculas.
