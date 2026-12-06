# Marketplace: operaciones del administrador (backend)

- **Fecha:** 2026-12-06
- **Branch:** `feature/martin/mejoras-ui/2026-12-05`
- **Contexto:** nueva pestaña "Operaciones" del Marketplace. El administrador
  necesita ver las publicaciones del proyecto en estados finales, incluidas
  las propias.

## Cambios realizados

- `PublicacionMarketplace` incorpora `actualizadoEn` (opcional al final del
  constructor para no romper llamadas existentes), su getter y
  `fechaOperacion()`, que resuelve `vendidoEn ?? eliminadoEn ?? actualizadoEn`.
- `MarketplaceRepositoryInterface` declara `listarOperaciones(string $proyectoId)`.
- `MarketplaceRepository` implementa el listado filtrando por proyecto y por
  los estados `Vendida`, `Retirada` y `Eliminada`, ordenado por `updated_at`
  descendente. No excluye al administrador. `aEntidad` mapea `updated_at` a
  `actualizadoEn`.
- Nuevo `ListarOperacionesMarketplaceUseCase`, que delega en el repositorio y
  devuelve entidades del dominio.
- `MarketplaceController` inyecta el caso de uso, expone `operaciones()` y
  serializa `fecha_operacion` y `actualizado_en` en todas las respuestas de
  publicaciones, conservando `motivo_eliminacion`. La serialización acepta
  tanto `PublicacionVisible` como entidades simples; en este último caso
  resuelve `es_mia` con el usuario autenticado.
- Ruta `GET /api/marketplace/operaciones` con `auth:sanctum` y
  `puede:marketplace.gestionar`, declarada antes de las rutas de publicaciones
  para evitar colisiones de segmentos.
- Pruebas en `tests/Feature/MarketplaceTest.php`: listado de estados finales
  de otros usuarios y propios, exclusión de disponibles/pendientes/rechazadas
  y de otros proyectos, orden por actualización, `fecha_operacion`,
  `actualizado_en`, `motivo_eliminacion`, `es_mia` y 403 para residentes.

## Decisiones de diseño

- El caso de uso es de solo lectura y no calcula banderas de acción: la vista
  de operaciones es administrativa y los estados finales no ofrecen acciones
  de propietario.
- Se mantuvo una sola ruta y un solo contrato JSON (`publicaciones`) para que
  el frontend reutilice su DTO existente.

## Verificación

- `docker compose exec -T app php artisan test --filter=Marketplace`:
  29 pruebas aprobadas, 204 aserciones.
- `docker compose exec -T app ./vendor/bin/pint --test ...` sobre los archivos
  tocados: sin errores de estilo.

## Pendientes

- Sin commit ni push por indicación de la tarea.
- La integración de la pestaña en el frontend corresponde a otra tarea.
