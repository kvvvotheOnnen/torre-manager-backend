# 2026-12-11 - Auth: límite de intentos en el login

- **Branch:** `feature/koke/login-rate-limit/2026-12-11` (desde `dev`).

## Contexto
`POST /api/login` no tenía límite de intentos: era posible probar contraseñas sin freno (fuerza bruta). El registro y las solicitudes de unidad ya usaban `throttle`.

## Cambios
- `AppServiceProvider::limitarIntentosDeLogin()` registra el limitador `login` con dos límites:
  - 5 intentos por minuto por correo (normalizado) + IP;
  - 20 intentos por minuto por IP, aunque cambie el correo.
- Al superarlo, la respuesta es 429 con `Retry-After` y el mensaje «Demasiados intentos de inicio de sesión. Intenta nuevamente en N segundos.».
- `routes/api.php`: el login usa `throttle:login`.
- `tests/Feature/LoginRateLimitTest.php` (4 tests):
  - bloqueo al sexto intento;
  - otra cuenta desde la misma IP sigue funcionando;
  - tope por IP;
  - desbloqueo pasado el minuto.

## Decisiones
- Se limita en Laravel y no en nginx/Traefik: se puede probar con tests, aplica en todos los entornos y permite limitar por cuenta + IP, sin bloquear a todo un condominio que comparte IP pública.
- La IP real llega por `trustProxies` (Traefik reemplaza los `X-Forwarded-For` del cliente).
- Frontend sin cambios: ya muestra el `message` de las respuestas de error distintas de 401.

## Verificación
- `LoginRateLimitTest`: 4 tests pasan.
- Suite completa: 532 tests pasan.

## Pendientes
- Ninguno. El contador usa el cache configurado en el entorno.
