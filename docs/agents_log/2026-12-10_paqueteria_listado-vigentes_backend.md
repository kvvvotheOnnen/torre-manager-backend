# 2026-12-10 - Paquetería: listado por capacidad y vínculos vigentes (Backend)

## Contexto

Task 27. Rama: `feature/koke/arrendatario-unico-global/2026-12-10` (el usuario
pidió incluirla en la misma rama que la task 25).
Al revisar cómo se comportan los propietarios con varias unidades se detectaron
dos problemas en `PaqueteriaRepository::listar`.

## Hallazgos

- El residente veía paquetes de todas las unidades con las que tuvo vínculo
  alguna vez (sin filtro `es_actual`): quien dejaba una unidad seguía viendo los
  paquetes del nuevo ocupante.
- La visión total o propia se decidía por `usuarios.rol` (global): un usuario
  con rol global administrador y propietario en otro proyecto veía todos los
  paquetes de ese proyecto.

## Cambios realizados

- `PaqueteriaController::index` decide con `AutorizadorCapacidades`:
  `paqueteria.gestionar` en el proyecto activo → todo el proyecto; si no, solo
  lo propio.
- `ListarPaquetesUseCase::execute(usuarioId, proyectoId, gestionaProyecto)`.
- Repositorio: `listarDelProyecto()` y `listarDelResidente()` (unidades con
  vínculo vigente + paquetes dirigidos al usuario). Se elimina `listar()` y la
  dependencia de `usuarios.rol`.

## Decisiones de diseño

- Los paquetes dirigidos al usuario (`residente_id`) siguen visibles aunque ya
  no viva en la unidad: son suyos.
- El proyecto activo es obligatorio (lo exige el middleware `puede:`).
- Es la "migración explícita" de autorización del listado de paquetería que
  prevé AGENTS.md §2.5; registrar, editar y retirar no cambian.

## Verificación

- 3 tests nuevos en `PaqueteriaTest` (ex-ocupante, propietario con dos unidades,
  rol global staff como propietario). Contra el código anterior fallan 2 de
  ellos (los que reproducen el error); con el nuevo pasan.
- Suite completa: 418 OK.

## Pendientes

- Prueba manual con conserje y residente. Push (manual).
