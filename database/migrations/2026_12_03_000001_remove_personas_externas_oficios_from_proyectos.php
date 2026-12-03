<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const MODULO = 'personas_externas_oficios';

    /**
     * El módulo "Personas externas para oficios" se elimina del catálogo
     * global. Se limpian sus referencias históricas en los proyectos.
     */
    public function up(): void
    {
        DB::table('proyectos')
            ->select(['id', 'modulos', 'modulos_deshabilitados'])
            ->chunkById(200, function ($proyectos): void {
                foreach ($proyectos as $proyecto) {
                    $cambios = [];

                    foreach (['modulos', 'modulos_deshabilitados'] as $columna) {
                        $valores = json_decode($proyecto->{$columna} ?? '[]', true);

                        if (! is_array($valores)) {
                            $valores = [];
                        }

                        $filtrados = array_values(array_filter(
                            $valores,
                            static fn (mixed $modulo) => $modulo !== self::MODULO,
                        ));

                        if ($filtrados !== $valores) {
                            $cambios[$columna] = json_encode($filtrados);
                        }
                    }

                    if ($cambios !== []) {
                        DB::table('proyectos')
                            ->where('id', $proyecto->id)
                            ->update($cambios);
                    }
                }
            });
    }

    public function down(): void
    {
        // No se restaura el módulo eliminado.
    }
};
