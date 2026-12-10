# 2026-12-10 · Reportes · Métricas en el PDF de pagos de gastos comunes (backend)

- **Branch:** `feature/koke/metricas-reporte-pagos-gc/2026-12-10` (desde `dev`)
- **Task:** 32

## Contexto
Se pidió ver un reporte mensual completo, con métricas estandarizadas, y dejar un PDF de prueba con datos falsos como reporte de octubre de Vanguardia Center en el S3 de staging. Además, el reporte mensual debe seguir la lógica del reporte diario de operaciones: lo cerrado se recupera y lo abierto es vista previa.

## Cambios
- **Métricas**
  - Nueva entidad `MetricasPagosGastoComun`.
  - `ConsultaPagosGastoComunInterface::metricas()` calcula:
    - **Base:** unidades con boleta en el período del mes. Si no hay boletas, todas las unidades del proyecto.
    - **Pagaron:** unidades de la base con un pago aprobado dentro de la ventana. Sin pago = base − pagaron.
    - **Multadas:** unidades con una multa vigente en el período (creada antes del fin, y no eliminada ni pagada antes del inicio).
    - **Multadas que pagaron:** las que tienen `pagada_at` dentro de la ventana.
- **Formato del PDF**
  - El trait `EstilosPdfReporte` suma `tarjetasMetricas()` y `barraComparativa()`, reutilizables por cualquier reporte.
  - El PDF de pagos queda en este orden: encabezado, Resumen, Métricas del período (tarjetas y dos barras), Detalle de pagos.
- **Recuperar o vista previa**
  - `ObtenerReportePagosGastoComunUseCase` reemplaza a `ExportarPagosGastoComunPdfUseCase`. Según el período:
    - **cerrado:** devuelve solo el PDF guardado; si no existe, `ReportePagosNoEncontradoException` (404);
    - **en curso:** genera una vista previa parcial con aviso visible y sin guardarla;
    - **futuro:** 422.
  - La respuesta incluye la cabecera `X-Reporte-Parcial`.
- **Comando `reportes:demo-pagos-gastos-comunes {proyecto} {periodo} {--force}`**
  - Arma en memoria un reporte con datos falsos deterministas sobre las unidades reales del proyecto.
  - Lo guarda en la ruta mensual del disco `reportes`.
  - No escribe en la base de datos, no usa Faker y no corre en producción.

## Verificación
- Tests nuevos y ajustados en `ReportePagosGastoComunTest` y `ReportesGuardadosPagosGastoComunTest`:
  - métricas con base de boletas, base sin boletas y multas vigentes, eliminadas o pagadas;
  - mes en curso parcial y sin guardar, mes cerrado guardado, mes cerrado sin archivo (404) y mes futuro (422);
  - comando demo: crea el archivo, respeta `--force`, se bloquea en producción y no toca la base.
- Suite completa: 465 tests OK. Pint OK.
- PDF de prueba de octubre 2026 (Vanguardia Center) generado en local y revisado: 231 pagos falsos, 231 de 304 unidades pagaron, 24 multadas (15 pagaron la multa), 5 páginas.

## PDF de prueba en el S3 de staging
- Subido por SSH a través del contenedor `app-staging`, con `Storage::disk('reportes')->put()`, en `reportes/1/gastos-comunes/mensual/2026-10.pdf`. En staging el proyecto 1 es Vanguardia Center.
- No existía antes. Después de subirlo, el tamaño y el hash coinciden con el PDF generado en local.
- Se borraron los archivos temporales en el servidor y en el contenedor. No se mostraron ni se modificaron secretos ni configuración.
- Staging lo lista (`ListarReportesPagosGastoComunUseCase`) y lo descarga bien (`DescargarReportePagosGastoComunUseCase`).
- No hizo falta cambiar código para la subida.

## Pendientes
- Merge a dev cuando el usuario lo pida. Recién entonces "Descargar reporte" de octubre usará este archivo; mientras tanto, se descarga desde "Reportes guardados".
