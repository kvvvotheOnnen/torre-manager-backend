<?php

use App\Http\Controllers\Api\AsistenteAdminController;
use App\Http\Controllers\Api\AsistenteResidenteController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CambioUnidadResidenteController;
use App\Http\Controllers\Api\ComunicadosController;
use App\Http\Controllers\Api\ConserjesController;
use App\Http\Controllers\Api\ControlAccesoController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DashboardMetricasController;
use App\Http\Controllers\Api\EmpleadosController;
use App\Http\Controllers\Api\FuncionesDashboardController;
use App\Http\Controllers\Api\GastosComunesAdminController;
use App\Http\Controllers\Api\GastosComunesResidenteController;
use App\Http\Controllers\Api\HistorialCambioUnidadController;
use App\Http\Controllers\Api\HistorialGastoComunUnidadController;
use App\Http\Controllers\Api\HistorialPaqueteriaController;
use App\Http\Controllers\Api\HistorialQuinchoController;
use App\Http\Controllers\Api\HistorialSolicitudesResidenteController;
use App\Http\Controllers\Api\InfraestructuraController;
use App\Http\Controllers\Api\MarketplaceController;
use App\Http\Controllers\Api\NotificacionesController;
use App\Http\Controllers\Api\PagoWebpayController;
use App\Http\Controllers\Api\PaqueteriaController;
use App\Http\Controllers\Api\RegistroResidenteController;
use App\Http\Controllers\Api\ReporteDiarioAdminController;
use App\Http\Controllers\Api\ReportePagosGastoComunController;
use App\Http\Controllers\Api\ReservaPagoWebpayController;
use App\Http\Controllers\Api\ReservasController;
use App\Http\Controllers\Api\ResidenteController;
use App\Http\Controllers\Api\ServiciosController;
use App\Http\Controllers\Api\SolicitudResidenteController;
use App\Http\Controllers\Api\SolicitudUnidadController;
use App\Http\Controllers\Api\SuperadminController;
use App\Http\Controllers\Api\VinculoUnidadController;
use App\Http\Controllers\Api\VotacionesController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::get('pagos/webpay/redirigir/{token}', [PagoWebpayController::class, 'redirigir']);
Route::match(['get', 'post'], 'pagos/webpay/retorno', [PagoWebpayController::class, 'retorno']);

Route::get('pagos/reservas/redirigir/{token}', [ReservaPagoWebpayController::class, 'redirigir']);
Route::match(['get', 'post'], 'pagos/reservas/retorno', [ReservaPagoWebpayController::class, 'retorno']);

Route::middleware('throttle:30,1')->prefix('registro')->group(function (): void {
    Route::get('proyectos', [RegistroResidenteController::class, 'proyectos']);
    Route::get('proyectos/{proyecto}/unidades', [RegistroResidenteController::class, 'unidades'])->whereNumber('proyecto');
    Route::post('solicitud', [RegistroResidenteController::class, 'store'])->middleware('throttle:10,1');
});

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

Route::middleware(['auth:sanctum'])->group(function (): void {
    Route::get('mis-proyectos', [SuperadminController::class, 'misProyectos']);
    Route::get('mis-solicitudes-residentes', [SolicitudResidenteController::class, 'misSolicitudes']);
    Route::get('mis-vinculos', [VinculoUnidadController::class, 'misVinculos']);
    Route::get('mis-unidades', [VinculoUnidadController::class, 'misUnidades']);
    Route::get('dashboard/funciones', FuncionesDashboardController::class);
});

// Solicitud de unidad adicional: sin X-Proyecto-Id, porque el proyecto destino
// puede ser uno donde el propietario aún no es miembro. La autorización
// (ser propietario vigente) se valida en los casos de uso.
Route::middleware(['auth:sanctum', 'throttle:30,1'])->prefix('solicitudes-unidad')->group(function (): void {
    Route::get('proyectos', [SolicitudUnidadController::class, 'proyectos']);
    Route::get('proyectos/{proyecto}/unidades', [SolicitudUnidadController::class, 'unidades'])->whereNumber('proyecto');
    Route::post('/', [SolicitudUnidadController::class, 'store'])->middleware('throttle:10,1');
});

