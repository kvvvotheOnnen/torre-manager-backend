# 2026-12-10 — Paquetería: historial en PDF (backend)

- **Branch:** `feature/koke/historial-paqueteria/2026-12-10`

## Contexto

Se agrega a Paquetería una subcategoría **Historial**. Sus funciones:
- PDF diario y mensual de ingresos y retiros de paquetes, guardados automáticamente.
- Recuperación de días o meses ya terminados.
- Vista previa en PDF de los movimientos de hoy, que no se guarda.

Acceso: administrador y conserje.

## Cambios

- **Capacidad `paqueteria.ver_historial`:**
  - Se asigna a administrador y conserje en `config/capacidades.php`.
  - Se mapea al módulo `paqueteria` en `config/modulos.php`, para que `puede:` exija el módulo habilitado.
  - Se expone como acción `historial` de la función `paqueteria` en `config/funciones.php`.
- **Dominio** (`src/Features/Reportes/Domain`):
  - Entidades `MovimientoPaquete`, `ReporteHistorialPaqueteria` y `HistorialPaqueteriaGuardado`.
  - `PeriodoPagos::mesCalendario()`: rango del día 1 al día 1 del mes siguiente, con fin exclusivo.
  - Excepción `PeriodoReporteInvalidoException::porNoCerrado()`.
  - Contratos `ConsultaMovimientosPaqueteriaInterface` y `GeneradorPdfHistorialPaqueteriaInterface`.
  - Casos de uso: consultar, guardar (idempotente), recuperar, listar, descargar y vista previa.
- **Datos:**
  - `ConsultaMovimientosPaqueteria`: lee ingresos (`fecha_recepcion` y quien registró) y retiros (`fecha_retiro` y `retirado_por_nombre`) de `paquetes`, más los pendientes al cierre.
  - `HistorialPaqueteriaPdfDompdf`: usa `EstilosPdfReporte` y muestra el aviso de parcial en la vista previa.
- **HTTP:** `HistorialPaqueteriaController`, bajo `admin/paqueteria/historial`:
  - `GET /`, con `?tipo=` opcional.
  - `GET {tipo}/{clave}/descargar`.
  - `POST {tipo}/{clave}/recuperar`.
  - `GET vista-previa`: devuelve un PDF `inline` con `X-Reporte-Parcial: 1`.
- **Comando programado:** `reportes:generar-historial-paqueteria`, a las 00:30 America/Santiago.
  - Guarda el diario de ayer y, el día 1, el mes anterior.
  - Omite proyectos con paquetería deshabilitada.
  - Opciones `--tipo`, `--fecha`, `--periodo`, `--proyecto` y `--force`.

## Decisiones de diseño

- **Sin tabla nueva:** la ruta `reportes/{proyecto}/paqueteria/{tipo}/{clave}.pdf` hace de metadato, igual que en los PDF de pagos de gasto común. Así no hace falta migración.
- **Recuperar solo períodos terminados:** hoy, el mes en curso y fechas futuras devuelven 422, porque el día en curso se consulta con la vista previa.
- **Mes calendario:** el mensual usa el mes calendario y no el día de corte de gasto común.

## Verificación

- `php artisan test --filter=HistorialPaqueteria`: 11 tests OK.
- Suite completa: 476 tests OK.
- Pint aplicado a los archivos modificados.

## Pendientes

- La retención de 90 días (`reportes.retencion_dias`) no se aplica a las subcarpetas de reportes, igual que en gasto común.
- `paquetes` no guarda quién entregó el paquete, solo el nombre de quien retira.
- El frontend se implementa en su propia rama (`feature/koke/historial-paqueteria/2026-12-10`).
