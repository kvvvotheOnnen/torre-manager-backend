<?php

namespace Features\Reportes\Data\Services;

use App\Models\BoletaGastoComun;
use App\Models\MultaGastoComun;
use App\Models\PagoGastoComun;
use App\Models\Proyecto;
use App\Models\UnidadPrincipal;
use Carbon\CarbonImmutable;
use Features\Reportes\Domain\Contracts\ConsultaPagosGastoComunInterface;
use Features\Reportes\Domain\Entities\FilaPagoGastoComun;
use Features\Reportes\Domain\Entities\MetricasPagosGastoComun;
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

    public function metricas(string $proyectoId, PeriodoPagos $periodo): MetricasPagosGastoComun
    {
        $inicio = CarbonImmutable::instance($periodo->inicio())->utc();
        $fin = CarbonImmutable::instance($periodo->fin())->utc();

        // Base: unidades con boleta en el período del mes; si no hay, todas.
        $base = $periodo->esMensual()
            ? BoletaGastoComun::query()
                ->whereHas('periodo', fn ($q) => $q
                    ->where('proyecto_id', $proyectoId)
                    ->where('periodo', $periodo->clave()))
                ->distinct()
                ->pluck('unidad_principal_id')
                ->map(fn ($id): int => (int) $id)
                ->all()
            : [];
        $baseEsBoletas = $base !== [];

        if (! $baseEsBoletas) {
            $base = UnidadPrincipal::query()
                ->whereHas('agrupacion', fn ($q) => $q->where('proyecto_id', $proyectoId))
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();
        }

        $pagaron = PagoGastoComun::query()
            ->where('proyecto_id', $proyectoId)
            ->where('estado', 'aprobado')
            ->where('pagado_en', '>=', $inicio)
            ->where('pagado_en', '<', $fin)
            ->distinct()
            ->pluck('unidad_principal_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        // Multa vigente en el período: creada antes del fin y no eliminada
        // ni pagada antes del inicio.
        $multas = MultaGastoComun::query()
            ->where('proyecto_id', $proyectoId)
            ->where('created_at', '<', $fin)
            ->where(fn ($q) => $q->whereNull('eliminada_at')->orWhere('eliminada_at', '>=', $inicio))
            ->where(fn ($q) => $q->whereNull('pagada_at')->orWhere('pagada_at', '>=', $inicio))
            ->get(['unidad_principal_id', 'pagada_at']);

        $multadas = $multas->pluck('unidad_principal_id')->map(fn ($id): int => (int) $id)->unique();
        $multadasPagaron = $multas
            ->filter(fn (MultaGastoComun $multa): bool => $multa->pagada_at !== null
                && $multa->pagada_at->greaterThanOrEqualTo($inicio)
                && $multa->pagada_at->lessThan($fin))
            ->pluck('unidad_principal_id')
            ->map(fn ($id): int => (int) $id)
            ->unique();

        return new MetricasPagosGastoComun(
            unidadesBase: count($base),
            unidadesPagaron: count(array_intersect(array_unique($pagaron), $base)),
            unidadesMultadas: $multadas->count(),
            multadasPagaron: $multadasPagaron->count(),
            baseEsBoletas: $baseEsBoletas,
        );
    }
}
