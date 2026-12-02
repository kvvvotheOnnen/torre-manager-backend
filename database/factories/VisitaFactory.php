<?php

namespace Database\Factories;

use App\Models\Proyecto;
use App\Models\UnidadPrincipal;
use App\Models\User;
use App\Models\Visita;
use Features\ControlAcceso\Domain\Entities\EstadoVisita;
use Features\ControlAcceso\Domain\Entities\OrigenVisita;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Visita>
 */
class VisitaFactory extends Factory
{
    protected $model = Visita::class;

    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'unidad_principal_id' => UnidadPrincipal::factory(),
            'usuario_id' => User::factory(),
            'creado_por' => User::factory(),
            'origen' => OrigenVisita::Residente->value,
            'nombre_visitante' => fake()->name(),
            'documento' => fake()->numerify('########-#'),
            'telefono' => fake()->numerify('+56 9 #### ####'),
            'cantidad_personas' => fake()->numberBetween(1, 4),
            'fecha' => now()->format('Y-m-d'),
            'hora_desde' => '18:00',
            'hora_hasta' => '21:00',
            'requiere_estacionamiento' => false,
            'patente' => null,
            'notas' => null,
            'estado' => EstadoVisita::Autorizada->value,
        ];
    }
}