Route::middleware(['auth:sanctum', 'role.proyecto:administrador,superadmin,propietario,residente,conserje'])->group(function (): void {
    Route::get('dashboard/modulos', [DashboardController::class, 'modulos']);
});

Route::middleware(['auth:sanctum', 'role.proyecto:administrador,conserje'])->group(function (): void {
    Route::get('dashboard/metricas', [DashboardMetricasController::class, 'operativas']);
});

Route::middleware(['auth:sanctum', 'role.proyecto:residente,propietario'])->group(function (): void {
    Route::get('dashboard/residente', [DashboardMetricasController::class, 'residente']);
});

Route::middleware(['auth:sanctum', 'role.proyecto:administrador', 'modulo:asistente_ia_admin'])->prefix('admin/asistente')->group(function (): void {
    Route::get('documento', [AsistenteAdminController::class, 'mostrar']);
    Route::post('documento', [AsistenteAdminController::class, 'subir']);
    Route::delete('documento', [AsistenteAdminController::class, 'eliminar']);
});

Route::middleware(['auth:sanctum', 'role.proyecto:residente,propietario'])->prefix('residente')->group(function (): void {
    Route::get('mi-informacion', [ResidenteController::class, 'miInformacion']);
    Route::post('asistente/consultas', [AsistenteResidenteController::class, 'consultar'])->middleware('throttle:6,1');
});

Route::middleware(['auth:sanctum', 'puede:gastos.ver_propio'])->prefix('residente/gastos-comunes')->group(function (): void {
    Route::get('boletas', [GastosComunesResidenteController::class, 'boletas']);
    Route::get('estado-cuenta', [GastosComunesResidenteController::class, 'estadoCuenta']);
});

Route::middleware(['auth:sanctum', 'puede:gastos.pagar'])->prefix('residente/gastos-comunes')->group(function (): void {
    Route::post('boletas/{boleta}/pagar', [GastosComunesResidenteController::class, 'pagar'])
        ->whereNumber('boleta');
});

Route::middleware(['auth:sanctum', 'puede:gastos.configurar'])->prefix('admin/gastos-comunes')->group(function (): void {
    Route::get('configuracion', [GastosComunesAdminController::class, 'configuracion']);
    Route::put('configuracion', [GastosComunesAdminController::class, 'guardarConfiguracion']);
    Route::get('periodos/{periodo}', [GastosComunesAdminController::class, 'periodo'])
        ->where('periodo', '[0-9]{4}-(0[1-9]|1[0-2])');
    Route::put('periodos/{periodo}', [GastosComunesAdminController::class, 'guardarPeriodo'])
        ->where('periodo', '[0-9]{4}-(0[1-9]|1[0-2])');
});

Route::middleware(['auth:sanctum', 'puede:gastos.generar'])->prefix('admin/gastos-comunes')->group(function (): void {
    Route::post('periodos/{periodo}/generar', [GastosComunesAdminController::class, 'generar'])
        ->where('periodo', '[0-9]{4}-(0[1-9]|1[0-2])');
});

Route::middleware(['auth:sanctum', 'puede:gastos.ver_historial'])->prefix('admin/gastos-comunes')->group(function (): void {
    Route::get('historial', [GastosComunesAdminController::class, 'historial']);
});

Route::middleware(['auth:sanctum', 'puede:gastos.ver_metricas'])->prefix('admin/gastos-comunes')->group(function (): void {
    Route::get('metricas', [GastosComunesAdminController::class, 'metricas']);
});

Route::middleware(['auth:sanctum', 'puede:gastos.ver_pagos'])->prefix('admin/gastos-comunes')->group(function (): void {
    Route::get('pagos', [GastosComunesAdminController::class, 'pagos']);
});

Route::middleware(['auth:sanctum', 'puede:gastos.gestionar_multas'])->prefix('admin/gastos-comunes')->group(function (): void {
    Route::get('unidades', [GastosComunesAdminController::class, 'unidadesMulta']);
    Route::get('multas', [GastosComunesAdminController::class, 'multas']);
    Route::get('multas/historial', [GastosComunesAdminController::class, 'historialMultas']);
    Route::post('multas', [GastosComunesAdminController::class, 'crearMulta']);
    Route::delete('multas/{multa}', [GastosComunesAdminController::class, 'eliminarMulta'])
        ->whereNumber('multa');
});

