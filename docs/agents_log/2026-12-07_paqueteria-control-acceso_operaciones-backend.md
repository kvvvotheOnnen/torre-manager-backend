# Paquetería y Control de Acceso: operaciones e historial de visitas (backend)

- **Fecha:** 2026-12-07
- **Branch:** `feature/martin/mejoras-ui/2026-12-05`
- **Contexto:** homologación del patrón de la pestaña "Operaciones" de Marketplace para los paquetes retirados del proyecto en Paquetería y para las visitas pasadas del proyecto en Control de Acceso, incluyendo los datos necesarios para la visualización compacta y la exportación a PDF.

## Cambios realizados

- **Paquetería:**
  - `Paquete` (entidad de dominio) y `PaqueteDto` incorporan `residenteNombre` opcional al final del constructor para conservar retrocompatibilidad.
  - `PaqueteriaRepository` carga la relación `['unidadPrincipal', 'residente']` en `registrar`, `obtenerPorId`, `listar`, `marcarRetirado` y `actualizar`.
  - `PaqueteriaController::serializar()` incluye `residente_nombre` en la respuesta JSON de paquetes.
  - Prueba en `tests/Feature/PaqueteriaTest.php` verificando que el retiro y el listado expongan `residente_nombre`, `retirado_por_nombre` y `unidad`.
- **Control de Acceso:**
  - `Visita` incorpora `conEstado(EstadoVisita $estado): self` para proyectar visitas con estado efectivo `Vencida` cuando su ventana expiró sin alterar la fila histórica.
  - `ControlAccesoRepositoryInterface` y `ControlAccesoRepository` agregan `listarVisitasPasadas(string $proyectoId, string $fechaHoy): array`, filtrando por proyecto y por estados finales (`finalizada`, `cancelada`, `vencida`) o visitas `autorizada` con `fecha <= hoy`, ordenadas por `fecha` descendente, `hora_desde` descendente e `id` descendente.
  - Nuevo caso de uso `ListarVisitasPasadasUseCase`, que evalúa `VigenciaVisitaService::estadoVencido()` para exponer como `Vencida` las visitas `autorizada` cuya ventana de ingreso ya expiró y excluir las que aún siguen vigentes hoy.
  - `ControlAccesoController` expone `visitasPasadas(Request $request)` reutilizando `serializarVisita($visita, false)`.
  - Ruta `GET /api/control-acceso/visitas-pasadas` bajo middleware `['auth:sanctum', 'puede:control_acceso.bitacora']`.
  - Prueba en `tests/Feature/ControlAccesoTest.php` validando estados `finalizada`, `cancelada` y `vencida` (calculado), exclusión de visitas futuras/activas, aislamiento por proyecto y respuesta 403 para residentes.

## Decisiones de diseño

- Se resolvió el estado `vencida` en lectura mediante `VigenciaVisitaService::estadoVencido()` para no requerir procesos cron ni mutaciones silenciosas en consultas GET, garantizando consistencia con la zona horaria y tolerancia configuradas en el proyecto.
- Se reutilizó el contrato JSON `visitas` de `ControlAccesoController::serializarVisita()` para que el frontend utilice directamente `VisitaDto`.

## Verificación

- `php artisan test --filter="PaqueteriaTest|ControlAccesoTest"`: 26 pruebas aprobadas, 96 aserciones.

## Pendientes

- Sin commit ni push automático; pendiente de revisión del usuario.
