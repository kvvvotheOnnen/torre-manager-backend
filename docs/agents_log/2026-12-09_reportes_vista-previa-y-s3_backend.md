# 2026-12-09 - Reportes diarios: vista previa efímera y flujo S3 (Backend)

## Contexto

Se ajusta el módulo de reportes para separar dos flujos:

- **Oficial**: el scheduler genera el reporte del día cerrado y lo guarda en el almacenamiento (S3 en despliegues). Es la fuente de verdad histórica.
- **Vista previa**: el administrador consulta el movimiento del día en curso mediante un PDF efímero que no se persiste ni se guarda en S3.

Antes, la API permitía generar un "reporte oficial" del día actual, lo que producía reportes parciales y hacía que el scheduler omitiera la regeneración al cierre por idempotencia.

## Cambios realizados

- `GenerarVistaPreviaReporteUseCase`: nuevo caso de uso que agrega el día y genera el PDF parcial sin tocar repositorio ni almacén.
- `GeneradorPdfReporteInterface` / `ReportePdfDompdf`: parámetro `parcial`; el PDF parcial indica "Reporte parcial del día (en curso)" y la hora de corte.
- `ReporteDiarioAdminController`:
  - Nuevo `vistaPrevia` (`GET .../{fecha}/vista-previa`), solo para el día actual.
  - `generar` ahora rechaza el día actual (422) y en fechas pasadas solo recupera desde el almacenamiento.
  - `descargar` en fechas pasadas recupera metadata desde el PDF si falta el registro.
- `routes/api.php`: ruta `vista-previa` bajo `puede:reportes.generar`.
- Robustez:
  - Una regeneración fallida ya no sobrescribe un reporte válido (`ruta`, `datos`, `generado_at`).
  - El guardado reintenta la actualización ante una colisión de unicidad por generación concurrente.
  - Validación de fecha de calendario real en controlador y comandos.

## Decisiones de diseño

- La vista previa es efímera: reduce complejidad, evita residuos en S3 y garantiza que el reporte oficial no se contamine.
- Los reportes históricos se sirven por proxy del backend (lee el objeto de S3 y lo entrega), manteniendo autorización centralizada.
- La recuperación histórica no reconstruye datos: solo valida y publica un PDF ya existente.

## Verificación

- `php artisan test --filter=ReportesDiariosTest`: 13 pruebas aprobadas (88 aserciones).
- `vendor/bin/pint --dirty`: sin cambios pendientes.
- Se agregaron pruebas de vista previa sin persistencia, rechazo del día actual, descarga con recuperación desde almacenamiento y preservación del reporte válido ante fallo de regeneración.

## Pendientes

- Configurar bucket privado y credenciales de reportes en producción.
- Definir política de retención/lifecycle para los PDFs históricos.
- Mantener el scheduler con `--force` deshabilitado: el flujo oficial solo genera fechas cerradas.

## Ajuste posterior: disco `reportes` compatible con S3 de dev

- El disco `reportes` usaba `storage_path('app/reportes')` como `root` también en S3. Laravel interpreta `root` como prefijo de keys, por lo que los objetos habrían quedado bajo un prefijo absoluto dependiente del servidor.
- Ahora el `root` es condicional: `''` con `REPORTES_DRIVER=s3` y `storage_path('app/reportes')` en local, preservando los PDFs locales existentes.
- Se agregó fallback a la configuración general `AWS_*` para `bucket`, `url`, `endpoint` y `use_path_style_endpoint` (además de `key`, `secret` y `region`). Así dev puede reutilizar su bucket y credenciales existentes con solo definir `REPORTES_DRIVER=s3`.
- Decisión: selección explícita del driver vía `REPORTES_DRIVER`; no se autoactiva S3 por presencia de `AWS_BUCKET`.
- Verificación local: `ReportesDiariosTest` (13 pruebas), Pint y comprobación de `config('filesystems.disks.reportes')` en modo local y con `REPORTES_DRIVER=s3`.
- Pendiente: al mergear a `dev`, agregar `REPORTES_DRIVER=s3` al `.env`, recrear `app-staging` y `scheduler-staging`, ejecutar `config:cache` y validar escritura/lectura en el bucket antes de la prueba end-to-end.