Route::middleware(['auth:sanctum', 'puede:reportes.ver_diario'])->prefix('admin/reportes-diarios')->group(function (): void {
    Route::get('/', [ReporteDiarioAdminController::class, 'index']);
    Route::get('{fecha}/descargar', [ReporteDiarioAdminController::class, 'descargar'])
        ->where('fecha', '[0-9]{4}-(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|3[01])');
});

Route::middleware(['auth:sanctum', 'puede:reportes.gastos_comunes', 'modulo:gastos_comunes'])->prefix('admin/reportes/gastos-comunes')->group(function (): void {
    Route::get('{periodo}/pdf', [ReportePagosGastoComunController::class, 'pdf'])
        ->where('periodo', '[0-9]{4}-(0[1-9]|1[0-2])');
    Route::get('guardados', [ReportePagosGastoComunController::class, 'guardados']);
    Route::get('unidades', [GastosComunesAdminController::class, 'unidadesMulta']);
    Route::get('unidades/{unidad}/historial-pdf', [HistorialGastoComunUnidadController::class, 'vistaPrevia'])
        ->whereNumber('unidad');
    Route::get('guardados/{tipo}/{clave}/descargar', [ReportePagosGastoComunController::class, 'descargarGuardado'])
        ->where('tipo', 'diario|mensual')
        ->where('clave', '[0-9]{4}-(0[1-9]|1[0-2])(-(0[1-9]|[12][0-9]|3[01]))?');
});

Route::middleware(['auth:sanctum', 'puede:reportes.generar'])->prefix('admin/reportes-diarios')->group(function (): void {
    Route::get('{fecha}/vista-previa', [ReporteDiarioAdminController::class, 'vistaPrevia'])
        ->where('fecha', '[0-9]{4}-(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|3[01])');
    Route::post('{fecha}/generar', [ReporteDiarioAdminController::class, 'generar'])
        ->where('fecha', '[0-9]{4}-(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|3[01])');
});

Route::middleware(['auth:sanctum', 'puede:reservas.ver_historial'])->prefix('admin/reservas/historial-pdf')->group(function (): void {
    Route::get('/', [HistorialQuinchoController::class, 'index']);
    Route::get('vista-previa', [HistorialQuinchoController::class, 'vistaPrevia']);
    Route::get('{tipo}/{clave}/descargar', [HistorialQuinchoController::class, 'descargar'])
        ->where('tipo', 'diario|mensual')
        ->where('clave', '[0-9]{4}-(0[1-9]|1[0-2])(-(0[1-9]|[12][0-9]|3[01]))?');
    Route::post('{tipo}/{clave}/recuperar', [HistorialQuinchoController::class, 'recuperar'])
        ->where('tipo', 'diario|mensual')
        ->where('clave', '[0-9]{4}-(0[1-9]|1[0-2])(-(0[1-9]|[12][0-9]|3[01]))?');
});

Route::middleware(['auth:sanctum', 'puede:paqueteria.ver_historial'])->prefix('admin/paqueteria/historial')->group(function (): void {
    Route::get('/', [HistorialPaqueteriaController::class, 'index']);
    Route::get('vista-previa', [HistorialPaqueteriaController::class, 'vistaPrevia']);
    Route::get('{tipo}/{clave}/descargar', [HistorialPaqueteriaController::class, 'descargar'])
        ->where('tipo', 'diario|mensual')
        ->where('clave', '[0-9]{4}-(0[1-9]|1[0-2])(-(0[1-9]|[12][0-9]|3[01]))?');
    Route::post('{tipo}/{clave}/recuperar', [HistorialPaqueteriaController::class, 'recuperar'])
        ->where('tipo', 'diario|mensual')
        ->where('clave', '[0-9]{4}-(0[1-9]|1[0-2])(-(0[1-9]|[12][0-9]|3[01]))?');
});

Route::middleware(['auth:sanctum', 'puede:paqueteria.ver'])->group(function (): void {
    Route::get('paqueteria', [PaqueteriaController::class, 'index']);
});

