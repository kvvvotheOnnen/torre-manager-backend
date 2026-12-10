# 2026-12-10 - Anexar residentes huérfanos a unidades vacías (Backend)

## Contexto

Nueva función dentro del módulo de cambio de unidad de residente para anexar
cuentas de residentes existentes que no tienen vínculo de unidad activo en
ningún proyecto. La rama de trabajo es `anexo-residentes-huerfanos`.

## Cambios realizados

- Capacidad `residentes.anexar` en `config/capacidades.php` y su relación con el
  módulo `cambio_unidad_residente` en `config/modulos.php`.
- Rutas nuevas:
  - `GET /api/admin/cambio-unidad/residentes-sin-unidad?email=...`
  - `POST /api/admin/cambio-unidad/anexar`
- Búsqueda global de candidatos por prefijo de correo, mínimo 3 caracteres y
  límite de resultados. Solo incluye usuarios con rol global residente o
  propietario, sin vínculo activo en `unidad_usuario` en ningún proyecto y sin
  membresía activa de administrador/conserje.
- `AnexarResidenteExistenteUseCase`:
  - Exige unidad del proyecto y sin ningún vínculo activo (incluido propietario).
  - Exige que el usuario siga siendo candidato y no sea staff.
  - Bloquea unidad y usuario dentro de la transacción y revalida.
  - Asegura membresía (propietario o residente según el tipo) y crea el vínculo.
  - Sincroniza el ocupante legacy cuando corresponde.
  - Registra historial `tipo=anexar` y emite `VinculoAsignado` después del commit.
- Tipo de vínculo limitado a propietario o arrendatario.
- Historial y reportes diarios reconocen `anexar` como “Anexo de residente” y
  generan el detalle legible correspondiente.

## Decisiones de diseño

- El candidato es un huérfano global: si tiene unidad activa en otro proyecto no
  aparece.
- La búsqueda requiere correo (prefijo) para evitar exponer el padrón completo.
- Solo se permiten unidades totalmente vacías, no solo sin ocupantes de un tipo.
- El backend no confía en la selección del frontend: revalida candidato y unidad.

## Verificación

- `AnexarResidenteHuerfanoTest`: 11 pruebas aprobadas.
- Suite completa ejecutada con `memory_limit=512M`: 399 pruebas aprobadas.
- `vendor/bin/pint --dirty` sin cambios pendientes.

## Pendientes

- Validar el flujo completo en staging luego del merge a `dev`.
- Definir si en el futuro se habilita la búsqueda por nombre/RUT además de correo.
