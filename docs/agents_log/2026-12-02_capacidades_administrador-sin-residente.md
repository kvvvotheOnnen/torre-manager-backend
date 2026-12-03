# 2026-12-02 - Administrador sin capacidades de residente

- Fecha: 2026-12-02
- Branch: feature/koke/administrador-sin-capacidades-residente/2026-12-02
- Contexto: el sidebar de funciones marcaba simultáneamente las entradas de residente y de gestión porque el rol administrador tenía ambas capacidades y ambos pares de funciones compartían la misma ruta. Se decidió que el administrador deje de tener las capacidades exclusivas de residente.

## Cambios realizados

- Se quitaron del rol `administrador` en `config/capacidades.php`:
  - `control_acceso.mis_visitas`
  - `reservas.solicitar`
  - `gastos.ver_propio`
- Se mantuvieron las capacidades operativas compartidas que los módulos del administrador necesitan (`paqueteria.ver`, `servicios.ver`, `marketplace.ver`, `alertas.leer`, `notificaciones.ver`, entre otras).
- Se agregó `tests/Feature/AdministradorSinCapacidadesResidenteTest.php` para cubrir:
  - capacidades exclusivas de residente denegadas y capacidades de gestión conservadas;
  - funciones de residente ausentes y funciones de gestión presentes en `/api/dashboard/funciones`;
  - endpoints de residente con 403 para el administrador;
  - endpoints de gestión del administrador siguen respondiendo 200.

## Decisiones

- La autorización sigue resolviéndose por capacidades; no se modificaron funciones, módulos, rutas ni tablas.
- El residente, propietario, conserje y superadmin conservan su configuración actual.
- No se modificó `marketplace.publicar` porque no forma parte del alcance acordado.

## Verificación

- `php artisan test --filter=AdministradorSinCapacidadesResidenteTest`: 4 tests, 19 aserciones.
- `php artisan test --filter='ReservasTest|ControlAccesoTest|GastosComunesPagosTest|FuncionesDashboardTest|CapacidadesTest|AdministradorSinCapacidadesResidenteTest'`: 34 tests, 193 aserciones.
- Suite completa: 277 de 278 tests. La única falla es `AsistenteTest::test_admin_puede_subir_un_pdf_a_su_proyecto` por permisos del directorio local `storage/app/public/proyectos` (sin relación con este cambio); responde 422 al no poder resolverse la ruta física del archivo.

## Pendientes

- Definir y planificar la separación staff/conserjes del siguiente hito.
- Push manual de la rama.
