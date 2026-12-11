# 2026-12-11 - Asistente IA: límite de consultas simultáneas

- **Branch:** `feature/koke/asistente-limite-concurrencia/2026-12-11` (desde `dev`).

## Contexto
Cada consulta del residente espera de forma síncrona al modelo (Ollama en CPU, una consulta a la vez) hasta 180 s y ocupa un worker de PHP-FPM. La imagen traía 5 workers, así que pocas consultas simultáneas bloqueaban toda la API (login, pagos, retorno de Webpay). Los tiempos observados del modelo van de ~2-5 s (documento en caché) a ~15-45 s (sin caché).

## Cambios
- **Contrato** `Asistente\Domain\Contracts\LimitadorConsultasIA` y excepción `AsistenteOcupadoException`.
- **Implementación** `Asistente\Data\Services\LimitadorConsultasCache`:
  - semáforo de N cupos con locks del cache de Laravel (`asistente:cupo:{i}`);
  - libera el cupo en `finally`;
  - el TTL (timeout del modelo + 30 s) recupera los cupos si un proceso muere.
- **Caso de uso** `ConsultarAsistenteUseCase`: toma el cupo solo para la llamada al modelo, después de verificar que existe el documento.
- **Controlador del residente:** sin cupo responde 503 con `Retry-After: 30` y el mensaje «El asistente está atendiendo muchas consultas en este momento. Intenta nuevamente en unos segundos.».
- **Ruta de consulta:** `throttle:6,1` (6 preguntas por minuto por persona).
- **Configuración:** `services.ollama.max_concurrentes` = `ASISTENTE_MAX_CONCURRENTES` (por defecto 15), agregada a los `.env` de ejemplo.
- **PHP-FPM:** `docker/php/fpm-workers.conf`, copiado por el `Dockerfile`, con `pm.max_children = 30`. Con 15 consultas a la IA en espera quedan 15 workers para el resto de la API.

## Decisiones
- **15 cupos protegen el servidor, pero no aceleran las respuestas.** El modelo atiende de a una, así que con muchas consultas sin caché la última puede superar el timeout. El tope es configurable por entorno para bajarlo (~6-8) sin tocar código.
- **Sin dependencias nuevas:** los locks funcionan con el cache `file` actual en un solo servidor.
- **Frontend sin cambios:** ya muestra el `message` de los 503.

## Verificación
- `php-fpm -tt` con la imagen local confirma `pm.max_children = 30`.
- `AsistenteTest` + `LimitadorConsultasCacheTest`: 20 tests pasan. Cubren la respuesta «ocupado» sin llamar al modelo, la liberación del cupo con éxito y con error, que una consulta sin documento no ocupa cupo, y el límite por persona.
- Suite completa: 539 tests pasan.

## Pendientes
- Al desplegar, el `Dockerfile` reconstruye la imagen y aplica los nuevos workers.
- Recomendado aparte:
  - un Ollama propio para staging;
  - fijar la versión de la imagen de Ollama;
  - validar el módulo en la ruta del residente;
  - consultas en cola (asíncronas).
