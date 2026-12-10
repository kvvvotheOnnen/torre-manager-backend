<?php

namespace Features\Reportes\Domain\Repositories;

use Features\Reportes\Domain\Entities\EstadoReporteDiario;
use Features\Reportes\Domain\Entities\ReporteDiario;

interface ReporteDiarioRepositoryInterface
{
    public function buscar(string $proyectoId, string $fecha): ?ReporteDiario;

    /** @return ReporteDiario[] */
    public function listar(string $proyectoId, int $limite = 30): array;

    /**
     * @param  array<string, mixed>  $datos
     */
    public function guardar(
        string $proyectoId,
        string $fecha,
        EstadoReporteDiario $estado,
        ?string $ruta = null,
        ?int $tamano = null,
        ?string $error = null,
        array $datos = [],
        string $origen = 'manual',
    ): ReporteDiario;
}
