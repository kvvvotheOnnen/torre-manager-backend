<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistroVehiculo extends Model
{
    use HasFactory;

    protected $table = 'registros_vehiculo';

    protected $fillable = [
        'proyecto_id',
        'unidad_principal_id',
        'visita_id',
        'registro_acceso_id',
        'estacionamiento_id',
        'patente',
        'tipo_vehiculo',
        'entrada_en',
        'salida_en',
        'vigencia_hasta',
        'registrado_por',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'entrada_en' => 'datetime',
            'salida_en' => 'datetime',
            'vigencia_hasta' => 'datetime',
        ];
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class);
    }

    public function unidadPrincipal(): BelongsTo
    {
        return $this->belongsTo(UnidadPrincipal::class);
    }

    public function visita(): BelongsTo
    {
        return $this->belongsTo(Visita::class);
    }

    public function registroAcceso(): BelongsTo
    {
        return $this->belongsTo(RegistroAcceso::class);
    }

    public function estacionamiento(): BelongsTo
    {
        return $this->belongsTo(UnidadAccesoria::class, 'estacionamiento_id');
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }
}
