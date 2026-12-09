<?php

namespace App\Console\Commands;

use Features\Reservas\Domain\UseCases\ExpirarReservasPendientesDePagoUseCase;
use Illuminate\Console\Command;

final class ExpirarPagosReservas extends Command
{
    protected $signature = 'reservas:expirar-pagos';

    protected $description = 'Expira reservas aprobadas cuyo plazo de pago venció y libera el día.';

    public function handle(ExpirarReservasPendientesDePagoUseCase $expirar): int
    {
        $cantidad = $expirar->execute();

        $this->info("Reservas expiradas: {$cantidad}");

        return self::SUCCESS;
    }
}
