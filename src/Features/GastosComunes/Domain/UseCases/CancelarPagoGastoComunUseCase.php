<?php

namespace Features\GastosComunes\Domain\UseCases;

use Features\GastosComunes\Domain\Entities\EstadoPagoGastoComun;
use Features\GastosComunes\Domain\Entities\PagoGastoComun;
use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;

final class CancelarPagoGastoComunUseCase
{
    public function __construct(
        private readonly GastosComunesRepositoryInterface $repository,
    ) {}

    public function execute(string $token): ?PagoGastoComun
    {
        $pago = $this->repository->obtenerPagoPorToken($token);

        if ($pago === null) {
            return null;
        }

        if ($pago->estado() === EstadoPagoGastoComun::Aprobado) {
            return $pago;
        }

        return $this->repository->marcarPagoFallido(
            $pago->id(),
            EstadoPagoGastoComun::Cancelado,
        );
    }
}
