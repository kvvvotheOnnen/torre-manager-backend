# 2026-12-02 - Merge de conserjes a dev

- Fecha: 2026-12-02
- Branch destino: `dev`
- Branch origen: `feature/koke/separacion-conserjes-multiproyecto/2026-12-02`
- Merge commit: `646af767cd36a9d3d26acc7ec004b3219e07b9cf`
- Respaldo de `dev` previo: tag `backup/dev-pre-conserjes-2026-12-02` en `8003964`
- Contexto: se integró en `dev` el ajuste de capacidades del administrador y la funcionalidad de registro de conserjes multi-proyecto para probarla en staging.

## Cambios realizados

- Merge `--no-ff` de la rama de conserjes sobre `dev`.
- Se verificó que el workflow de staging ya contaba con `< /dev/null` en los comandos de Docker Compose, por lo que no fue necesario modificarlo.
- Se conservaron los archivos de staging existentes en `dev`.
- No se agregaron migraciones ni dependencias.

## Verificación

- Tests dirigidos de conserjes, vínculos, capacidades y superadmin: 58 tests aprobados.
- Suite completa: 288 de 289 tests. Se mantiene la falla conocida de `AsistenteTest` por permisos del directorio local de almacenamiento, sin relación con el merge.
- Pint sin observaciones en los archivos modificados.
- Rutas de conserjes registradas correctamente.
- `git diff --check` sin errores.

## Rollback

- Si el merge no se ha publicado: mantener `dev` en el tag de respaldo.
- Si ya se publicó: revertir el merge con `git revert -m 1 646af767cd36a9d3d26acc7ec004b3219e07b9cf`.
- No hay cambios de esquema que revertir.

## Pendientes

- Push manual de `dev` por el usuario.
- Verificar staging y ejecutar `staff:auditar-mezclas` en el entorno.