Route::middleware(['auth:sanctum', 'role.proyecto:administrador,superadmin', 'puede:residentes.cambiar_unidad'])->prefix('admin')->group(function (): void {
    Route::get('unidades/{unidad}/vinculos', [VinculoUnidadController::class, 'index'])->whereNumber('unidad');
    Route::post('unidades/{unidad}/vinculos', [VinculoUnidadController::class, 'store'])->whereNumber('unidad');
    Route::delete('vinculos/{vinculo}', [VinculoUnidadController::class, 'destroy'])->whereNumber('vinculo');
});

Route::middleware(['auth:sanctum', 'puede_alguna:residentes.cambiar_unidad,residentes.liberar_unidad,residentes.anexar'])->prefix('admin/cambio-unidad')->group(function (): void {
    Route::get('ocupantes', [CambioUnidadResidenteController::class, 'ocupantes']);
    Route::get('unidades', [CambioUnidadResidenteController::class, 'unidades']);
});

Route::middleware(['auth:sanctum', 'puede:residentes.anexar'])->prefix('admin/cambio-unidad')->group(function (): void {
    Route::get('residentes-sin-unidad', [CambioUnidadResidenteController::class, 'residentesSinUnidad']);
    Route::post('anexar', [CambioUnidadResidenteController::class, 'anexar']);
});

Route::middleware(['auth:sanctum', 'puede:residentes.cambiar_unidad'])->prefix('admin/cambio-unidad')->group(function (): void {
    Route::post('vinculos/{vinculo}/mover', [CambioUnidadResidenteController::class, 'mover'])->whereNumber('vinculo');
});

Route::middleware(['auth:sanctum', 'puede:residentes.liberar_unidad'])->prefix('admin/cambio-unidad')->group(function (): void {
    Route::post('unidades/{unidad}/liberar', [CambioUnidadResidenteController::class, 'liberar'])->whereNumber('unidad');
});

Route::middleware(['auth:sanctum', 'puede:residentes.ver_historial_unidad'])->prefix('admin/cambio-unidad/historial-pdf')->group(function (): void {
    Route::get('/', [HistorialCambioUnidadController::class, 'index']);
    Route::get('vista-previa', [HistorialCambioUnidadController::class, 'vistaPrevia']);
    Route::get('{tipo}/{clave}/descargar', [HistorialCambioUnidadController::class, 'descargar'])
        ->where('tipo', 'diario|mensual')
        ->where('clave', '[0-9]{4}-(0[1-9]|1[0-2])(-(0[1-9]|[12][0-9]|3[01]))?');
    Route::post('{tipo}/{clave}/recuperar', [HistorialCambioUnidadController::class, 'recuperar'])
        ->where('tipo', 'diario|mensual')
        ->where('clave', '[0-9]{4}-(0[1-9]|1[0-2])(-(0[1-9]|[12][0-9]|3[01]))?');
});

Route::middleware(['auth:sanctum', 'puede:residentes.ver_historial_unidad'])->prefix('admin/cambio-unidad')->group(function (): void {
    Route::get('historial', [CambioUnidadResidenteController::class, 'historial']);
});

Route::middleware(['auth:sanctum', 'puede:residentes.gestionar'])->prefix('admin/solicitudes-residentes/historial-pdf')->group(function (): void {
    Route::get('/', [HistorialSolicitudesResidenteController::class, 'index']);
    Route::get('vista-previa', [HistorialSolicitudesResidenteController::class, 'vistaPrevia']);
    Route::get('{tipo}/{clave}/descargar', [HistorialSolicitudesResidenteController::class, 'descargar'])
        ->where('tipo', 'diario|mensual')
        ->where('clave', '[0-9]{4}-(0[1-9]|1[0-2])(-(0[1-9]|[12][0-9]|3[01]))?');
    Route::post('{tipo}/{clave}/recuperar', [HistorialSolicitudesResidenteController::class, 'recuperar'])
        ->where('tipo', 'diario|mensual')
        ->where('clave', '[0-9]{4}-(0[1-9]|1[0-2])(-(0[1-9]|[12][0-9]|3[01]))?');
});

