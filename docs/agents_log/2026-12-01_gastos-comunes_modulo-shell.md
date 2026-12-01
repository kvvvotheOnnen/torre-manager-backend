# 2026-12-01 — Gastos comunes: shell del módulo (task 14)

## Contexto

- **Branch:** `feature/koke/gastos-comunes/2026-12-01`
- La task 14 pide el módulo de gasto común accesible solo para
  administrador y superadministrador, con vista principal de métricas no
  disponibles y un panel lateral con Configuración, Historial de cambios y
  Visor de pagos.
- El módulo ya existía como `ModuloGeneral` y ya se exponía en el dashboard
  del administrador. No se agregaron endpoints ni lógica de cálculo.

## Cambios realizados

- `config/funciones.php`: la función de residente `gastos_comunes` ahora
  apunta a `/residente/gastos-comunes`. Esto separa la futura vista de pago
  del residente de la ruta del módulo administrativo
  `/admin/modulos/gastos_comunes`.

## Decisiones de diseño

- No se crean capacidades ni rutas API en esta task porque las secciones del
  módulo aún no tienen endpoints. La restricción de acceso se aplica en el
  cliente sobre la ruta administrativa.
- El módulo sigue siendo global (`ModuloGeneral`), por lo que no requiere
  migración ni persistencia en `proyectos.modulos`.
- Cuando se implementen las secciones, sus endpoints deberán usar
  `puede:gastos.*` y declarar la relación en `config/modulos.php`.

## Verificación

- `php artisan test --filter=FuncionesDashboardTest`: 5 tests OK.
- `php artisan test`: 223/224. Falla
  `AsistenteTest::test_admin_puede_subir_un_pdf_a_su_proyecto` (422), no
  relacionada con este cambio.

## Pendientes

- Implementar endpoints y lógica de las secciones Configuración, Historial de
  cambios y Visor de pagos.
- Definir las capacidades `gastos.*` para el módulo administrativo.
- Push manual de la rama.
