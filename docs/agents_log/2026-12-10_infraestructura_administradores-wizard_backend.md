# 2026-12-10 - Administradores en wizard de creación de proyecto (Backend)

## Contexto

En el paso de administradores del wizard se permite crear cuentas nuevas y
anexar administradores existentes. Por decisión de producto, las cuentas nuevas
y los anexados se procesan **solo al finalizar el último paso**, dentro de una
transacción, para no dejar cuentas ni membresías si el proyecto se cancela.

Rama: `feature/koke/cambios-infraestructura/2026-12-10`.

## Cambios realizados

- `GuardarPasoProyectoBorradorRequest`:
  - `admin_ids` con máximo 8.
  - Nuevo `administradores_nuevos` con `nombre`, `correo` (email único y
    distinto dentro del arreglo) y `password` (mínimo 8).
- `GuardarPasoProyectoUseCase`:
  - Acepta `administradoresNuevos`.
  - En finalización, ejecuta todo en una transacción:
    - Crea las cuentas nuevas reutilizando `CrearAdministradorUseCase` y las
      asocia al proyecto borrador.
    - Une IDs nuevos y existentes, valida 1..8.
    - Guarda estructura/módulos/administradores.
    - Valida conteos y marca el proyecto como completo.
  - Si falla cualquier paso, se revierte todo (sin cuentas ni membresías).
  - Mantiene compatibilidad: si no se envían administradores en la finalización,
    usa los ya asociados al borrador.
- `CrearProyectoRequest` y `CrearProyectoYAsignarAdministradoresUseCase`:
  máximo 8 administradores en la creación directa.
- Nuevo test `FinalizarProyectoAdministradoresTest`: creación y anexado,
  rollback, máximo 8, correos duplicados y mínimo 1.

## Decisiones de diseño

- La creación de cuentas no ocurre al agregarlas en la UI: se difiere a la
  finalización y se hace de forma atómica.
- La edición de proyectos no se modifica (regla aplicada al wizard de creación).
- Los administradores existentes se siguen enviando por `admin_ids` y se
  sincronizan en la finalización.

## Verificación

- Suite completa con `memory_limit=512M`: 408 pruebas aprobadas.
- `vendor/bin/pint --dirty` sin cambios pendientes.

## Pendientes

- Validar en staging el flujo completo y el rollback al cancelar antes de
  finalizar.
