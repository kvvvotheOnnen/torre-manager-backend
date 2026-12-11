# 2026-12-10 — Cambio de unidad: historial en PDF con gráficos (backend)

- **Branch:** `feature/koke/historial-cambio-unidad/2026-12-10`, creada desde `feature/koke/graficos-historial-pdf/2026-12-10`.

## Contexto

El módulo de cambio de unidad de residente recibe el mismo historial en PDF que paquetería y quincho:
- PDF diario y mensual automáticos.
- Recuperación de días o meses terminados.
- Vista previa en PDF de hoy, que no se guarda.

Desde esta tarea, todo PDF nuevo debe incluir gráficos pertinentes a sus datos.

## Cambios

- **Dominio:**
  - `MovimientoCambioUnidad`, con entradas, salidas, reasignaciones y agrupaciones afectadas.
  - `ReporteHistorialCambioUnidad`, con totales, movimientos por tipo, actividad en el tiempo y ranking de agrupaciones.
  - `HistorialCambioUnidadGuardado`: la ruta del PDF es `reportes/{proyecto}/cambio_unidad/{tipo}/{clave}.pdf`.
  - Contratos y seis casos de uso: consultar, guardar, recuperar, listar, descargar y vista previa.
- **Datos:**
  - `ConsultaMovimientosCambioUnidad` lee `historial_cambios_unidad_residente` sobre `created_at` y traduce el json `datos` de mover, liberar y anexar. Tolera json incompleto.
  - `HistorialCambioUnidadPdfDompdf` arma el PDF:
    - **Tarjetas:** cambios, liberaciones, anexos y reasignaciones.
    - **4 gráficos:** entradas vs. salidas de ocupantes, movimientos por tipo, actividad por franja horaria o por día, y top 5 de agrupaciones con más cambios.
    - **Tabla:** los movimientos.
- **HTTP:** `HistorialCambioUnidadController`, bajo `admin/cambio-unidad/historial-pdf`, con la capacidad existente `residentes.ver_historial_unidad`. Hoy la tienen el administrador y el superadmin.
- **Comando:** `reportes:generar-historial-cambio-unidad`, programado a las 00:50 America/Santiago. Omite los proyectos con el módulo `cambio_unidad_residente` deshabilitado.

## Decisiones de diseño

- No hubo migración: todos los eventos del historial guardan su fecha.
- El PDF muestra solo nombres; no incluye RUT ni correos.
- Se reutilizan los ayudantes de gráficos (`EstilosPdfReporte`) y `SerieTemporalMovimientos`.
- Se mantiene el patrón copiado de los otros historiales.

## Verificación

- `tests/Feature/HistorialCambioUnidadTest.php`, 9 tests:
  - contenido y gráficos del PDF;
  - ausencia de RUT;
  - comando diario y mensual, y `--force`;
  - tolerancia a datos incompletos;
  - vista previa;
  - recuperación, listado y descarga;
  - validaciones;
  - aislamiento por proyecto;
  - permisos.
- Un test unitario nuevo de las agregaciones en `HistorialGraficosTest`.
- Suite completa: 500 tests OK. Pint aplicado.
- Se renderizó un PDF mensual de muestra a imagen para revisar los gráficos.

## Pendientes

- Hay tres historiales con el mismo patrón (paquetería, quincho y cambio de unidad). Conviene extraer una base común en una tarea aparte.
