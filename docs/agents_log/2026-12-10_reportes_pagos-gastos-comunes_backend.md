# 2026-12-10 · Reportes · PDF mensual de pagos de gastos comunes (backend)

- **Branch:** `feature/koke/reporte-pagos-gastos-comunes/2026-12-10` (desde `dev`)
- **Task:** 30

## Contexto
El administrador necesita exportar en PDF los gastos comunes pagados de un mes. Los períodos de gasto común se cuentan desde un día de corte (27 por defecto): "Enero 2027" = 27/12/2026 al 26/01/2027.

## Cambios
- **Día de corte por proyecto**
  - Migración aditiva `dia_corte` (tinyint, default 27) en `gastos_comunes_configuraciones`.
  - Se propaga por modelo, entidad `ConfiguracionGastoComun::diaCorte()`, repositorio, request (`sometimes|integer|between:1,28`), serialización del controlador y `ComparadorCambiosGastoComun` (queda en el historial de cambios).
- **Dominio `src/Features/Reportes/Domain`**
  - `PeriodoPagos`: inicio inclusivo y fin exclusivo en hora local a partir de `AAAA-MM` y el día de corte; etiqueta ("Enero 2027") y rango legible.
  - `FilaPagoGastoComun`, `ReportePagosGastoComun` (con totales), `PeriodoReporteInvalidoException`.
  - Contratos `ConsultaPagosGastoComunInterface` y `GeneradorPdfPagosGastoComunInterface`.
  - Casos de uso `ConsultarPagosGastoComunUseCase` (lee el día de corte del proyecto) y `ExportarPagosGastoComunPdfUseCase`.
- **Datos**
  - `ConsultaPagosGastoComun`: pagos `aprobado` del proyecto con `pagado_en` en `[inicio, fin)` convertido a UTC, orden `pagado_en, id`, sin límite de filas.
  - `ReportePagosGastoComunPdfDompdf`: A4 vertical, encabezado, tabla y fila de totales; mensaje si no hay pagos.
  - Las funciones `tabla`, `css` y `clp` de `ReportePdfDompdf` pasan al trait compartido `EstilosPdfReporte`.
- **HTTP**
  - `GET /api/admin/reportes/gastos-comunes/{AAAA-MM}/pdf` con `puede:reportes.gastos_comunes` y `modulo:gastos_comunes`; devuelve el PDF como adjunto `pagos-gastos-comunes-AAAA-MM.pdf`. No se guarda en disco.
  - Capacidad `reportes.gastos_comunes` para el administrador, mapeada al módulo `reportes`.
- **phpunit.xml:** `memory_limit=512M`; dompdf superaba los 128M al correr la suite completa (ya registrado en una bitácora anterior).

## Decisiones
- Gasto común = `monto - monto_multas`: cada pago cubre una sola boleta y las multas solo se pagan junto con ella.
- El período se filtra por fecha de pago (no por el período de la boleta), según lo pedido.
- El PDF se genera al vuelo, como la vista previa del reporte diario.

## Verificación
- `ReportePagosGastoComunTest`: 12 tests (bordes de la ventana, cambio de año, solo aprobados, orden, otro proyecto, corte configurable, totales, PDF, 403 por rol y por módulo deshabilitado, período inválido, guardar y leer `dia_corte`).
- Suite completa: 447 tests OK. Pint sobre los archivos tocados.

## Pendientes
- Prueba manual con datos reales tras `php artisan migrate`.
