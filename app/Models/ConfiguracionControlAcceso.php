<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfiguracionControlAcceso extends Model
{
    protected $table = 'configuracion_control_acceso';

    protected $fillable = [
        'proyecto_id',
        'hora_limite_estacionamiento_visita',
        'minutos_tolerancia',
    ];

    protected function casts(): array
    {
        return [
            'minutos_tolerancia' => 'integer',
        ];
    }
}
