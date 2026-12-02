<?php

namespace Database\Factories;

use App\Models\InstalacionExtra;
use App\Models\Proyecto;
use App\Models\Reserva;
use App\Models\UnidadPrincipal;
use App\Models\User;
use Features\Reservas\Domain\Entities\EstadoReserva;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reserva>
 */
class ReservaFactory extends Factory
{
    protected $model = Reserva::class;

    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'instalacion_extra_id' => fn (array $attributes) => InstalacionExtra::factory()
                ->create(['proyecto_id' => $attributes['proyecto_id']])
                ->getKey(),
            'unidad_principal_id' => UnidadPrincipal::factory(),
            'usuario_id' => User::factory(),
            'fecha' => now()->addDays(fake()->numberBetween(2, 20))->format('Y-m-d'),
            'cantidad_personas' => fake()->numberBetween(1, 12),
            'motivo' => fake()->sentence(8),
            'nombre_responsable' => fake()->name(),
            'acepta_terminos' => true,
            'terminos_version' => '2026-12-01',
            'estado' => EstadoReserva::Pendiente->value,
        ];
    }
}
