<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RegistroAcceso extends Model
{
    use HasFactory;

    protected $table = 'registros_acceso';

    protected $fillable = [
        'proyecto_id',
        'visita_id',
        'unidad_principal_id',
        'usuario_residente_id',
        'tipo_persona',
        'nombre',
        'documento',
        'tipo_movimiento',
        'registro_entrada_id',
        'ocurrido_at',
        'registrado_por',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'ocurrido_at' => 'datetime',
        ];
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class);
    }

    public function visita(): BelongsTo
    {
        return $this->belongsTo(Visita::class);
    }

    public function unidadPrincipal(): BelongsTo
    {
        return $this->belongsTo(UnidadPrincipal::class);
    }

    public function usuarioResidente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_residente_id');
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    public function salida(): HasOne
    {
        return $this->hasOne(RegistroAcceso::class, 'registro_entrada_id');
    }

    public function vehiculo(): HasOne
    {
        return $this->hasOne(RegistroVehiculo::class, 'registro_acceso_id');
    }
}
