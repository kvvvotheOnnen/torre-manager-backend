<?php

namespace Features\Dashboard\Domain\UseCases;

use Carbon\CarbonImmutable;
use Features\Comunicados\Domain\Entities\Comunicado;
use Features\Comunicados\Domain\Entities\EstadoComunicado;
use Features\Comunicados\Domain\Entities\TipoComunicado;
use Features\Comunicados\Domain\Repositories\ComunicadosRepositoryInterface;
use Features\Dashboard\Domain\Contracts\AutorizadorCapacidades;
use Features\Dashboard\Domain\Contracts\VerificadorModulo;
use Features\Dashboard\Domain\Entities\DeudaResidenteDashboard;
use Features\Dashboard\Domain\Entities\EstadoVisualVotacion;
use Features\Dashboard\Domain\Entities\NoticiaResumenDashboard;
use Features\Dashboard\Domain\Entities\ProximoGastoComunDashboard;
use Features\Dashboard\Domain\Entities\ResumenResidenteDashboard;
use Features\Dashboard\Domain\Entities\VotacionResumenDashboard;
use Features\Dashboard\Domain\Repositories\DashboardRepositoryInterface;
use Features\GastosComunes\Domain\Entities\BoletaGastoComun;
use Features\GastosComunes\Domain\Entities\EstadoBoletaGastoComun;
use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;
use Features\Votaciones\Domain\Entities\Votacion;
use Features\Votaciones\Domain\Repositories\VotacionesRepositoryInterface;

final class ObtenerResumenResidenteDashboardUseCase
{
    private const LIMITE_NOTICIAS = 5;

    private const LIMITE_VOTACIONES = 5;

    private const DIAS_VOTACION_CERRADA = 7;

    public function __construct(
        private readonly DashboardRepositoryInterface $dashboard,
        private readonly AutorizadorCapacidades $autorizador,
        private readonly VerificadorModulo $modulos,
        private readonly GastosComunesRepositoryInterface $gastosComunes,
        private readonly ComunicadosRepositoryInterface $comunicados,
        private readonly VotacionesRepositoryInterface $votaciones,
    ) {}

    public function execute(string $usuarioId, string $proyectoId): ResumenResidenteDashboard
    {
        $proyecto = $this->dashboard->obtenerProyectoDelUsuario($usuarioId, $proyectoId);
        $proyectoActivoId = $proyecto->id();

        $deudas = null;
        $proximoGastoComun = null;

        if ($this->puedeVer($usuarioId, $proyectoActivoId, 'gastos.ver_propio', 'gastos_comunes')) {
            $estadoCuenta = $this->gastosComunes->obtenerEstadoCuenta($usuarioId, $proyectoActivoId);
            $deudas = new DeudaResidenteDashboard($estadoCuenta->totalPendiente());
            $proximoGastoComun = $this->proximaBoleta($estadoCuenta->boletas());
        }

        $noticias = [];
        if ($this->puedeVer($usuarioId, $proyectoActivoId, 'alertas.leer', 'alertas_noticias')) {
            $noticias = $this->noticias($proyectoActivoId, $usuarioId);
        }

        $votaciones = [];
        if ($this->puedeVer($usuarioId, $proyectoActivoId, 'votaciones.ver', 'votaciones')) {
            $votaciones = $this->votaciones($proyectoActivoId);
        }

        return new ResumenResidenteDashboard(
            deudas: $deudas,
            proximoGastoComun: $proximoGastoComun,
            noticias: $noticias,
            votaciones: $votaciones,
        );
    }

