# 2026-12-09 - Gastos Comunes - Multas por unidad (Backend)

## Contexto

Se implementó el módulo de multas por unidad dentro de gasto común: creación, listado, eliminación con historial, inclusión en la generación de boletas y pago opcional gasto común / gasto común + multa.

Rama: `feature/koke/gastos-comunes-multas/2026-12-09`

## Cambios realizados

- Migraciones:
  - `gastos_comunes_multas` (multa, motivo, estado, auditoría).
  - `gastos_comunes_boletas_multas` (presentaciones por boleta, orden y estado).
  - Columnas `incluye_multas`, `monto_multas` y `multa_ids` en `gastos_comunes_pagos`.
- Modelos Eloquent: `MultaGastoComun`, `BoletaGastoComunMulta` y relaciones en boleta, pago, proyecto y unidad.
- Dominio: entidad `MultaGastoComun`, `UnidadMulta`, enum `EstadoMultaGastoComun`, excepción de multa y casos de uso de crear/listar/eliminar/unidades.
- Repositorio: CRUD de multas, búsqueda de unidades, inclusión en generación, traslado de la multa a la boleta nueva, recálculo al eliminar, estado de cuenta sin doble conteo y pago con multas.
- Pago: `IniciarPagoGastoComunUseCase` recibe `incluir_multas`; valida obligatoriedad desde la cuarta presentación y guarda snapshot de multas en el pago.
- API admin: `GET /admin/gastos-comunes/unidades`, `GET /multas`, `GET /multas/historial`, `POST /multas`, `DELETE /multas/{multa}`.
- Capacidad `gastos.gestionar_multas` en `config/capacidades.php` y `config/modulos.php`.

## Decisiones de diseño

- `total_mes` y `total_a_pagar` siguen siendo solo el gasto común; la multa es un adicional pagable. Esto evita duplicar la deuda en boletas pendientes y en el estado de cuenta.
- La multa pendiente se re-presenta en la boleta más reciente y se retira de la boleta pendiente anterior.
- La opción “solo gasto” existe en las presentaciones 1 a 3; desde la cuarta presentación el pago debe incluir la multa.
- Solo se permite eliminar multas pendientes; las pagadas se bloquean. Si hay un pago en curso que incluye la multa, también se bloquea.
- Las multas eliminadas se conservan con auditoría y se exponen en el historial.

## Verificación

- `php artisan test --filter=GastosComunes`: 34 pruebas aprobadas.
- `vendor/bin/pint --dirty`: aplicado.
- Suite completa: 342 aprobadas; los 29 errores restantes corresponden a permisos del directorio `storage/framework/testing` del entorno local, ajenos a este cambio.

## Ajuste posterior: rango de monto de la multa

- `CrearMultaGastoComunRequest` ahora exige `monto` entre `100` y `10.000.000` CLP.
- `GastosComunesRepository::crearMulta` valida el mismo rango y lanza `MultaGastoComunInvalidaException::becauseMontoFueraDeRango`.
- Migración `2026_12_09_000008_add_monto_range_to_gastos_comunes_multas` agrega en PostgreSQL el constraint `gastos_comunes_multas_monto_range_check CHECK (monto >= 100 AND monto <= 10000000)`. En SQLite (tests) se omite porque no permite agregar constraints a tablas existentes.
- Se verificó la data existente antes de migrar: no había multas fuera de rango.
- Test añadido: `0`, `99` y `10.000.001` se rechazan; `100` y `10.000.000` se aceptan.
- Verificación: `php artisan test --filter=GastosComunes` con 35 pruebas aprobadas y `vendor/bin/pint --dirty` sin cambios.

## Pendientes

- Evaluar si se requiere pago de multa fuera de una boleta pendiente.
- Evaluar notificación al residente al crear una multa.
