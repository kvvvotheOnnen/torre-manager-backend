# 2026-12-10 — Reportes: gráficos en los PDF de historial (backend)

- **Branch:** `feature/koke/graficos-historial-pdf/2026-12-10`, creada desde `feature/koke/historial-quincho/2026-12-10`.

## Contexto

Los PDF de historial de paquetería y del quincho solo tenían tarjetas de resumen y la tabla de movimientos. Se pidieron 2 o 3 gráficos relevantes en cada uno. El cambio aplica al diario, al mensual y a la vista previa.

## Cambios

- **`EstilosPdfReporte`:**
  - Nuevos ayudantes `graficoColumnas` (columnas verticales) y `graficoBarras` (barras horizontales para rankings).
  - Si no hay datos, ambos muestran «Sin datos».
  - Se agregaron sus estilos CSS.
- **Dominio:**
  - `SerieTemporalMovimientos` cuenta los movimientos en el tiempo: 12 franjas de 2 horas en el diario y un valor por día en el mensual. También arma rankings.
  - `ReporteHistorialPaqueteria` suma `actividadEnElTiempo()` y `unidadesConMasIngresos()`.
  - `ReporteHistorialQuincho` suma `actividadEnElTiempo()` y `solicitudesPorEspacio()`.
- **Sección «Gráficos»** en cada PDF, entre el resumen y la tabla:
  - **Paquetería:**
    - Ingresos vs. retiros (barra comparativa existente).
    - Movimientos por franja horaria (diario) o por día (mensual).
    - Top 5 de unidades con más paquetes recibidos.
  - **Quincho:**
    - Solicitudes aprobadas vs. rechazadas.
    - Movimientos por franja horaria o por día.
    - Solicitudes por espacio.

## Decisiones de diseño

- Los gráficos se dibujan con tablas HTML/CSS. dompdf no ejecuta JavaScript y su soporte de SVG es limitado, así que es el mismo enfoque que ya usa la barra comparativa del reporte de gasto común.
- Las agregaciones viven en el dominio y no usan el framework. El generador PDF solo las dibuja.

## Verificación

- Tests unitarios en `tests/Unit/Reportes/HistorialGraficosTest.php`:
  - franjas horarias;
  - días de febrero y de diciembre;
  - ranking y orden por espacio;
  - reporte vacío.
- Los tests feature verifican los títulos de los gráficos, las franjas esperadas y «Sin datos» en un día vacío.
- Suite completa: 490 tests OK. Pint aplicado.
- Se renderizó un PDF mensual de muestra a imagen para revisar la legibilidad de los gráficos.

## Pendientes

- Revisión visual del usuario con datos locales reales.
