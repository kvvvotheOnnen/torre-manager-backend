<?php

namespace Features\Acceso\Data\Repositories;

use App\Models\HistorialCambioUnidadResidente;
use DateTimeInterface;
use Features\Acceso\Domain\Entities\CambioUnidadHistorial;
use Features\Acceso\Domain\Repositories\HistorialCambioUnidadRepositoryInterface;

final class HistorialCambioUnidadRepository implements HistorialCambioUnidadRepositoryInterface
{
    public function listar(
        string $proyectoId,
        ?string $tipo = null,
        int $limite = 100,
    ): array {
        $consulta = HistorialCambioUnidadResidente::query()
            ->with('usuario')
            ->where('proyecto_id', $proyectoId);

        if ($tipo !== null && $tipo !== '') {
            $consulta->where('tipo', $tipo);
        }

        return $consulta
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(max(1, min(100, $limite)))
            ->get()
            ->map(fn (HistorialCambioUnidadResidente $cambio): CambioUnidadHistorial => new CambioUnidadHistorial(
                id: (string) $cambio->getKey(),
                usuarioNombre: $cambio->usuario?->nombre,
                tipo: (string) $cambio->tipo,
                resumen: (string) $cambio->resumen,
                creadoEn: $cambio->created_at?->format(DateTimeInterface::ATOM) ?? '',
                datos: $cambio->datos ?? [],
            ))
            ->all();
    }

    public function registrar(
        string $proyectoId,
        ?string $usuarioId,
        string $tipo,
        string $resumen,
        array $datos,
    ): void {
        HistorialCambioUnidadResidente::query()->create([
            'proyecto_id' => $proyectoId,
            'usuario_id' => $usuarioId,
            'tipo' => $tipo,
            'resumen' => $resumen,
            'datos' => $datos,
        ]);
    }
}
