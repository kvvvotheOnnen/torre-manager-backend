# 2026-12-07 · Sistema de votaciones (backend)

- **Rama:** `feature/koke/sistema-votaciones/2026-12-07`
- **Módulo:** Votaciones
- **Alcance:** backend (dominio, datos, API, catálogos, tests)

## Contexto

Nuevo módulo global para que la administración cree votaciones del condominio y
los residentes propietarios voten. Los arrendatarios pueden ver pero no votar.

## Cambios realizados

- Migración `2026_12_07_000001_create_votaciones_tables.php`:
  - `votaciones` (proyecto, título, descripción, fechas, creador),
  - `votacion_opciones` (2 opciones por votación),
  - `votacion_votos` con unique `(votacion_id, usuario_id)` (un voto por propietario).
- Modelos Eloquent `Votacion`, `VotacionOpcion`, `VotacionVoto`.
- Feature `src/Features/Votaciones`:
  - entidades `Votacion`, `OpcionVotacion`, `ResultadoOpcion`, `EstadoVotacion`;
  - repositorio + interfaz;
  - casos de uso `CrearVotacionUseCase`, `ListarVotacionesUseCase`,
    `EmitirVotoUseCase`;
  - excepciones de dominio.
- `VotacionesController` + `StoreVotacionRequest` / `EmitirVotoRequest`.
- Rutas:
  - `GET /api/votaciones?estado=activas|historial|todas`,
  - `GET /api/votaciones/{id}`,
  - `POST /api/votaciones`,
  - `POST /api/votaciones/{id}/voto`.
- Catálogos:
  - `ModuloGeneral::Votaciones` (módulo global),
  - capacidades `votaciones.ver`, `votaciones.votar`, `votaciones.gestionar`,
  - mapa en `config/modulos.php` y función en `config/funciones.php`.
- Binding del repositorio en `AppServiceProvider`.

## Decisiones

- **Un voto por propietario** (persona), no por unidad.
- **Dos opciones** por votación; por defecto `Apruebo` y `Rechazo`.
- Resultados: el administrador los ve siempre; el residente solo al cerrar.
  Votos anónimos (no se expone `usuario_id`).
- El **administrador no vota**; su rol es crear y gestionar.
- La propiedad se valida con `VinculoUnidadRepositoryInterface`
  (`tipo_vinculo = propietario` y `es_actual = true`), no por rol. Un propietario
  cuya membresía figure como `residente` sí puede votar.
- Estado derivado de fechas en zona `America/Santiago`; creación con término no
  pasado.

## Verificación

- `php artisan migrate` local: OK.
- `php artisan test`: **340 pruebas aprobadas**.
- `route:list --path=votaciones`: 4 rutas registradas.
- `GET /api/votaciones` sin auth: 401.

## Pendientes

- Prueba funcional en la plataforma (crear, votar, historial).
- Integración a `dev` y despliegue (las migraciones se aplican en el workflow).
