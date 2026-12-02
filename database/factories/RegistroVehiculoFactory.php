<?php

namespace Database\Factories;

use App\Models\Proyecto;
use App\Models\RegistroVehiculo;
use App\Models\UnidadPrincipal;
use App\Models\User;
use Features\ControlAcceso\Domain\Entities\TipoVehiculo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RegistroVehiculo>
 */
class RegistroVehiculoFactory extends Factory
{
    protected $model = RegistroVehiculo::class;

    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'unidad_principal_id' => UnidadPrincipal::factory(),
            'visita_id' => null,
            'registro_acceso_id' => null,
            'estacionamiento_id' => null,
            'patente' => strtoupper(fake()->bothify('????##')),
            'tipo_vehiculo' => TipoVehiculo::Residente->value,
            'entrada_en' => now(),
            'salida_en' => null,
            'vigencia_hasta' => null,
            'registrado_por' => User::factory(),
            'observaciones' => null,
        ];
    }
}
