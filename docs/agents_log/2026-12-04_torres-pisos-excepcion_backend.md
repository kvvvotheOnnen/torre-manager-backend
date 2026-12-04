# Pisos con excepción en proyectos tipo Torres (Backend)

- Fecha: 2026-12-04
- Branch: `feature/kvvvotheOnnen/torres-pisos-excepcion/2026-12-04`

## Contexto

El backend ya soportaba `pisos_excepcion` para agrupaciones distintas de manzana:
`NormalizadorEstructuraProyecto` valida y genera unidades para torres, bloques y
edificios, y solo rechaza excepciones en manzanas. La funcionalidad no había sido
expuesta en el wizard para proyectos tipo torres.

## Cambios realizados

- No se requirieron cambios de producción ni migraciones.
- Se agregó una prueba unitaria en `NormalizadorEstructuraProyectoTest` para una
  torre con piso excepcional, verificando identificadores con base en el nombre
  de la torre.
- Se agregó una prueba de feature en `SuperadminProyectoBorradorTest` que crea un
  proyecto tipo torres, guarda una torre con piso excepcional y verifica unidades
  e instalaciones extra.

## Decisiones de diseño

- Se mantiene el comportamiento existente: las unidades automáticas se generan
  primero y las unidades simples de excepción se agregan después.
- Las instalaciones extra de pisos excepcionales se persisten en el paso de
  instalaciones del wizard, igual que en el flujo de edificio.

## Verificación

- `php artisan test tests/Unit/NormalizadorEstructuraProyectoTest.php tests/Feature/SuperadminProyectoBorradorTest.php`:
  21 pruebas aprobadas, 91 aserciones.

## Pendientes

- Push manual de la rama (no realizado por el agente).
