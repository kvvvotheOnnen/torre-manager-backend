<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Empleado extends Model
{
    protected $table = 'empleados';

    protected $fillable = [
        'proyecto_id',
        'nombre_completo',
        'ocupacion',
        'rut',
        'telefono',
        'telefono_emergencia',
        'sueldo_bruto',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'sueldo_bruto' => 'integer',
        ];
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class);
    }

    public function historial(): HasMany
    {
        return $this->hasMany(EmpleadoHistorial::class);
    }
}
