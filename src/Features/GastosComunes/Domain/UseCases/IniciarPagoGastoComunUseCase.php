<?php

namespace Features\GastosComunes\Domain\UseCases;

use Features\GastosComunes\Domain\Entities\EstadoPagoGastoComun;
use Features\GastosComunes\Domain\Entities\PagoIniciadoGastoComun;
use Features\GastosComunes\Domain\Exceptions\PagoGastoComunInvalidoException;
use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;
use Features\Pagos\Domain\Contracts\PasarelaWebpay;
use Illuminate\Support\Str;
use Throwable;

final class IniciarPagoGastoComunUseCase
{
    public function __construct(
        private readonly GastosComunesRepositoryInterface $repository,
        private readonly PasarelaWebpay $pasarela,
    ) {}

    public function execute(
        string $usuarioId,
        string $proyectoId,
        string $boletaId,
        bool $incluirMultas = false,
    ): PagoIniciadoGastoComun {
        $boleta = $this->repository->obtenerBoletaPagable($boletaId, $proyectoId, $usuarioId);

        $multas = $this->repository->obtenerMultasPagablesDeBoleta($boleta->id());

        if (! $incluirMultas && $multas['obligatorias'] && $multas['monto'] > 0) {
            throw PagoGastoComunInvalidoException::becauseMultaObligatoria();
        }

        $montoMultas = $incluirMultas ? $multas['monto'] : 0;
        $montoTotal = $boleta->totalAPagar() + $montoMultas;
        $multaIds = $incluirMultas ? $multas['multa_ids'] : [];

        $buyOrder = 'GC'.strtoupper(Str::random(20));
        $sessionId = 'S'.Str::random(40);
        $pago = $this->repository->crearPagoIniciado(
            boletaId: $boleta->id(),
            proyectoId: $proyectoId,
            usuarioId: $usuarioId,
            buyOrder: $buyOrder,
            sessionId: $sessionId,
            monto: $montoTotal,
            incluyeMultas: $incluirMultas && $montoMultas > 0,
            montoMultas: $montoMultas,
            multaIds: $multaIds,
        );

        try {
            $transaccion = $this->pasarela->iniciar(
                $buyOrder,
                $sessionId,
                $montoTotal,
                (string) (config('transbank.return_url') ?: url('/api/pagos/webpay/retorno')),
            );
        } catch (Throwable $exception) {
            $this->repository->marcarPagoFallido(
                $pago->id(),
                EstadoPagoGastoComun::Rechazado,
            );

            throw $exception;
        }

        $this->repository->actualizarPagoToken(
            $pago->id(),
            $transaccion->token(),
            $transaccion->url(),
        );

        return new PagoIniciadoGastoComun(
            pagoId: $pago->id(),
            token: $transaccion->token(),
            urlWebpay: $transaccion->url(),
            monto: $montoTotal,
        );
    }
}
