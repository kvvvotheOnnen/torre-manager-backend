<?php

namespace Features\ControlAcceso\Domain\UseCases;

use Features\Acceso\Domain\Repositories\VinculoUnidadRepositoryInterface;
use Features\ControlAcceso\Domain\Entities\EstadoVisita;
use Features\ControlAcceso\Domain\Entities\OrigenVisita;
use Features\ControlAcceso\Domain\Entities\Visita;
use Features\ControlAcceso\Domain\Exceptions\AccionControlAccesoNoPermitidaException;
use Features\ControlAcceso\Domain\Exceptions\ControlAccesoInvalidoException;
use Features\ControlAcceso\Domain\Repositories\ControlAccesoRepositoryInterface;
use Features\ControlAcceso\Domain\Services\VigenciaVisitaService;

final class CrearVisitaUseCase
{
    public function __construct(
        private readonly ControlAccesoRepositoryInterface $repositorio,
        private readonly VinculoUnidadRepositoryInterface $vinculos,
        private readonly VigenciaVisitaService $vigencias,
    ) {}

    public function execute(
        string $proyectoId,
        string $usuarioId,
        string $unidadPrincipalId,
        string $nombreVisitante,
        ?string $documento,
        ?string $telefono,
        int $cantidadPersonas,
        string $fecha,
        string $horaDesde,
        string $horaHasta,
        bool $requiereEstacionamiento,
        ?string $patente,
        ?string $notas,
    ): Visita {
        $configuracion = $this->repositorio->obtenerConfiguracion($proyectoId);
        $this->vigencias->validarCreacion(
            $fecha,
            $horaDesde,
            $horaHasta,
            $requiereEstacionamiento,
            $configuracion,
        );

        if (! $this->vinculos->unidadPerteneceAProyecto($unidadPrincipalId, $proyectoId)
            || (! $this->vinculos->esPropietarioActual($unidadPrincipalId, $usuarioId)
                && ! $this->vinculos->esOcupanteActual($unidadPrincipalId, $usuarioId))) {
            throw AccionControlAccesoNoPermitidaException::porqueNoHabitaLaUnidad();
        }

        $nombreVisitante = trim($nombreVisitante);

        if ($nombreVisitante === '') {
            throw ControlAccesoInvalidoException::porque('Debes indicar el nombre del visitante.');
        }

        if ($cantidadPersonas < 1 || $cantidadPersonas > 50) {
            throw ControlAccesoInvalidoException::porque('La cantidad de personas debe estar entre 1 y 50.');
        }

        return $this->repositorio->crearVisita([
            'proyecto_id' => $proyectoId,
            'unidad_principal_id' => $unidadPrincipalId,
            'usuario_id' => $usuarioId,
            'creado_por' => $usuarioId,
            'origen' => OrigenVisita::Residente->value,
            'nombre_visitante' => $nombreVisitante,
            'documento' => $this->limpiarOpcional($documento),
            'telefono' => $this->limpiarOpcional($telefono),
            'cantidad_personas' => $cantidadPersonas,
            'fecha' => $fecha,
            'hora_desde' => $horaDesde,
            'hora_hasta' => $horaHasta,
            'requiere_estacionamiento' => $requiereEstacionamiento,
            'patente' => $this->patente($patente),
            'notas' => $this->limpiarOpcional($notas),
            'estado' => EstadoVisita::Autorizada->value,
        ]);
    }

    private function limpiarOpcional(?string $valor): ?string
    {
        $valor = $valor !== null ? trim($valor) : null;

        return $valor === '' ? null : $valor;
    }

    private function patente(?string $patente): ?string
    {
        $patente = $this->limpiarOpcional($patente);

        return $patente !== null ? strtoupper($patente) : null;
    }
}