Route::middleware(['auth:sanctum', 'role.proyecto:administrador,conserje,superadmin', 'modulo:solicitudes_residente'])->prefix('admin')->group(function (): void {
    Route::get('solicitudes-residentes', [SolicitudResidenteController::class, 'index']);
    Route::get('solicitudes-residentes/historial', [SolicitudResidenteController::class, 'historial']);
    Route::get('solicitudes-residentes/{id}', [SolicitudResidenteController::class, 'show'])->whereNumber('id');
    Route::post('solicitudes-residentes/{id}/aprobar', [SolicitudResidenteController::class, 'aprobar'])->whereNumber('id');
    Route::post('solicitudes-residentes/{id}/rechazar', [SolicitudResidenteController::class, 'rechazar'])->whereNumber('id');
});

Route::middleware(['auth:sanctum', 'puede:conserjes.ver'])->prefix('admin/conserjes')->group(function (): void {
    Route::get('/', [ConserjesController::class, 'index']);
});

Route::middleware(['auth:sanctum', 'puede:conserjes.gestionar'])->prefix('admin/conserjes')->group(function (): void {
    Route::post('/', [ConserjesController::class, 'store']);
    Route::post('vincular', [ConserjesController::class, 'vincular']);
    Route::patch('{usuario}/estado', [ConserjesController::class, 'cambiarEstado'])->whereNumber('usuario');
});

Route::middleware(['auth:sanctum', 'puede:paqueteria.gestionar'])->group(function (): void {
    Route::get('paqueteria/unidades', [PaqueteriaController::class, 'unidades']);
    Route::post('paqueteria', [PaqueteriaController::class, 'registrar']);
    Route::put('paqueteria/{id}', [PaqueteriaController::class, 'actualizar'])->whereNumber('id');
    Route::patch('paqueteria/{id}/retirar', [PaqueteriaController::class, 'retirar'])->whereNumber('id');
});

Route::middleware(['auth:sanctum', 'puede:servicios.ver'])->group(function (): void {
    Route::get('servicios', [ServiciosController::class, 'index']);
});

Route::middleware(['auth:sanctum', 'puede:servicios.gestionar'])->group(function (): void {
    Route::post('servicios', [ServiciosController::class, 'store']);
    Route::put('servicios/{id}', [ServiciosController::class, 'update'])->whereNumber('id');
    Route::delete('servicios/{id}', [ServiciosController::class, 'destroy'])->whereNumber('id');
});

Route::middleware(['auth:sanctum', 'puede:marketplace.gestionar'])->prefix('marketplace')->group(function (): void {
    Route::get('operaciones', [MarketplaceController::class, 'operaciones']);
});

Route::middleware(['auth:sanctum', 'puede:empleados.ver'])->group(function (): void {
    Route::get('empleados', [EmpleadosController::class, 'index']);
    Route::get('empleados/historial', [EmpleadosController::class, 'historial']);
});

Route::middleware(['auth:sanctum', 'puede:empleados.gestionar'])->group(function (): void {
    Route::post('empleados', [EmpleadosController::class, 'store']);
    Route::patch('empleados/{id}/sueldo', [EmpleadosController::class, 'actualizarSueldo'])->whereNumber('id');
    Route::delete('empleados/{id}', [EmpleadosController::class, 'destroy'])->whereNumber('id');
});

Route::middleware(['auth:sanctum', 'puede:marketplace.ver'])->prefix('marketplace')->group(function (): void {
    Route::get('publicaciones', [MarketplaceController::class, 'index']);
    Route::get('publicaciones/{id}', [MarketplaceController::class, 'show'])->whereNumber('id');
});

Route::middleware(['auth:sanctum', 'puede:marketplace.publicar'])->prefix('marketplace')->group(function (): void {
    Route::get('mis-publicaciones', [MarketplaceController::class, 'misPublicaciones']);
    Route::get('historial', [MarketplaceController::class, 'historial']);
    Route::post('publicaciones', [MarketplaceController::class, 'store']);
    Route::put('publicaciones/{id}', [MarketplaceController::class, 'update'])->whereNumber('id');
    Route::post('publicaciones/{id}/retirar', [MarketplaceController::class, 'retirar'])->whereNumber('id');
    Route::post('publicaciones/{id}/vender', [MarketplaceController::class, 'vender'])->whereNumber('id');
});

Route::middleware(['auth:sanctum', 'puede:marketplace.favoritos'])->prefix('marketplace')->group(function (): void {
    Route::get('favoritos', [MarketplaceController::class, 'favoritos']);
    Route::put('publicaciones/{id}/favorito', [MarketplaceController::class, 'favorito'])->whereNumber('id');
});

