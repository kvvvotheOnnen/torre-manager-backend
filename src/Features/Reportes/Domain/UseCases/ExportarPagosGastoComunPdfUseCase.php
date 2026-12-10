<?php

namespace Features\Reportes\Domain\UseCases;

use Features\Reportes\Domain\Contracts\GeneradorPdfPagosGastoComunInterface;

/** Genera al vuelo el PDF de pagos de gasto común de un período. */
final class ExportarPagosGastoComunPdfUseCase
{
    public function __construct(
        private readonly ConsultarPagosGastoComunUseCase $consultar,
        private readonly GeneradorPdfPagosGastoComunInterface $generador,
    ) {}

    public function execute(string $proyectoId, string $periodo, string $zona): string
    {
        return $this->generador->generar(
            $this->consultar->execute($proyectoId, $periodo, $zona),
        );
    }
}
