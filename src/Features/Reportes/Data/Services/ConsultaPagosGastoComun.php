<?php

namespace Features\Reportes\Data\Services;

use App\Models\PagoGastoComun;
use App\Models\Proyecto;
use Carbon\CarbonImmutable;
use Features\Reportes\Domain\Contracts\ConsultaPagosGastoComunInterface;
use Features\Reportes\Domain\Entities\FilaPagoGastoComun;
use Features\Reportes\Domain\Entities\PeriodoPagos;

final class ConsultaPagosGastoComun implements ConsultaPagosGastoComunInterface
{
    public function nombreProyecto(string $proyectoId): ?string
    {
        $nombre = Proyecto::query()->whereKey($proyectoId)->value('nombre');

        return $nombre !== null ? (string) $nombre : null;
    }

    public function pagosAprobados(string $proyectoId, PeriodoPagos $periodo): array
    {
        $zona = $periodo->fin()->getTimezone()->getName();
        $inicio = CarbonImmutable::instance($periodo->inicio())->utc();
        $fin = CarbonImmutable::instance($periodo->fin())->utc();

        return PagoGastoComun::query()
            ->with('unidadPrincipal.agrupacion')
            ->where('proyecto_id', $proyectoId)
            ->where('estado', 'aprobado')
            ->where('pagado_en', '>=', $inicio)
            ->where('pagado_en', '<', $fin)
            ->orderBy('pagado_en')
            ->orderBy('id')
            ->get()
            ->map(function (PagoGastoComun $pago) use ($zona): FilaPagoGastoComun {
                $unidad = (string) ($pago->unidadPrincipal?->identificador ?? '');
                $agrupacion = (string) ($pago->unidadPrincipal?->agrupacion?->nombre ?? '');

                return new FilaPagoGastoComun(
                    unidad: $agrupacion !== '' ? $agrupacion.' - '.$unidad : $unidad,
                    multa: (int) $pago->monto_multas,
                    total: (int) $pago->monto,
                    pagadoEn: (string) $pago->pagado_en?->timezone($zona)->format('d/m/Y H:i'),
                );
            })
            ->all();
    }
}