Route::middleware(['auth:sanctum', 'puede:marketplace.moderar'])->prefix('marketplace')->group(function (): void {
    Route::delete('publicaciones/{id}', [MarketplaceController::class, 'destroy'])->whereNumber('id');
});

Route::middleware(['auth:sanctum', 'puede:marketplace.aprobar'])->prefix('marketplace')->group(function (): void {
    Route::get('solicitudes', [MarketplaceController::class, 'solicitudes']);
    Route::post('publicaciones/{id}/aprobar', [MarketplaceController::class, 'aprobar'])->whereNumber('id');
    Route::post('publicaciones/{id}/rechazar', [MarketplaceController::class, 'rechazar'])->whereNumber('id');
});

Route::middleware(['auth:sanctum', 'puede:votaciones.ver'])->prefix('votaciones')->group(function (): void {
    Route::get('/', [VotacionesController::class, 'index']);
    Route::get('{id}', [VotacionesController::class, 'show'])->whereNumber('id');
});

Route::middleware(['auth:sanctum', 'puede:votaciones.votar'])->prefix('votaciones')->group(function (): void {
    Route::post('{id}/voto', [VotacionesController::class, 'votar'])->whereNumber('id');
});

Route::middleware(['auth:sanctum', 'puede:votaciones.gestionar'])->group(function (): void {
    Route::post('votaciones', [VotacionesController::class, 'store']);
});

Route::middleware(['auth:sanctum', 'puede_alguna:reservas.solicitar,reservas.gestionar'])->prefix('reservas')->group(function (): void {
    Route::get('espacios', [ReservasController::class, 'espacios']);
    Route::get('espacios/{id}/calendario', [ReservasController::class, 'calendario'])->whereNumber('id');
});

Route::middleware(['auth:sanctum', 'puede:reservas.solicitar'])->prefix('reservas')->group(function (): void {
    Route::get('mis-unidades', [ReservasController::class, 'unidades']);
    Route::get('mis-reservas', [ReservasController::class, 'misReservas']);
    Route::get('terminos', [ReservasController::class, 'terminos']);
    Route::post('/', [ReservasController::class, 'store']);
    Route::post('{id}/pagar', [ReservasController::class, 'pagar'])->whereNumber('id');
    Route::post('{id}/cancelar', [ReservasController::class, 'cancelar'])->whereNumber('id');
});

Route::middleware(['auth:sanctum', 'puede:reservas.gestionar'])->prefix('reservas')->group(function (): void {
    Route::get('/', [ReservasController::class, 'index']);
    Route::post('{id}/aprobar', [ReservasController::class, 'aprobar'])->whereNumber('id');
    Route::post('{id}/rechazar', [ReservasController::class, 'rechazar'])->whereNumber('id');
});

Route::middleware(['auth:sanctum', 'puede:reservas.configurar_precio'])->prefix('reservas')->group(function (): void {
    Route::put('espacios/{id}/precio-referencia', [ReservasController::class, 'actualizarPrecioReferencia'])->whereNumber('id');
});

Route::middleware(['auth:sanctum', 'puede:reservas.bloquear'])->prefix('reservas')->group(function (): void {
    Route::get('bloqueos', [ReservasController::class, 'bloqueos']);
    Route::post('bloqueos', [ReservasController::class, 'bloquear']);
    Route::post('bloqueos/{id}/desbloquear', [ReservasController::class, 'desbloquear'])->whereNumber('id');
});

Route::middleware(['auth:sanctum', 'puede:control_acceso.mis_visitas'])->prefix('control-acceso')->group(function (): void {
    Route::get('mis-visitas', [ControlAccesoController::class, 'misVisitas']);
    Route::post('mis-visitas', [ControlAccesoController::class, 'storeVisita']);
    Route::post('mis-visitas/{id}/cancelar', [ControlAccesoController::class, 'cancelarVisita'])->whereNumber('id');
});

Route::middleware(['auth:sanctum', 'puede:control_acceso.bitacora'])->prefix('control-acceso')->group(function (): void {
    Route::get('visitas-esperadas', [ControlAccesoController::class, 'visitasEsperadas']);
    Route::get('unidades', [ControlAccesoController::class, 'unidades']);
    Route::get('bitacora', [ControlAccesoController::class, 'bitacora']);
    Route::get('estacionamientos', [ControlAccesoController::class, 'estacionamientos']);
    Route::get('configuracion', [ControlAccesoController::class, 'configuracion']);
});