    /**
     * @param  BoletaGastoComun[]  $boletas
     */
    private function proximaBoleta(array $boletas): ?ProximoGastoComunDashboard
    {
        $pendientes = array_values(array_filter(
            $boletas,
            static fn (BoletaGastoComun $boleta): bool => $boleta->estado() === EstadoBoletaGastoComun::Pendiente,
        ));

        usort(
            $pendientes,
            static fn (BoletaGastoComun $a, BoletaGastoComun $b): int => strcmp($b->periodo(), $a->periodo()),
        );

        $boleta = $pendientes[0] ?? null;

        if ($boleta === null) {
            return null;
        }

        return new ProximoGastoComunDashboard(
            periodo: $boleta->periodo(),
            periodoNombre: $boleta->periodoNombre(),
            fechaGeneracion: $boleta->fechaGeneracion(),
            monto: $boleta->totalAPagar(),
        );
    }

    /**
     * @return NoticiaResumenDashboard[]
     */
    private function noticias(string $proyectoId, string $usuarioId): array
    {
        $noticias = $this->comunicados->listar(
            proyectoId: $proyectoId,
            usuarioId: $usuarioId,
            esGestor: false,
            tipo: TipoComunicado::Noticia,
            estado: EstadoComunicado::Publicada,
        );

        return array_map(
            static fn (Comunicado $noticia): NoticiaResumenDashboard => new NoticiaResumenDashboard(
                id: $noticia->id(),
                titulo: $noticia->titulo(),
                creadoEn: $noticia->creadoEn(),
            ),
            array_slice($noticias, 0, self::LIMITE_NOTICIAS),
        );
    }

    /**
     * @return VotacionResumenDashboard[]
     */
    private function votaciones(string $proyectoId): array
    {
        $hoy = CarbonImmutable::now('America/Santiago')->startOfDay();

        $visibles = array_values(array_filter(
            $this->votaciones->listar($proyectoId),
            static function (Votacion $votacion) use ($hoy): bool {
                if ($votacion->estado()->estaCerrada()) {
                    $fin = CarbonImmutable::createFromFormat(
                        'Y-m-d',
                        $votacion->fechaFin(),
                        'America/Santiago',
                    );
                    $fin = $fin === false ? null : $fin->startOfDay();

                    return $fin !== null
                        && $hoy->diffInDays($fin, false) >= -self::DIAS_VOTACION_CERRADA;
                }

                return $votacion->estado()->permiteVotar();
            },
        ));

        usort(
            $visibles,
            static function (Votacion $a, Votacion $b): int {
                $aActiva = $a->estado()->permiteVotar();
                $bActiva = $b->estado()->permiteVotar();

                if ($aActiva !== $bActiva) {
                    return $aActiva ? -1 : 1;
                }

                return $aActiva
                    ? strcmp($a->fechaFin(), $b->fechaFin())
                    : strcmp($b->fechaFin(), $a->fechaFin());
            },
        );

        return array_map(
            function (Votacion $votacion) use ($hoy): VotacionResumenDashboard {
                $fin = CarbonImmutable::createFromFormat(
                    'Y-m-d',
                    $votacion->fechaFin(),
                    'America/Santiago',
                );
                $fin = $fin === false ? null : $fin->startOfDay();

                $diasRestantes = $fin === null ? 0 : (int) $hoy->diffInDays($fin, false);

                $estadoVisual = $votacion->estado()->estaCerrada()
                    ? EstadoVisualVotacion::Finalizada
                    : ($diasRestantes <= 3
                        ? EstadoVisualVotacion::PorCaducar
                        : EstadoVisualVotacion::Vigente);

                return new VotacionResumenDashboard(
                    id: $votacion->id(),
                    titulo: $votacion->titulo(),
                    fechaFin: $votacion->fechaFin(),
                    estadoVisual: $estadoVisual,
                    diasRestantes: max(0, $diasRestantes),
                );
            },
            array_slice($visibles, 0, self::LIMITE_VOTACIONES),
        );
    }

    private function puedeVer(
        string $usuarioId,
        string $proyectoId,
        string $capacidad,
        string $modulo,
    ): bool {
        return $this->autorizador->puede($usuarioId, $proyectoId, $capacidad)
            && $this->modulos->estaHabilitado($usuarioId, $proyectoId, $modulo);
    }
}
