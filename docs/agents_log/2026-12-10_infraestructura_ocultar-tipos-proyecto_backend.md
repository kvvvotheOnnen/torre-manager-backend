# 2026-12-10 - Ocultar tipos de condominio Casas y Mixto en creación (Backend)

## Contexto

Se restringe la creación de proyectos a los tipos Torres y Edificio. Los tipos
Casas y Mixto dejan de estar disponibles para nuevos proyectos, manteniéndose
en el dominio para compatibilidad con datos existentes y lectura/edición.

Verificación previa: no existen proyectos con tipo `casas` o `mixto` en local,
staging ni producción.

Rama: `feature/koke/cambios-infraestructura/2026-12-10`.

## Cambios realizados

- `TipoCondominio`:
  - `creables()` devuelve solo Torres y Edificio.
  - `puedeCrearse()` permite consultar la restricción desde dominio y UI.
- Requests:
  - `CrearProyectoRequest` restringe `tipo_condominio` a los tipos creables.
  - `GuardarPasoProyectoBorradorRequest` aplica la misma restricción.
- Casos de uso:
  - `CrearProyectoYAsignarAdministradoresUseCase` rechaza tipos no creables.
  - `GuardarPasoProyectoUseCase` rechaza cambiar un borrador a un tipo no creable.
- Tests:
  - Nuevo `TiposCondominioCreacionTest` con creación/borrador rechazados para
    `casas` y `mixto`, y verificación de la lista de tipos creables.
  - Test de cambio de tipo en borrador actualizado de `casas` a `edificio`.

## Decisiones de diseño

- No se eliminan los casos `Casas` y `Mixto` del enum: siguen siendo válidos para
  leer, mostrar y editar proyectos existentes.
- `NormalizadorEstructuraProyecto` conserva el soporte para todos los tipos.
- La ruta legacy de infraestructura sigue creando proyectos con el tipo por
  defecto `torres`.
- Sin migraciones ni cambios de datos.

## Verificación

- Suite completa con `memory_limit=512M`: 403 pruebas aprobadas.
- `vendor/bin/pint --dirty` sin cambios pendientes.

## Pendientes

- Validar en staging tras el merge a `dev` que el wizard solo muestra Torres y
  Edificio y que la API rechaza `casas`/`mixto`.
- Si se quisiera volver a habilitar algún tipo, basta con actualizar
  `TipoCondominio::creables()`.
