<?php

namespace Features\GastosComunes\Domain\UseCases;

use Features\GastosComunes\Domain\Contracts\PasarelaWebpay;
use Features\GastosComunes\Domain\Entities\EstadoPagoGastoComun;
use Features\GastosComunes\Domain\Entities\PagoGastoComun;
use Features\GastosComunes\Domain\Exceptions\PagoGastoComunInvalidoException;
use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;

final class ConfirmarPagoGastoComunUseCase
{
    public function __construct(
        private readonly GastosComunesRepositoryInterface $repository,
        private readonly PasarelaWebpay $pasarela,
    ) {}

    public function execute(string $token): PagoGastoComun
    {
        $pago = $this->repository->obtenerPagoPorToken($token);

        if ($pago === null) {
            throw PagoGastoComunInvalidoException::becausePagoNoEncontrado();
        }

        if ($pago->estado() === EstadoPagoGastoComun::Aprobado) {
            return $pago;
        }

        $resultado = $this->pasarela->confirmar($token);

        if ($resultado->aprobado()) {
            return $this->repository->marcarPagoAprobado($pago->id(), $resultado);
        }

        return $this->repository->marcarPagoFallido(
            $pago->id(),
            EstadoPagoGastoComun::Rechazado,
            $resultado,
        );
    }
}
