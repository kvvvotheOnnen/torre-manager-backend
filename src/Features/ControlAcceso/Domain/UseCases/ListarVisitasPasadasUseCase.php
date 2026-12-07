<?php

namespace Features\ControlAcceso\Domain\UseCases;

use Features\ControlAcceso\Domain\Entities\EstadoVisita;
use Features\ControlAcceso\Domain\Entities\Visita;
use Features\ControlAcceso\Domain\Repositories\ControlAccesoRepositoryInterface;
use Features\ControlAcceso\Domain\Services\VigenciaVisitaService;

final class ListarVisitasPasadasUseCase
{
    public function __construct(
        private readonly ControlAccesoRepositoryInterface $repositorio,
        private readonly VigenciaVisitaService $vigencias,
    ) {}

    /** @return Visita[] */
    public function execute(string $proyectoId): array
    {
        $configuracion = $this->repositorio->obtenerConfiguracion($proyectoId);
        $hoy = $this->vigencias->hoy($configuracion);
        $candidatas = $this->repositorio->listarVisitasPasadas($proyectoId, $hoy);

        $pasadas = [];
        foreach ($candidatas as $visita) {
            if ($visita->estado() === EstadoVisita::Autorizada) {
                if (! $this->vigencias->estadoVencido($visita, $configuracion)) {
                    continue;
                }

                $pasadas[] = $visita->conEstado(EstadoVisita::Vencida);

                continue;
            }

            if (! $visita->estado()->estaActiva()) {
                $pasadas[] = $visita;
            }
        }

        return $pasadas;
    }
}
