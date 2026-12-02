<?php

namespace Features\ControlAcceso\Domain\UseCases;

use Features\ControlAcceso\Domain\Entities\EstadoVisita;
use Features\ControlAcceso\Domain\Entities\RegistroAcceso;
use Features\ControlAcceso\Domain\Entities\TipoMovimiento;
use Features\ControlAcceso\Domain\Exceptions\AccesoNoDisponibleException;
use Features\ControlAcceso\Domain\Exceptions\AccesoNoEncontradoException;
use Features\ControlAcceso\Domain\Repositories\ControlAccesoRepositoryInterface;
use Illuminate\Support\Facades\DB;

final class RegistrarSalidaUseCase
{
    public function __construct(
        private readonly ControlAccesoRepositoryInterface $repositorio,
    ) {}

    public function execute(
        string $accesoId,
        string $proyectoId,
        string $registradoPorId,
        bool $cerrarVehiculo,
    ): RegistroAcceso {
        $entrada = $this->repositorio->obtenerAcceso($accesoId, $proyectoId);

        if ($entrada === null) {
            throw AccesoNoEncontradoException::porqueNoExiste();
        }

        if (! $entrada->esEntrada() || ! $entrada->estaDentro()) {
            throw AccesoNoDisponibleException::porqueYaSalio();
        }

        return DB::transaction(function () use ($entrada, $proyectoId, $registradoPorId, $cerrarVehiculo): RegistroAcceso {
            $ahora = now();
            $salida = $this->repositorio->crearAcceso([
                'proyecto_id' => $proyectoId,
                'visita_id' => $entrada->visitaId(),
                'unidad_principal_id' => $entrada->unidadPrincipalId(),
                'usuario_residente_id' => $entrada->usuarioResidenteId(),
                'tipo_persona' => $entrada->tipoPersona()->value,
                'nombre' => $entrada->nombre(),
                'documento' => $entrada->documento(),
                'tipo_movimiento' => TipoMovimiento::Salida->value,
                'registro_entrada_id' => $entrada->id(),
                'ocurrido_at' => $ahora,
                'registrado_por' => $registradoPorId,
                'observaciones' => $entrada->observaciones(),
            ]);

            if ($cerrarVehiculo && $entrada->vehiculo() !== null) {
                $this->repositorio->cerrarVehiculo($entrada->vehiculo()->id(), $ahora->toDateTimeString());
            }

            if ($entrada->visitaId() !== null) {
                $this->repositorio->actualizarVisita($entrada->visitaId(), $proyectoId, [
                    'estado' => EstadoVisita::Finalizada->value,
                ]);
            }

            return $salida;
        });
    }
}
