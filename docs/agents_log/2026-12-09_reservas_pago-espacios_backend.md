# 2026-12-09 — Reservas: pago de espacios comunes

- **Fecha:** 2026-12-09
- **Branch:** `feature/koke/reservas-pago-espacios/2026-12-09`
- **Módulo:** Reservas de espacios comunes

## Contexto

Se incorporó el cobro de la reserva aprobada por el administrador. El día se
bloquea al aprobar; el residente recibe el aviso con el monto y debe pagar por
Webpay dentro de 7 horas. Un pago rechazado permite reintentos hasta el
vencimiento; al vencer, la reserva se marca como expirada y el día se libera.

Las reservas aprobadas previas al cambio se mantienen como legacy: sin monto,
sin plazo y sin exigencia de pago. Monto `$0` también se considera reserva
gratuita sin pasarela.

## Cambios

### Base de datos

- `instalaciones_extra.precio_referencia` (entero CLP, por instalación).
- `reservas.monto`, `estado_pago`, `pago_expira_en`, `pagado_en` y
  `precio_referencia` (snapshot al aprobar).
- Nueva tabla `reservas_pagos` con datos de Transbank, token, monto y estados.
- Índice único parcial para impedir dos pagos aprobados por reserva.

### Pasarela compartida

- El contrato `PasarelaWebpay`, sus entidades y la implementación
  `TransbankWebpay` se movieron a `Features\Pagos`.
- Gastos comunes y reservas comparten el mismo puerto de pago.
- Se agregó `return_url_reservas` en `config/transbank.php`.

### Reservas

- Se agregó `EstadoReserva::Expirada` y `EstadoPagoReserva`.
- `AprobarReservaUseCase` recibe el monto: `> 0` inicia plazo de 7 horas;
  `0` mantiene el flujo sin pago.
- Nuevos casos de uso: actualizar precio de referencia, iniciar pago,
  confirmar pago, cancelar pago y expirar pagos vencidos.
- La cancelación del residente se bloquea cuando la reserva ya está pagada.
- El pago sólo se confirma si el monto de Transbank coincide con el de la
  reserva.

### API y seguridad

- `PUT /api/reservas/espacios/{id}/precio-referencia`, protegido con la nueva
  capacidad `reservas.configurar_precio` (solo administrador).
- `POST /api/reservas/{id}/pagar`.
- Rutas públicas de retorno `pagos/reservas/redirigir/{token}` y
  `pagos/reservas/retorno`.
- `POST /api/reservas/{id}/aprobar` exige `monto`, aceptando `30000` o
  `30.000` (normalización en el FormRequest).
- Respuestas de reserva incluyen monto, estado de pago, vencimiento y
  `puede_pagar`.

### Notificaciones y expiración

- El aviso de reserva aprobada incluye monto y fecha límite cuando aplica.
- Nuevos avisos de reserva confirmada y reserva liberada por falta de pago.
- Comando `reservas:expirar-pagos`, programado cada 5 minutos. Si existe un
  pago iniciado reciente, la liberación se posterga para no cortar el retorno
  de Webpay.

### Retorno de Webpay

- Se agregó `App\Http\Responses\PaginaResultadoPagoWebpay`, que responde HTML
  desde el backend en vez de redirigir a una ruta del frontend.
- En pagos aprobados intenta cerrar la pestaña automáticamente y deja un botón
  de respaldo para volver a la aplicación.
- En pagos rechazados, cancelados, expirados o con error muestra el mensaje y
  un enlace de regreso al módulo correspondiente.
- Aplica tanto a gastos comunes como a reservas.
- `config/transbank.php` ahora construye las URLs del frontend con hash
  (`/#/...`) y define rutas de regreso para ambos módulos.
- Se actualizaron `.env.example`, `deploy/env.staging.example` y
  `deploy/env.production.example`.
- Las URLs con hash (`#`) se dejaron entre comillas porque phpdotenv
  interpreta `#` como comentario si el valor no está citado.

### Orden de mis reservas

- `ReservasRepository::listarDeUsuario` ahora ordena por `created_at` descendente
  y luego por `id`, para que la solicitud más reciente aparezca primero en
  “Mis reservas”.
- Se agregó una prueba que crea reservas con distintas fechas de creación y
  verifica el orden devuelto por `/api/reservas/mis-reservas`.

### Residente de test adicional

- `DatabaseSeeder` crea ahora a `residente2@torremanager.test` con contraseña
  `password`, rol residente, membresía activa en Vanguardia Center y vínculo
  de arrendatario con `Unidad-805`.
- El email y la contraseña pueden sobreescribirse con `RESIDENTE2_EMAIL` y
  `RESIDENTE2_PASSWORD`.
- Se actualizó `SeederVanguardiaTest` para cubrir el nuevo usuario, la
  membresía y el vínculo de unidad.

## Verificación

- `php artisan test --filter=Reservas`: 17 pruebas aprobadas.
- `php artisan test --filter=GastosComunesPagos`: 7 pruebas aprobadas.
- `php artisan test --filter=ReservasPagos`: 6 pruebas aprobadas.
- `php artisan test --filter=FuncionesDashboard`: 5 pruebas aprobadas.
- `php artisan test --filter=Capacidades`: 8 pruebas aprobadas.
- `php artisan migrate`: migraciones aplicadas correctamente.
- Suite completa: los fallos observados corresponden a permisos de escritura
  de archivos en el entorno local, no a este módulo.

## Pendientes

- Actualizar el `.env` real de cada servidor con `FRONTEND_URL`,
  `TBK_RETURN_URL_RESERVAS`, `TBK_FRONTEND_RESULT_URL`,
  `FRONTEND_RESERVAS_URL` y `FRONTEND_GASTOS_URL`; los ejemplos ya están
  versionados.
- Definir política operativa para reembolsos manuales de reservas pagadas.
- Evaluar si el conserje debe poder fijar el precio por reserva en una tarea
  posterior; hoy puede aprobar con monto, pero no editar el precio de
  referencia.
