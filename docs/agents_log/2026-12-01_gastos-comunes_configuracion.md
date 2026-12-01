# 2026-12-01 — Gastos comunes: configuración y generación de boletas (task 15)

## Contexto

- **Branch:** `feature/koke/configuracion-gasto-comun/2026-12-01`
- La task 15 pide configurar el cobro de gasto común por tipo de unidad,
  definir el día de generación mensual, generar boletas con cron, notificar a
  los residentes y dejar registro de cambios.
- No se modificaron tablas existentes: se agregaron tablas nuevas.

## Cambios realizados

- Migraciones nuevas:
  - `gastos_comunes_configuraciones`
  - `gastos_comunes_tarifas_clasificacion`
  - `gastos_comunes_periodos`
  - `gastos_comunes_boletas`
  - `gastos_comunes_historial_cambios`
- Modelos Eloquent y relaciones en `Proyecto`, `ClasificacionUnidad`,
  `UnidadPrincipal`.
- Feature `Features\GastosComunes`:
  - Entidades de configuración, tarifas, período, boleta, historial y resumen
    de alícuotas.
  - Servicio `CalculadoraGastoComun` con prorrateo, fondo de reserva y
    redondeo a CLP.
  - Casos de uso de configuración, período, generación, historial y boletas
    del residente.
  - Repositorio Eloquent.
- API:
  - `GET/PUT /api/admin/gastos-comunes/configuracion`
  - `GET/PUT /api/admin/gastos-comunes/periodos/{periodo}`
  - `POST /api/admin/gastos-comunes/periodos/{periodo}/generar`
  - `GET /api/admin/gastos-comunes/historial`
  - `GET /api/residente/gastos-comunes/boletas`
- Capacidades nuevas: `gastos.configurar`, `gastos.generar`,
  `gastos.ver_historial`, mapeadas al módulo `gastos_comunes`.
- Comando `gastos:generar-boletas` y programación diaria a las 08:00 en
  `America/Santiago`.
- Evento `BoletaGastoComunGenerada` y listener de notificación con mensaje
  “Tu gasto común del mes … ya está disponible en la sección de gasto común!”.

## Decisiones de diseño

- Alícuota por clasificación, con una fila virtual “Estándar” para unidades sin
  clasificación.
- La generación exige que la suma de `alícuota × unidades` sea 100%.
- Los totales mensuales viven en el período; las tasas y alícuotas viven en la
  configuración.
- Los cargos individuales, saldo anterior e interés por mora quedan con
  columnas preparadas y valor 0 para una task posterior.
- La generación es idempotente por período y se puede ejecutar manualmente.
- Al generar se actualizan las tasas del período con la configuración vigente.

## Verificación

- `php artisan test --filter=GastosComunes`: 10 tests OK.
- `php artisan test`: 234/235. Falla
  `AsistenteTest::test_admin_puede_subir_un_pdf_a_su_proyecto` (422), no
  relacionada con este cambio.
- `vendor/bin/pint --dirty`: OK.
- No fue posible ejecutar migraciones contra PostgreSQL local porque el host
  `db` de Docker no estaba disponible.

## Pendientes

- Cargos individuales, lecturas, multas, uso de instalaciones, saldo e interés.
- Pago de boletas.
- Entrada visible de superadmin al módulo administrativo.
- Push manual de la rama.

## Ajuste posterior: historial con antes/después

- Se agregó `CambioCampoGastoComun` y el servicio
  `ComparadorCambiosGastoComun`.
- Guardar configuración o período ahora captura el estado anterior, compara
  campo por campo y registra solo los cambios reales.
- El historial guarda `antes`, `despues` y `cambios` dentro del JSON `datos`.
- Si no hay diferencias, no se crea una entrada nueva.
- El endpoint de historial expone `cambios` con etiqueta, antes, después y
  formato de presentación.
- Los registros antiguos sin `cambios` siguen funcionando.
- Tests nuevos de historial para configuración y período.
