# 2026-12-10 · Reportes · Reportes automáticos de pagos de gastos comunes (backend)

- **Branch:** `feature/koke/reportes-automaticos-pagos-gc/2026-12-10` (desde `dev`)
- **Task:** 31

## Contexto
El PDF de pagos de gastos comunes (task 30) solo se generaba al vuelo. Ahora se pide guardarlo automáticamente, uno diario y otro mensual, en el almacenamiento de reportes (bucket S3 en el servidor).

## Cambios
- **`PeriodoPagos`**
  - Tiene dos constructores: `mensual(AAAA-MM, diaCorte, zona)` y `diario(AAAA-MM-DD, zona)`.
  - Expone `tipo()`, `clave()` y `esMensual()`; `diaCorte()` es null en el diario.
  - El encabezado del PDF se adapta según el tipo.
- **`ConsultarPagosGastoComunUseCase`**: separa `rango(tipo, clave)` y `consultar(rango)`; `execute` sigue siendo el mensual.
- **Casos de uso nuevos**
  - `GuardarReportePagosGastoComunUseCase`: idempotente, solo regenera con `forzar`.
  - `ListarReportesPagosGastoComunUseCase`: lee desde el almacén, sin tabla nueva.
  - `DescargarReportePagosGastoComunUseCase`.
  - Entidad `ReportePagosGuardado`, que también define la ruta de los archivos.
- **Rutas en el almacén**
  - `{prefijo}/{proyecto}/gastos-comunes/diario/AAAA-MM-DD.pdf`
  - `{prefijo}/{proyecto}/gastos-comunes/mensual/AAAA-MM.pdf`
  - `ReconciliarReportesS3` las ignora porque su patrón está anclado a `{prefijo}/{proyecto}/{fecha}.pdf`.
- **Comando `reportes:generar-pagos-gastos-comunes`**
  - Opciones: `--tipo`, `--fecha`, `--periodo`, `--proyecto` y `--force`.
  - Guarda el diario de ayer y, si hoy es el día de corte del proyecto, el mensual que cierra hoy.
  - Omite los proyectos con `gastos_comunes` en `modulos_deshabilitados`.
  - Un proyecto que falla se registra con `Log` y no detiene al resto.
  - Se programa a las 00:20 hora de Santiago (`routes/console.php`).
- **Endpoints** (`puede:reportes.gastos_comunes` + `modulo:gastos_comunes`)
  - `GET admin/reportes/gastos-comunes/guardados`
  - `GET admin/reportes/gastos-comunes/guardados/{tipo}/{clave}/descargar`, que responde 404 si el archivo no existe.

## Configuración S3
- El disco `reportes` ya soporta S3 con `REPORTES_DRIVER=s3` y `REPORTES_AWS_*`; si estas están vacías, hereda las `AWS_*`.
- En local se usa `REPORTES_DRIVER=local`, sin bucket. Es lo esperado en desarrollo.
- Falta verificar la configuración en el servidor.

## Verificación
- `ReportesGuardadosPagosGastoComunTest`: 12 tests. Cubren:
  - período diario;
  - comando en un día común y en el día de corte;
  - corte personalizado;
  - idempotencia y `--force`;
  - módulo deshabilitado y tipo inválido;
  - lista ordenada, descarga y 404;
  - aislamiento entre proyectos;
  - 403.
- Suite completa: 459 tests OK. Pint OK.
- `schedule:list` muestra la tarea a las 00:20 de Santiago.
- Ejecución manual en local: se guardaron 6 PDF (diario y mensual de 3 proyectos).

## Pendientes
- Verificar S3 en el servidor: `REPORTES_DRIVER=s3`, bucket, región y permisos de escritura en `reportes/`.
