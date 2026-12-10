<?php

namespace Features\Reportes\Domain\Entities;

final class ContenidoReporteDiario
{
    /**
     * @param  array<string, mixed>  $resumen
     * @param  array<int, array<string, mixed>>  $multas
     * @param  array<int, array<string, mixed>>  $gastos
     * @param  array<int, array<string, mixed>>  $solicitudesCreadas
     * @param  array<int, array<string, mixed>>  $solicitudesDecididas
     * @param  array<int, array<string, mixed>>  $cambiosUnidad
     * @param  array<int, array<string, mixed>>  $paquetesRecibidos
     * @param  array<int, array<string, mixed>>  $paquetesRetirados
     * @param  array<int, array<string, mixed>>  $votacionesIniciadas
     * @param  array<int, array<string, mixed>>  $votos
     */
    public function __construct(
        private readonly string $proyectoId,
        private readonly string $proyectoNombre,
        private readonly string $fecha,
        private readonly array $resumen,
        private readonly array $multas,
        private readonly array $gastos,
        private readonly array $solicitudesCreadas,
        private readonly array $solicitudesDecididas,
        private readonly array $cambiosUnidad,
        private readonly array $paquetesRecibidos,
        private readonly array $paquetesRetirados,
        private readonly array $votacionesIniciadas,
        private readonly array $votos,
    ) {}

    public function proyectoId(): string
    {
        return $this->proyectoId;
    }

    public function proyectoNombre(): string
    {
        return $this->proyectoNombre;
    }

    public function fecha(): string
    {
        return $this->fecha;
    }

    /** @return array<string, mixed> */
    public function resumen(): array
    {
        return $this->resumen;
    }

    /** @return array<int, array<string, mixed>> */
    public function multas(): array
    {
        return $this->multas;
    }

    /** @return array<int, array<string, mixed>> */
    public function gastos(): array
    {
        return $this->gastos;
    }

    /** @return array<int, array<string, mixed>> */
    public function solicitudesCreadas(): array
    {
        return $this->solicitudesCreadas;
    }

    /** @return array<int, array<string, mixed>> */
    public function solicitudesDecididas(): array
    {
        return $this->solicitudesDecididas;
    }

    /** @return array<int, array<string, mixed>> */
    public function cambiosUnidad(): array
    {
        return $this->cambiosUnidad;
    }

    /** @return array<int, array<string, mixed>> */
    public function paquetesRecibidos(): array
    {
        return $this->paquetesRecibidos;
    }

    /** @return array<int, array<string, mixed>> */
    public function paquetesRetirados(): array
    {
        return $this->paquetesRetirados;
    }

    /** @return array<int, array<string, mixed>> */
    public function votacionesIniciadas(): array
    {
        return $this->votacionesIniciadas;
    }

    /** @return array<int, array<string, mixed>> */
    public function votos(): array
    {
        return $this->votos;
    }

    /** @return array<string, mixed> */
    public function aArray(): array
    {
        return [
            'proyecto_id' => $this->proyectoId,
            'proyecto_nombre' => $this->proyectoNombre,
            'fecha' => $this->fecha,
            'resumen' => $this->resumen,
            'multas' => $this->multas,
            'gastos' => $this->gastos,
            'solicitudes_creadas' => $this->solicitudesCreadas,
            'solicitudes_decididas' => $this->solicitudesDecididas,
            'cambios_unidad' => $this->cambiosUnidad,
            'paquetes_recibidos' => $this->paquetesRecibidos,
            'paquetes_retirados' => $this->paquetesRetirados,
            'votaciones_iniciadas' => $this->votacionesIniciadas,
            'votos' => $this->votos,
        ];
    }
}
