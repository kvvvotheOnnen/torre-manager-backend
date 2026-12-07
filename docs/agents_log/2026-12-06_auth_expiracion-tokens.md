# 2026-12-06 · Autenticación: expiración de tokens y logout

- **Rama:** `merge-test-mejoras-ui-dev-`
- **Módulo:** Auth
- **Alcance:** backend (Sanctum, rutas, consola, tests)

## Contexto

Los tokens de sesión (Sanctum) no expiraban: `config/sanctum.php` tenía
`expiration => null` y `createToken('api')` no fijaba fecha. Tampoco existía un
endpoint de logout que revocara el token en el servidor.

## Cambios realizados

- `config/sanctum.php`: `expiration` ahora usa `SANCTUM_EXPIRATION` en minutos
  (default 10080 = 7 días).
- `.env.example`: `SANCTUM_EXPIRATION=43200` (entorno local).
- `deploy/env.staging.example` y `deploy/env.production.example`:
  `SANCTUM_EXPIRATION=10080`.
- `POST /api/logout` (`auth:sanctum`) en `AuthController::logout`: revoca el token
  actual (`currentAccessToken()->delete()`).
- Comando `auth:revocar-tokens {--usuario=} {--force}` para forzar revocación de
  tokens existentes.
- `routes/console.php`: `sanctum:prune-expired --hours=24` diario a las 03:30.
- Tests `tests/Feature/AuthTokenExpirationTest.php`: expiración por
  configuración, `expires_at` vencido, logout revoca, comando revoca y exige
  `--force`.

## Decisiones

- Expiración acordada: **7 días en servidor (staging = producción) y 30 días en
  local**.
- `--force` único para revocar todas las sesiones existentes (todos re-loguean).
- En Sanctum v4.3.3 la expiración por configuración se evalúa en el guard con
  `created_at`; por eso también aplica a tokens sin `expires_at`. La revocación
  masiva solo adelanta el re-login.

## Verificación

- `php artisan test`: **329 pruebas aprobadas**.
- `route:list --path=logout`: `POST api/logout` presente.
- `config('sanctum.expiration')`: 43200 en local.
- `auth:revocar-tokens` disponible; `sanctum:prune-expired` agendado.
- Revocación local ejecutada como prueba (84 tokens).

## Pendientes

- Definir `SANCTUM_EXPIRATION=10080` en el `.env` del servidor (staging/producción).
- Al desplegar, decidir si ejecutar `php artisan auth:revocar-tokens --force`
  (fuerza re-login inmediato) o esperar la ventana de 7 días.
