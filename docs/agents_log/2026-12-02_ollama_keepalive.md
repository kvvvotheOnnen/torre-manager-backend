# 2026-12-02 - Keep-alive de Ollama

- Fecha: 2026-12-02
- Branch: main
- Contexto: el asistente IA respondía, pero el modelo se descargaba tras 30 minutos de inactividad. La siguiente consulta tardaba ~70s por carga del modelo y evaluación inicial del documento.

## Cambios realizados

- Se cambió `OLLAMA_KEEP_ALIVE` a `-1` en el compose del Ollama del servidor.
- Se recreó el contenedor de Ollama y se volvió a conectar a la red de staging.
- No hubo cambios de código de aplicación.

## Decisiones

- Se mantiene el modelo `qwen2.5:7b-instruct` por calidad.
- No se limita la longitud de respuesta.
- El modelo queda cargado de forma permanente (~5.3 GB de RAM); el servidor tiene capacidad suficiente.

## Verificación

- El modelo queda cargado con contexto de 8192 y expiración lejana.
- Producción y staging alcanzan Ollama por la red interna.
- Medición: primera consulta tras cambio de contexto 46.6s; siguiente consulta 2.9s.
- Medición previa: frío ~70s; caliente 11.9s y 3.7s; caché de prompt de ~963 tokens.

## Pendientes

- Desplegar el timeout de 180s del frontend.
- Probar el asistente desde la página dev.
