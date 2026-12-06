<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class EmpleadoHistorial extends Model
{
    protected $table = 'empleados_historial';

    protected $fillable = [
        'proyecto_id',
        'empleado_id',
        'empleado_nombre',
        'empleado_rut',
        'accion',
        'sueldo_anterior',
        'sueldo_nuevo',
        'usuario_id',
        'datos',
    ];

    protected function casts(): array
    {
        return [
            'sueldo_anterior' => 'integer',
            'sueldo_nuevo' => 'integer',
            'datos' => 'array',
        ];
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class);
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
