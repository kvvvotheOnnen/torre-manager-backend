# Módulo Alertas y Noticias — Backend

- **Fecha:** 2026-12-01
- **Branch:** `feature/martin/control-acceso-notificaciones/2026-11-24`
- **Módulo:** `alertas_noticias`

## Contexto

Se implementó el módulo de alertas urgentes y noticias/comunicados para la comunidad, reutilizando el módulo global `alertas_noticias` ya declarado en el dashboard y las capacidades existentes:

- `alertas.leer`: administrador, conserje, propietario y residente.
- `alertas.publicar`: administrador.

La lectura de noticias se registra automáticamente al listarlas para usuarios sin capacidad de publicación. Los residentes no reciben métricas de lectura; solo los gestores.

## Cambios

### Base de datos

- `database/migrations/2026_12_01_000003_create_comunicados_table.php`
- `database/migrations/2026_12_01_000004_create_comunicado_lecturas_table.php`

`comunicados` almacena tipo (`noticia`/`alerta`), título, mensaje, categoría, destinatarios, estado, adjunto, autor y resolución. `comunicado_lecturas` registra el acuse por unidad con índice único `(comunicado_id, unidad_principal_id)`.

### Dominio

- `src/Features/Comunicados/Domain/Entities`: `Comunicado`, enums de tipo, categoría, destinatarios y estado, `MetricasLectura`.
- `src/Features/Comunicados/Domain/Repositories/ComunicadosRepositoryInterface.php`.
- `src/Features/Comunicados/Domain/UseCases`: listar alertas, listar noticias, listar historial, crear, resolver y eliminar.
- `src/Features/Comunicados/Domain/Events/ComunicadoPublicado.php`.
- Excepciones de dominio para 404, 403 y 422.

### Datos e infraestructura

- Modelos `App\Models\Comunicado` y `App\Models\ComunicadoLectura`.
- `src/Features/Comunicados/Data/Repositories/ComunicadosRepository.php`.
- `src/Features/Comunicados/Data/Listeners/NotificarComunicadoPublicado.php`.
- Binding y listener en `AppServiceProvider`.
- Carpeta `comunicados` en `config/archivos.php`.
- Ruta de función actualizada a `/alertas-noticias` en `config/funciones.php`.

### API

- `GET /api/comunicados/activos`
- `GET /api/comunicados/noticias?categoria=...`
- `GET /api/admin/comunicados/historial`
- `POST /api/admin/comunicados`
- `PATCH /api/admin/comunicados/{id}/resolver`
- `DELETE /api/admin/comunicados/{id}`

Las lecturas usan `puede:alertas.leer`; la gestión usa `puede:alertas.publicar`. El proyecto se resuelve con `X-Proyecto-Id` o `proyecto_id`.

### Adjuntos y notificaciones

- Adjuntos PDF/JPG/PNG hasta 5 MB mediante `AlmacenArchivos`.
- Notificación in-app a los usuarios de las unidades destinatarias, excluyendo al autor, con tipo `alertas_noticias` y `datos.comunicado_id`.
- Push y correo quedan pendientes de configuración de infraestructura.

## Decisiones

- Se usó la tabla `comunicados` en lugar de `publicaciones` para evitar conflicto con Marketplace.
- El acuse es por unidad, no por usuario, para respetar el criterio de “hogar”.
- Las alertas se resuelven; no se eliminan. Las noticias se pueden eliminar con confirmación.
- Las métricas se calculan con los vínculos activos actuales y solo se serializan para gestores.

## Verificación

- `php artisan test --filter=ComunicadosTest`: 8 pruebas aprobadas.
- `php artisan test`: **239 pruebas, 1042 assertions, 0 fallos**.
- `vendor/bin/pint --dirty`: sin errores de estilo.
- Migraciones aplicadas en el entorno local con autorización del usuario (`php artisan migrate --force`): `2026_12_01_000003` y `2026_12_01_000004`, batch 8, estado `Ran`.
- `php artisan route:list --path=comunicados`: 6 rutas registradas.

## Pendientes

- Configurar push/email si se requiere notificación fuera de la app.
- Validación visual del flujo completo desde el frontend.
