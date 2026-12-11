<?php

namespace App\Providers;

use App\Http\Controllers\Api\AsistenteAdminController;
use Features\Acceso\Data\Listeners\NotificarVinculoAsignado;
use Features\Acceso\Data\Listeners\NotificarVinculoCerrado;
use Features\Acceso\Data\Repositories\HistorialCambioUnidadRepository;
use Features\Acceso\Data\Repositories\MembresiaProyectoRepository;
use Features\Acceso\Data\Repositories\ResidentesSinUnidadRepository;
use Features\Acceso\Data\Repositories\VinculoUnidadRepository;
use Features\Acceso\Domain\Events\VinculoAsignado;
use Features\Acceso\Domain\Events\VinculoCerrado;
use Features\Acceso\Domain\Repositories\HistorialCambioUnidadRepositoryInterface;
use Features\Acceso\Domain\Repositories\MembresiaProyectoRepositoryInterface;
use Features\Acceso\Domain\Repositories\ResidentesSinUnidadRepositoryInterface;
use Features\Acceso\Domain\Repositories\VinculoUnidadRepositoryInterface;
use Features\Archivos\Data\AlmacenEnDisco;
use Features\Archivos\Data\FabricaAlmacenes;
use Features\Archivos\Domain\Contracts\AlmacenArchivos;
use Features\Asistente\Data\Repositories\DocumentoRepository;
use Features\Asistente\Data\Repositories\OllamaRepository;
use Features\Asistente\Data\Services\LimitadorConsultasCache;
use Features\Asistente\Data\Services\PdfTextExtractor;
use Features\Asistente\Domain\Contracts\LimitadorConsultasIA;
use Features\Asistente\Domain\Repositories\DocumentoRepositoryInterface;
use Features\Asistente\Domain\Repositories\ExtractorPdfInterface;
use Features\Asistente\Domain\Repositories\ModeloIARepositoryInterface;
use Features\Auth\Data\Repositories\AuthRepository;
use Features\Auth\Domain\Repositories\AuthRepositoryInterface;
use Features\Comunicados\Data\Listeners\NotificarComunicadoPublicado;
use Features\Comunicados\Data\Repositories\ComunicadosRepository;
use Features\Comunicados\Domain\Events\ComunicadoPublicado;
use Features\Comunicados\Domain\Repositories\ComunicadosRepositoryInterface;
use Features\Conserjes\Data\Repositories\ConserjeRepository;
use Features\Conserjes\Domain\Repositories\ConserjeRepositoryInterface;
use Features\ControlAcceso\Data\Repositories\ControlAccesoRepository;
use Features\ControlAcceso\Domain\Repositories\ControlAccesoRepositoryInterface;
use Features\Correo\Data\Repositories\CorreoLogRepository;
use Features\Correo\Data\Repositories\CorreoResendRepository;
use Features\Correo\Domain\Repositories\CorreoRepositoryInterface;
use Features\Dashboard\Data\AutorizadorCapacidadesPorRol;
use Features\Dashboard\Data\CatalogoFuncionesEnConfig;
use Features\Dashboard\Data\Repositories\DashboardRepository;
use Features\Dashboard\Data\ResolutorAmbitoUnidad;
use Features\Dashboard\Data\VerificadorModuloProyecto;
use Features\Dashboard\Domain\Contracts\AutorizadorCapacidades;
use Features\Dashboard\Domain\Contracts\ResolutorAmbito;
use Features\Dashboard\Domain\Contracts\VerificadorModulo;
use Features\Dashboard\Domain\Repositories\CatalogoFuncionesRepositoryInterface;
use Features\Dashboard\Domain\Repositories\DashboardRepositoryInterface;
use Features\Empleados\Data\Repositories\EmpleadosRepository;
use Features\Empleados\Domain\Repositories\EmpleadosRepositoryInterface;
use Features\GastosComunes\Data\Listeners\NotificarBoletaGastoComun;
use Features\GastosComunes\Data\Repositories\GastosComunesRepository;
use Features\GastosComunes\Domain\Events\BoletaGastoComunGenerada;
use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;
use Features\Infraestructura\Data\Repositories\InfraestructuraRepository;
use Features\Infraestructura\Domain\Repositories\InfraestructuraRepositoryInterface;
use Features\Marketplace\Data\Listeners\NotificarPublicacionAprobada;
use Features\Marketplace\Data\Listeners\NotificarPublicacionEnRevision;
use Features\Marketplace\Data\Listeners\NotificarPublicacionModerada;
use Features\Marketplace\Data\Listeners\NotificarPublicacionRechazada;
use Features\Marketplace\Data\Repositories\MarketplaceRepository;
use Features\Marketplace\Domain\Events\PublicacionAprobadaMarketplace;
use Features\Marketplace\Domain\Events\PublicacionEliminadaPorModeracion;
use Features\Marketplace\Domain\Events\PublicacionEnviadaARevision;
use Features\Marketplace\Domain\Events\PublicacionRechazadaMarketplace;
use Features\Marketplace\Domain\Repositories\MarketplaceRepositoryInterface;
use Features\Notificaciones\Data\Repositories\NotificacionesRepository;
use Features\Notificaciones\Domain\Repositories\NotificacionesRepositoryInterface;
use Features\Pagos\Data\Services\TransbankWebpay;
use Features\Pagos\Domain\Contracts\PasarelaWebpay;
use Features\Paqueteria\Data\Listeners\NotificarPaqueteRegistrado;
use Features\Paqueteria\Data\Listeners\NotificarPaqueteRetirado;
use Features\Paqueteria\Data\Repositories\PaqueteriaRepository;
use Features\Paqueteria\Domain\Events\PaqueteRegistrado;
use Features\Paqueteria\Domain\Events\PaqueteRetirado;
use Features\Paqueteria\Domain\Repositories\PaqueteriaRepositoryInterface;
use Features\Reportes\Data\Repositories\AlmacenReportesDisco;
use Features\Reportes\Data\Repositories\ReporteDiarioRepository;
use Features\Reportes\Data\Services\AgregadorReporteDiario;
use Features\Reportes\Data\Services\ConsultaHistorialGastoComunUnidad;
use Features\Reportes\Data\Services\ConsultaMovimientosCambioUnidad;
use Features\Reportes\Data\Services\ConsultaMovimientosPaqueteria;
use Features\Reportes\Data\Services\ConsultaMovimientosReservas;
use Features\Reportes\Data\Services\ConsultaMovimientosSolicitudesResidente;
use Features\Reportes\Data\Services\ConsultaPagosGastoComun;
use Features\Reportes\Data\Services\HistorialCambioUnidadPdfDompdf;
use Features\Reportes\Data\Services\HistorialGastoComunUnidadPdfDompdf;
use Features\Reportes\Data\Services\HistorialPaqueteriaPdfDompdf;
use Features\Reportes\Data\Services\HistorialQuinchoPdfDompdf;
use Features\Reportes\Data\Services\HistorialSolicitudesResidentePdfDompdf;
use Features\Reportes\Data\Services\ReportePagosGastoComunPdfDompdf;
use Features\Reportes\Data\Services\ReportePdfDompdf;
use Features\Reportes\Domain\Contracts\AgregadorReporteDiarioInterface;
use Features\Reportes\Domain\Contracts\AlmacenReportesInterface;
use Features\Reportes\Domain\Contracts\ConsultaHistorialGastoComunUnidadInterface;
use Features\Reportes\Domain\Contracts\ConsultaMovimientosCambioUnidadInterface;
use Features\Reportes\Domain\Contracts\ConsultaMovimientosPaqueteriaInterface;
use Features\Reportes\Domain\Contracts\ConsultaMovimientosReservasInterface;
use Features\Reportes\Domain\Contracts\ConsultaMovimientosSolicitudesResidenteInterface;
use Features\Reportes\Domain\Contracts\ConsultaPagosGastoComunInterface;
use Features\Reportes\Domain\Contracts\GeneradorPdfHistorialCambioUnidadInterface;
use Features\Reportes\Domain\Contracts\GeneradorPdfHistorialGastoComunUnidadInterface;
use Features\Reportes\Domain\Contracts\GeneradorPdfHistorialPaqueteriaInterface;
use Features\Reportes\Domain\Contracts\GeneradorPdfHistorialQuinchoInterface;
use Features\Reportes\Domain\Contracts\GeneradorPdfHistorialSolicitudesResidenteInterface;
use Features\Reportes\Domain\Contracts\GeneradorPdfPagosGastoComunInterface;
use Features\Reportes\Domain\Contracts\GeneradorPdfReporteInterface;
use Features\Reportes\Domain\Repositories\ReporteDiarioRepositoryInterface;
use Features\Reservas\Data\Listeners\NotificarReservaAprobada;
use Features\Reservas\Data\Listeners\NotificarReservaCancelada;
use Features\Reservas\Data\Listeners\NotificarReservaPagada;
use Features\Reservas\Data\Listeners\NotificarReservaPagoExpirado;
use Features\Reservas\Data\Listeners\NotificarReservaPendiente;
use Features\Reservas\Data\Listeners\NotificarReservaRechazada;
use Features\Reservas\Data\Repositories\ReservasRepository;
use Features\Reservas\Domain\Events\ReservaAprobada;
use Features\Reservas\Domain\Events\ReservaCancelada;
use Features\Reservas\Domain\Events\ReservaPagada;
use Features\Reservas\Domain\Events\ReservaPagoExpirado;
use Features\Reservas\Domain\Events\ReservaRechazada;
use Features\Reservas\Domain\Events\ReservaSolicitada;
use Features\Reservas\Domain\Repositories\ReservasRepositoryInterface;
use Features\Residente\Data\Repositories\ResidenteRepository;
use Features\Residente\Domain\Repositories\ResidenteRepositoryInterface;
use Features\Servicios\Data\Listeners\NotificarTrabajadorPublicado;
use Features\Servicios\Data\Repositories\ServiciosRepository;
use Features\Servicios\Domain\Events\TrabajadorPublicado;
use Features\Servicios\Domain\Repositories\ServiciosRepositoryInterface;
use Features\SolicitudesResidente\Data\Listeners\NotificarSolicitudAprobada;
use Features\SolicitudesResidente\Data\Listeners\NotificarSolicitudRechazada;
use Features\SolicitudesResidente\Data\Listeners\NotificarSolicitudUnidadCreada;
use Features\SolicitudesResidente\Data\Repositories\RegistroResidenteRepository;
use Features\SolicitudesResidente\Data\Repositories\SolicitudResidenteRepository;
use Features\SolicitudesResidente\Domain\Events\SolicitudAprobada;
use Features\SolicitudesResidente\Domain\Events\SolicitudRechazada;
use Features\SolicitudesResidente\Domain\Events\SolicitudUnidadCreada;
use Features\SolicitudesResidente\Domain\Repositories\RegistroResidenteRepositoryInterface;
use Features\SolicitudesResidente\Domain\Repositories\SolicitudResidenteRepositoryInterface;
use Features\Superadmin\Data\Repositories\SuperadminRepository;
use Features\Superadmin\Domain\Repositories\SuperadminRepositoryInterface;
use Features\Votaciones\Data\Repositories\VotacionesRepository;
use Features\Votaciones\Domain\Repositories\VotacionesRepositoryInterface;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(MembresiaProyectoRepositoryInterface::class, MembresiaProyectoRepository::class);
        $this->app->bind(SolicitudResidenteRepositoryInterface::class, SolicitudResidenteRepository::class);
        $this->app->bind(RegistroResidenteRepositoryInterface::class, RegistroResidenteRepository::class);
        $this->app->bind(VinculoUnidadRepositoryInterface::class, VinculoUnidadRepository::class);
        $this->app->bind(ResidentesSinUnidadRepositoryInterface::class, ResidentesSinUnidadRepository::class);
        $this->app->bind(HistorialCambioUnidadRepositoryInterface::class, HistorialCambioUnidadRepository::class);
        $this->app->bind(DocumentoRepositoryInterface::class, DocumentoRepository::class);
        $this->app->bind(ExtractorPdfInterface::class, PdfTextExtractor::class);
        $this->app->bind(ModeloIARepositoryInterface::class, OllamaRepository::class);
        $this->app->bind(LimitadorConsultasIA::class, LimitadorConsultasCache::class);
        $this->app->bind(AuthRepositoryInterface::class, AuthRepository::class);
        $this->app->bind(CorreoRepositoryInterface::class, function (): CorreoRepositoryInterface {
            return config('correo.driver') === 'log'
                ? new CorreoLogRepository
                : new CorreoResendRepository;
        });
        $this->app->bind(DashboardRepositoryInterface::class, DashboardRepository::class);
        $this->app->bind(EmpleadosRepositoryInterface::class, EmpleadosRepository::class);
        $this->app->bind(CatalogoFuncionesRepositoryInterface::class, CatalogoFuncionesEnConfig::class);
        $this->app->bind(AutorizadorCapacidades::class, AutorizadorCapacidadesPorRol::class);
        $this->app->bind(ResolutorAmbito::class, ResolutorAmbitoUnidad::class);
        $this->app->bind(VerificadorModulo::class, VerificadorModuloProyecto::class);
        $this->app->bind(GastosComunesRepositoryInterface::class, GastosComunesRepository::class);
        $this->app->bind(PasarelaWebpay::class, TransbankWebpay::class);
        $this->app->bind(AlmacenArchivos::class, fn (): AlmacenArchivos => (new FabricaAlmacenes)->crear());

        // El asistente extrae texto desde una ruta física: sus PDFs se quedan
        // en un disco local aunque las imágenes se guarden en S3.
        $almacenDocumentos = fn (): AlmacenArchivos => new AlmacenEnDisco(
            (string) config('archivos.documentos_disco', 'public'),
        );

        $this->app->when(AsistenteAdminController::class)
            ->needs(AlmacenArchivos::class)
            ->give($almacenDocumentos);

        $this->app->when(DocumentoRepository::class)
            ->needs(AlmacenArchivos::class)
            ->give($almacenDocumentos);

        $this->app->bind(InfraestructuraRepositoryInterface::class, InfraestructuraRepository::class);
        $this->app->bind(PaqueteriaRepositoryInterface::class, PaqueteriaRepository::class);
        $this->app->bind(ServiciosRepositoryInterface::class, ServiciosRepository::class);
        $this->app->bind(MarketplaceRepositoryInterface::class, MarketplaceRepository::class);
        $this->app->bind(NotificacionesRepositoryInterface::class, NotificacionesRepository::class);
        $this->app->bind(ReservasRepositoryInterface::class, ReservasRepository::class);
        $this->app->bind(ComunicadosRepositoryInterface::class, ComunicadosRepository::class);
        $this->app->bind(ConserjeRepositoryInterface::class, ConserjeRepository::class);
        $this->app->bind(ControlAccesoRepositoryInterface::class, ControlAccesoRepository::class);
        $this->app->bind(ResidenteRepositoryInterface::class, ResidenteRepository::class);
        $this->app->bind(SuperadminRepositoryInterface::class, SuperadminRepository::class);
        $this->app->bind(VotacionesRepositoryInterface::class, VotacionesRepository::class);
        $this->app->bind(ReporteDiarioRepositoryInterface::class, ReporteDiarioRepository::class);
        $this->app->bind(AgregadorReporteDiarioInterface::class, AgregadorReporteDiario::class);
        $this->app->bind(GeneradorPdfReporteInterface::class, ReportePdfDompdf::class);
        $this->app->bind(ConsultaPagosGastoComunInterface::class, ConsultaPagosGastoComun::class);
        $this->app->bind(GeneradorPdfPagosGastoComunInterface::class, ReportePagosGastoComunPdfDompdf::class);
        $this->app->bind(ConsultaMovimientosPaqueteriaInterface::class, ConsultaMovimientosPaqueteria::class);
        $this->app->bind(GeneradorPdfHistorialPaqueteriaInterface::class, HistorialPaqueteriaPdfDompdf::class);
        $this->app->bind(ConsultaMovimientosReservasInterface::class, ConsultaMovimientosReservas::class);
        $this->app->bind(GeneradorPdfHistorialQuinchoInterface::class, HistorialQuinchoPdfDompdf::class);
        $this->app->bind(ConsultaMovimientosCambioUnidadInterface::class, ConsultaMovimientosCambioUnidad::class);
        $this->app->bind(GeneradorPdfHistorialCambioUnidadInterface::class, HistorialCambioUnidadPdfDompdf::class);
        $this->app->bind(ConsultaMovimientosSolicitudesResidenteInterface::class, ConsultaMovimientosSolicitudesResidente::class);
        $this->app->bind(GeneradorPdfHistorialSolicitudesResidenteInterface::class, HistorialSolicitudesResidentePdfDompdf::class);
        $this->app->bind(ConsultaHistorialGastoComunUnidadInterface::class, ConsultaHistorialGastoComunUnidad::class);
        $this->app->bind(GeneradorPdfHistorialGastoComunUnidadInterface::class, HistorialGastoComunUnidadPdfDompdf::class);
        $this->app->bind(AlmacenReportesInterface::class, fn (): AlmacenReportesInterface => new AlmacenReportesDisco(
            (string) config('reportes.disco', 'reportes'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->limitarIntentosDeLogin();

        Event::listen(PaqueteRegistrado::class, NotificarPaqueteRegistrado::class);
        Event::listen(PaqueteRetirado::class, NotificarPaqueteRetirado::class);
        Event::listen(PublicacionEnviadaARevision::class, NotificarPublicacionEnRevision::class);
        Event::listen(PublicacionAprobadaMarketplace::class, NotificarPublicacionAprobada::class);
        Event::listen(PublicacionRechazadaMarketplace::class, NotificarPublicacionRechazada::class);
        Event::listen(PublicacionEliminadaPorModeracion::class, NotificarPublicacionModerada::class);
        Event::listen(TrabajadorPublicado::class, NotificarTrabajadorPublicado::class);
        Event::listen(SolicitudAprobada::class, NotificarSolicitudAprobada::class);
        Event::listen(SolicitudRechazada::class, NotificarSolicitudRechazada::class);
        Event::listen(SolicitudUnidadCreada::class, NotificarSolicitudUnidadCreada::class);
        Event::listen(VinculoAsignado::class, NotificarVinculoAsignado::class);
        Event::listen(VinculoCerrado::class, NotificarVinculoCerrado::class);
        Event::listen(ReservaSolicitada::class, NotificarReservaPendiente::class);
        Event::listen(ReservaAprobada::class, NotificarReservaAprobada::class);
        Event::listen(ReservaPagada::class, NotificarReservaPagada::class);
        Event::listen(ReservaPagoExpirado::class, NotificarReservaPagoExpirado::class);
        Event::listen(ReservaRechazada::class, NotificarReservaRechazada::class);
        Event::listen(ReservaCancelada::class, NotificarReservaCancelada::class);
        Event::listen(ComunicadoPublicado::class, NotificarComunicadoPublicado::class);
        Event::listen(BoletaGastoComunGenerada::class, NotificarBoletaGastoComun::class);
    }

    /**
     * Freno a la fuerza bruta en el login: 5 intentos por minuto por cuenta
     * desde una IP, y 20 por minuto por IP aunque cambie el correo.
     */
    private function limitarIntentosDeLogin(): void
    {
        RateLimiter::for('login', function (Request $request): array {
            $correo = mb_strtolower(trim((string) $request->input('email')));
            $ip = (string) $request->ip();

            $respuesta = static fn (Request $request, array $headers) => response()->json([
                'message' => 'Demasiados intentos de inicio de sesión. Intenta nuevamente en '
                    .($headers['Retry-After'] ?? 60).' segundos.',
            ], 429, $headers);

            return [
                Limit::perMinute(5)->by('login:correo:'.$correo.'|'.$ip)->response($respuesta),
                Limit::perMinute(20)->by('login:ip:'.$ip)->response($respuesta),
            ];
        });
    }
}
