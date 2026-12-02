<?php

namespace Database\Factories;

use App\Models\Proyecto;
use App\Models\RegistroAcceso;
use App\Models\UnidadPrincipal;
use App\Models\User;
use Features\ControlAcceso\Domain\Entities\TipoMovimiento;
use Features\ControlAcceso\Domain\Entities\TipoPersona;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RegistroAcceso>
 */
class RegistroAccesoFactory extends Factory
{
    protected $model = RegistroAcceso::class;

    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'visita_id' => null,
            'unidad_principal_id' => UnidadPrincipal::factory(),
            'usuario_residente_id' => User::factory(),
            'tipo_persona' => TipoPersona::Propietario->value,
            'nombre' => fake()->name(),
            'documento' => fake()->numerify('########-#'),
            'tipo_movimiento' => TipoMovimiento::Entrada->value,
            'registro_entrada_id' => null,
            'ocurrido_at' => now(),
            'registrado_por' => User::factory(),
            'observaciones' => null,
        ];
    }
}
