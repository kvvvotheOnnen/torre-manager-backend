# 2026-12-10 — Solicitudes de residente: historial en PDF con gráficos (backend)

- **Branch:** `feature/koke/historial-solicitudes-residente/2026-12-10`, creada desde `feature/koke/historial-cambio-unidad/2026-12-10`.

## Contexto

El módulo de gestión de residentes (solicitudes de ingreso) recibe el mismo historial en PDF que los otros módulos:
- PDF diario y mensual automáticos.
- Recuperación de días o meses terminados.
- Vista previa en PDF de hoy.

Como todo PDF nuevo, incluye gráficos pertinentes a sus datos.

## Cambios

- **Dominio:**
  - `MovimientoSolicitudResidente`: recepción, aprobación o rechazo, con vínculo, origen, personas, mascotas y horas de respuesta.
  - `ReporteHistorialSolicitudesResidente`: totales, pendientes al cierre, respuesta promedio, rankings por vínculo y por origen, y actividad en el tiempo.
  - `HistorialSolicitudesResidenteGuardado`: la ruta del PDF es `reportes/{proyecto}/solicitudes_residente/{tipo}/{clave}.pdf`.
  - Contratos y seis casos de uso.
- **Datos:**
  - `ConsultaMovimientosSolicitudesResidente`:
    - recepciones por `created_at` y decisiones por `decidido_at`;
    - pendientes al cierre: recibidas antes del fin y sin decidir a esa hora;
    - eager loading y `withCount` de personas y mascotas.
  - `HistorialSolicitudesResidentePdfDompdf` arma el PDF:
    - **5 tarjetas:** recibidas, aprobadas, rechazadas, pendientes y respuesta promedio.
    - **4 gráficos:** aprobadas vs. rechazadas, recibidas por tipo de vínculo, recibidas por origen, y actividad por franja horaria o por día.
    - **Tabla:** los movimientos.
- **HTTP:** `HistorialSolicitudesResidenteController`, bajo `admin/solicitudes-residentes/historial-pdf`, con `puede:residentes.gestionar` (administrador y conserje). Los endpoints existentes del módulo no cambian.
- **Comando:** `reportes:generar-historial-solicitudes-residente`, programado a la 01:00 America/Santiago. Omite los proyectos con el módulo deshabilitado.

## Decisiones de diseño

- No hubo migración: la recepción y la decisión ya guardan su fecha.
- Una solicitud aparece el día que se recibió y otra vez el día que se decidió.
- El PDF solo muestra nombres; no incluye RUT, correos ni teléfonos.
- `SolicitudResidente` no usa `HasFactory`. Para no cambiar el modelo, los tests usan `SolicitudResidenteFactory::new()` y crean personas y mascotas con sus relaciones.

## Verificación

- `tests/Feature/HistorialSolicitudesResidenteTest.php`, 9 tests:
  - contenido, gráficos y respuesta promedio;
  - ausencia de RUT y correos;
  - pendientes al cierre;
  - comando diario y mensual, y `--force`;
  - vista previa;
  - recuperación, listado y descarga;
  - validaciones;
  - aislamiento por proyecto;
  - permisos.
- Un test unitario nuevo en `HistorialGraficosTest`.
- Suite completa: 510 tests OK. Pint aplicado.
- Se renderizó un PDF mensual de muestra a imagen.

## Pendientes

- Hay cuatro historiales con el mismo patrón. Conviene extraer una base común.
