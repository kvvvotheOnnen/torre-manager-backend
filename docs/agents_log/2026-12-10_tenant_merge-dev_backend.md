# 2026-12-10 - Merge de alternar proyecto y solicitud de unidad a dev (Backend)

## Contexto

Integración a `dev` de la rama `feature/koke/alternar-proyecto-dashboard/2026-12-10`,
validada en local. Merge `--no-ff` sin conflictos: `dev` no había avanzado.

## Alcance

- Task 24: alternar entre proyectos desde el dashboard.
- Task 25: arrendatario con un solo arriendo y sin acceso tras liberar.
- Task 26: pantalla del residente sin unidad vinculada.
- Task 27: paquetería por capacidad y solo unidades vigentes.
- Task 28: Mi información con todas las unidades vigentes.
- Aviso de carnet antes de marcar el retiro de un paquete.
- Task 29: un propietario solicita otra unidad desde la app.
- Sin migraciones ni dependencias nuevas.

## Referencias

- `dev` pre-merge: `862bd3086834156fa1aa76e3231a030c33f68d09`
- Merge en `dev`: `fefc7af9d050892f92b2f482dc82ddef1056ad1c`
- Rama de respaldo local: `backup/dev-pre-alternar-proyecto-2026-12-10`

## Verificación

- Suite completa en contenedor: 435 pruebas aprobadas (2139 aserciones).
- Pint (`--test`) sobre los 40 archivos PHP del merge: sin observaciones.
- El contenido de `dev` tras el merge es idéntico al de la rama (44 archivos).

## Rollback

- Código: `git revert -m 1 fefc7af9d050892f92b2f482dc82ddef1056ad1c` sobre `dev` y push; si aún no se ha
  pusheado, `git reset --hard backup/dev-pre-alternar-proyecto-2026-12-10`.
- Base de datos: no requiere acciones (no hay migraciones).
- Staging: cambian `config/capacidades.php` y `config/funciones.php`; si la
  configuración está cacheada, el deploy debe regenerarla (`config:cache`).

## Pendientes

- Push manual de la rama de feature y luego de `dev` (dispara staging).
- Validar en staging los cambios de autorización (arrendatario único, acceso
  tras liberar, paquetería por capacidad) con datos reales.