Route::middleware(['auth:sanctum', 'puede:control_acceso.registrar'])->prefix('control-acceso')->group(function (): void {
    Route::post('accesos', [ControlAccesoController::class, 'registrarAcceso']);
    Route::post('accesos/{id}/salida', [ControlAccesoController::class, 'registrarSalida'])->whereNumber('id');
});

Route::middleware(['auth:sanctum', 'puede:control_acceso.configurar'])->prefix('control-acceso')->group(function (): void {
    Route::put('configuracion', [ControlAccesoController::class, 'actualizarConfiguracion']);
});

Route::middleware(['auth:sanctum', 'puede:alertas.leer'])->prefix('comunicados')->group(function (): void {
    Route::get('activos', [ComunicadosController::class, 'activos']);
    Route::get('noticias', [ComunicadosController::class, 'noticias']);
});

Route::middleware(['auth:sanctum', 'puede:alertas.publicar'])->prefix('admin/comunicados')->group(function (): void {
    Route::get('historial', [ComunicadosController::class, 'historial']);
    Route::post('/', [ComunicadosController::class, 'store']);
    Route::patch('{id}/resolver', [ComunicadosController::class, 'resolver'])->whereNumber('id');
    Route::delete('{id}', [ComunicadosController::class, 'destroy'])->whereNumber('id');
});

Route::middleware(['auth:sanctum', 'puede:notificaciones.ver'])->prefix('notificaciones')->group(function (): void {
    Route::get('/', [NotificacionesController::class, 'index']);
    Route::get('no-leidas', [NotificacionesController::class, 'noLeidas']);
    Route::patch('leer-todas', [NotificacionesController::class, 'leerTodas']);
    Route::patch('{id}/leer', [NotificacionesController::class, 'leer'])->whereNumber('id');
});

Route::middleware(['auth:sanctum', 'role:superadmin'])->prefix('superadmin')->group(function (): void {
    Route::get('administradores', [SuperadminController::class, 'administradores']);
    Route::post('administradores', [SuperadminController::class, 'crearAdministrador']);
    Route::get('proyectos', [SuperadminController::class, 'proyectos']);
    Route::post('proyectos', [SuperadminController::class, 'crearProyecto']);
    Route::post('proyectos/borrador', [SuperadminController::class, 'iniciarProyectoBorrador']);
    Route::patch('proyectos/{proyecto}/borrador', [SuperadminController::class, 'guardarPasoProyecto'])->whereNumber('proyecto');
    Route::delete('proyectos/{proyecto}/borrador', [SuperadminController::class, 'descartarProyectoBorrador'])->whereNumber('proyecto');
    Route::get('proyectos/{proyecto}', [SuperadminController::class, 'verProyecto'])->whereNumber('proyecto');
    Route::put('proyectos/{proyecto}', [SuperadminController::class, 'actualizarProyecto'])->whereNumber('proyecto');
    Route::delete('proyectos/{proyecto}', [SuperadminController::class, 'eliminarProyecto'])->whereNumber('proyecto');
});

Route::middleware(['auth:sanctum', 'role:superadmin', 'modulo:infraestructura'])->prefix('infraestructura')->group(function (): void {
    Route::get('proyecto', [InfraestructuraController::class, 'miProyecto']);
    Route::post('proyectos', [InfraestructuraController::class, 'crearProyecto']);
    Route::post('agrupaciones', [InfraestructuraController::class, 'crearAgrupacion']);
    Route::post('unidades-accesorias', [InfraestructuraController::class, 'crearUnidadAccesoria']);
    Route::post('unidades-accesorias/lote', [InfraestructuraController::class, 'crearUnidadesAccesoriasEnLote']);
    Route::patch('unidades-accesorias/{unidadAccesoriaId}/asignacion', [InfraestructuraController::class, 'asignarUnidadAccesoria']);
    Route::get('arbol', [InfraestructuraController::class, 'arbol']);
    Route::post('vista-previa-identificaciones', [InfraestructuraController::class, 'vistaPreviaIdentificaciones']);
});
