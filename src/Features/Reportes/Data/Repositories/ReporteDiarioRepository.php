<?php

namespace Features\Reportes\Data\Repositories;

use App\Models\ReporteDiario as ReporteDiarioModel;
use DateTimeInterface;
use Features\Reportes\Domain\Entities\EstadoReporteDiario;
use Features\Reportes\Domain\Entities\ReporteDiario;
use Features\Reportes\Domain\Repositories\ReporteDiarioRepositoryInterface;
use Illuminate\Database\QueryException;

final class ReporteDiarioRepository implements ReporteDiarioRepositoryInterface
{
    public function buscar(string $proyectoId, string $fecha): ?ReporteDiario
    {
        $modelo = ReporteDiarioModel::query()
            ->where('proyecto_id', $proyectoId)
            ->whereDate('fecha', $fecha)
            ->first();

        return $modelo === null ? null : $this->aEntidad($modelo);
    }

    /** @return ReporteDiario[] */
    public function listar(string $proyectoId, int $limite = 30): array
    {
        return ReporteDiarioModel::query()
            ->where('proyecto_id', $proyectoId)
            ->orderByDesc('fecha')
            ->limit(max(1, min(100, $limite)))
            ->get()
            ->map(fn (ReporteDiarioModel $modelo): ReporteDiario => $this->aEntidad($modelo))
            ->all();
    }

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
    ): ReporteDiario {
        $atributos = [
            'estado' => $estado->value,
            'origen' => $origen,
            'ruta' => $ruta,
            'tamano' => $tamano,
            'generado_at' => $estado === EstadoReporteDiario::Generado ? now() : null,
            'error' => $error,
            'datos' => $datos === [] ? null : $datos,
        ];

        $modelo = ReporteDiarioModel::query()
            ->where('proyecto_id', $proyectoId)
            ->whereDate('fecha', $fecha)
            ->first();

        if ($modelo === null) {
            try {
                $modelo = ReporteDiarioModel::query()->create(array_merge([
                    'proyecto_id' => $proyectoId,
                    'fecha' => $fecha,
                ], $atributos));
            } catch (QueryException $exception) {
                // Otra generación concurrente insertó el registro justo antes;
                // se recupera y se actualiza en vez de propagar un 500.
                $modelo = ReporteDiarioModel::query()
                    ->where('proyecto_id', $proyectoId)
                    ->whereDate('fecha', $fecha)
                    ->first();

                if ($modelo === null) {
                    throw $exception;
                }

                $modelo->fill($atributos);
                $modelo->save();
            }
        } else {
            $modelo->fill($atributos);
            $modelo->save();
        }

        return $this->aEntidad($modelo);
    }

    private function aEntidad(ReporteDiarioModel $modelo): ReporteDiario
    {
        return new ReporteDiario(
            id: (string) $modelo->getKey(),
            proyectoId: (string) $modelo->proyecto_id,
            fecha: $modelo->fecha->format('Y-m-d'),
            estado: EstadoReporteDiario::tryFrom((string) $modelo->estado) ?? EstadoReporteDiario::Pendiente,
            origen: $modelo->origen,
            ruta: $modelo->ruta,
            tamano: $modelo->tamano,
            generadoEn: $modelo->generado_at?->format(DateTimeInterface::ATOM),
            error: $modelo->error,
        );
    }
}
