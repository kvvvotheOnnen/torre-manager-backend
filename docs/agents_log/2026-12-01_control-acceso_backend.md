# Control de acceso — Backend

- **Fecha:** 2026-12-01
- **Branch:** `feature/martin/control-acceso-notificaciones/2026-11-24`
- **Módulo:** `control_acceso`

## Contexto

Se implementó el módulo global de control de acceso para registrar entradas y
salidas de residentes, propietarios, visitas y vehículos, con bitácora y
estacionamiento de visitas limitado por horario.

## Cambios

### Datos

- Migraciones nuevas:
  - `2026_12_01_000005_create_visitas_table.php`
  - `2026_12_01_000006_create_registros_acceso_table.php`
  - `2026_12_01_000007_create_registros_vehiculo_table.php`
  - `2026_12_01_000008_create_configuracion_control_acceso_table.php`
- Modelos: `Visita`, `RegistroAcceso`, `RegistroVehiculo`,
  `ConfiguracionControlAcceso`.
- Factories para visitas, registros de acceso y registros de vehículo.

### Dominio

- Feature `src/Features/ControlAcceso` con entidades, enums, repositorio,
  servicios, casos de uso y excepciones.
- Reglas:
  - Residente/propietario solo autoriza visitas para su unidad.
  - Conserje registra entradas y salidas.
  - Visitas espontáneas se crean al registrar la entrada.
  - Estacionamiento de visita se asigna al ingresar y vence a la hora límite
    configurada o al término de la visita, lo que ocurra primero.
  - Estacionamiento de residente se toma de los espacios asignados a su unidad.
  - Un estacionamiento no puede tener dos vehículos dentro a la vez.

### HTTP

- `ControlAccesoController` y FormRequests.
- Rutas con capacidades:
  - `control_acceso.mis_visitas`
  - `control_acceso.bitacora`
  - `control_acceso.registrar`
  - `control_acceso.configurar`
- Nueva capacidad `control_acceso.configurar` solo para administrador.
- Config nueva `config/control_acceso.php` con zona horaria y valores por
  defecto.

## Decisiones

- La bitácora de personas es append-only; cada salida referencia su entrada.
- Los vehículos se modelan como estadías con `entrada_en`/`salida_en`, para
  controlar ocupación de estacionamientos.
- El límite horario se interpreta en la zona horaria del condominio
  (`America/Santiago` por defecto), sin cambiar el timezone global.
- No se agregaron notificaciones ni QR/PIN en esta fase.

## Verificación

- `vendor/bin/pint --dirty`: sin cambios pendientes.
- `php artisan test --filter=ControlAcceso`: 7 tests, 41 aserciones.
- `php artisan test`: 246 tests, 1083 aserciones, 0 fallos.
- `docker compose exec -T app php artisan migrate --force`: 4 migraciones
  aplicadas correctamente en PostgreSQL.
- La migración local directa no pudo ejecutarse porque el PHP del host no tiene
  driver `pgsql`; se usó el contenedor de la aplicación.

## Pendientes

- Validación manual en la app con un proyecto que tenga estacionamientos de
  visita configurados.
- Evaluar notificaciones al residente cuando su visita entra o sale.
- Evaluar registro persistente de vehículos conocidos por unidad.
