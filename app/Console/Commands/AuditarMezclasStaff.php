<?php

namespace App\Console\Commands;

use App\Models\ProyectoUsuario;
use App\Models\UnidadPrincipal;
use App\Models\UnidadUsuario;
use Illuminate\Console\Command;

final class AuditarMezclasStaff extends Command
{
    protected $signature = 'staff:auditar-mezclas
                            {--detalle : Muestra los IDs de los proyectos donde el usuario es staff}';

    protected $description = 'Reporta cuentas de staff que también tienen ocupación o vínculos de unidad.';

    public function handle(): int
    {
        $membresiasStaff = ProyectoUsuario::query()
            ->whereIn('rol', ['administrador', 'conserje'])
            ->where('estado', 'activo')
            ->get()
            ->groupBy('usuario_id');

        $filas = [];

        foreach ($membresiasStaff as $usuarioId => $membresias) {
            $vinculos = UnidadUsuario::query()
                ->where('usuario_id', $usuarioId)
                ->where('es_actual', true)
                ->count();

            $membresiasOcupacion = ProyectoUsuario::query()
                ->where('usuario_id', $usuarioId)
                ->where('estado', 'activo')
                ->whereIn('rol', ['residente', 'propietario'])
                ->count();

            $unidadesLegacy = UnidadPrincipal::query()
                ->where('residente_id', $usuarioId)
                ->count();

            if ($vinculos === 0 && $membresiasOcupacion === 0 && $unidadesLegacy === 0) {
                continue;
            }

            $fila = [
                'usuario_id' => $usuarioId,
                'roles_staff' => $membresias->pluck('rol')->unique()->implode(', '),
                'proyectos_staff' => $membresias->pluck('proyecto_id')->unique()->count(),
                'vinculos_unidad' => $vinculos,
                'membresias_ocupacion' => $membresiasOcupacion,
                'unidades_legacy' => $unidadesLegacy,
            ];

            if ($this->option('detalle')) {
                $fila['proyectos'] = $membresias->pluck('proyecto_id')->unique()->implode(', ');
            }

            $filas[] = $fila;
        }

        if ($filas === []) {
            $this->info('No se encontraron mezclas entre staff y ocupación.');

            return self::SUCCESS;
        }

        $this->warn(count($filas).' cuenta(s) de staff con mezcla detectada.');

        $columnas = array_keys($filas[0]);
        $this->table($columnas, array_map(
            static fn (array $fila): array => array_values($fila),
            $filas,
        ));

        $this->line('Esta auditoría es solo lectura: no modifica datos.');

        return self::SUCCESS;
    }
}
