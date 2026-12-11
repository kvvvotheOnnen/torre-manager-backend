# 2026-12-11 - Reportes: historial de gasto común por unidad (vista previa PDF)

- **Branch:** `feature/koke/historial-gc-unidad-pdf/2026-12-11` (desde `dev`).

## Contexto
El administrador necesita un PDF, generado en el momento, con el historial de cobros y pagos de gasto común de una unidad, de hasta 3 años. Es una vista previa, como la del reporte diario: no se guarda en S3 ni en disco.

## Cambios
**Dominio** (`src/Features/Reportes/Domain`):
- Entidades `PagoMovimientoGastoComun`, `MovimientoGastoComunUnidad` y `ReporteHistorialGastoComunUnidad`.
  - Métricas: emitido (cargos del mes, sin saldo arrastrado), pagado, deuda actual (total de la última boleta si está pendiente), periodos pagados y pendientes, % al día, multas, intereses, serie mensual y composición de cobros.
- Contratos `ConsultaHistorialGastoComunUnidadInterface` y `GeneradorPdfHistorialGastoComunUnidadInterface`.
- `VistaPreviaHistorialGastoComunUnidadUseCase`:
  - por defecto, los últimos 12 meses;
  - valida el formato `AAAA-MM`, el orden, que no haya meses futuros y el tope de 36 meses contando el actual;
  - no usa el almacén de reportes.
- Excepciones `RangoHistorialInvalidoException` (422) y `UnidadReporteNoEncontradaException` (404).

**Datos:**
- `ConsultaHistorialGastoComunUnidad`: boletas de periodos en estado `generado` y pagos `aprobado`. La unidad debe pertenecer al proyecto. Las fechas de pago se pasan a la zona de reportes.
- `HistorialGastoComunUnidadPdfDompdf`:
  - tarjetas de resumen;
  - columnas del monto emitido por mes (en rojo los meses pendientes);
  - barra de pagados frente a pendientes;
  - barras de composición de cobros;
  - tabla por periodo con fecha, monto y medio de pago.
  - Sin RUT ni nombres.
- `EstilosPdfReporte`: `graficoColumnas` y `graficoBarras` aceptan un formateador de valores opcional; `graficoColumnas` también acepta un marcador de alerta por columna y una nota. Los usos existentes no cambian.

**HTTP:**
- `GET /api/admin/reportes/gastos-comunes/unidades`: reutiliza el listado de unidades existente.
- `GET /api/admin/reportes/gastos-comunes/unidades/{unidad}/historial-pdf?desde&hasta`, con el controlador delgado `HistorialGastoComunUnidadController`.
- Ambas rutas están en el grupo `puede:reportes.gastos_comunes` + `modulo:gastos_comunes`.

**Tests:**
- `HistorialGastoComunUnidadTest` (7):
  - contenido del PDF;
  - exclusión de periodos en borrador, fuera de rango y de otra unidad;
  - rango explícito;
  - 422 por tope, orden, formato y meses futuros;
  - 404 para una unidad de otro proyecto;
  - 403 para conserje y residente;
  - 403 con el módulo deshabilitado;
  - nada escrito en el disco de reportes.
- Unit test `ReporteHistorialGastoComunUnidadTest` (3).
- `DashboardMetricasTest::pagoReserva`: cada reserva de prueba recibe una fecha propia. Antes fallaba de forma intermitente por la restricción única `(instalacion_extra_id, fecha)` al reutilizar la instalación.

## Decisiones
- El tope se cuenta en meses calendario: 36 meses incluyendo el actual.
- La deuda actual es el `total_a_pagar` de la última boleta pendiente, porque las boletas arrastran el saldo impago como `saldo_anterior`.
- Solo se informan los periodos generados; los borradores no son cobros emitidos.
- No se agregó una capacidad nueva: se reutiliza `reportes.gastos_comunes` (solo administrador).

## Verificación
- Suite completa: 528 tests pasan.
- Se revisó visualmente un PDF de muestra de 36 meses (2 páginas).

## Pendientes
- Probarlo manualmente en dev con un proyecto que tenga periodos generados.
