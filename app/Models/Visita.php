<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Visita extends Model
{
    use HasFactory;

    protected $table = 'visitas';

    protected $fillable = [
        'proyecto_id',
        'unidad_principal_id',
        'usuario_id',
        'creado_por',
        'origen',
        'nombre_visitante',
        'documento',
        'telefono',
        'cantidad_personas',
        'fecha',
        'hora_desde',
        'hora_hasta',
        'requiere_estacionamiento',
        'patente',
        'notas',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'cantidad_personas' => 'integer',
            'requiere_estacionamiento' => 'boolean',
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

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    public function registrosAcceso(): HasMany
    {
        return $this->hasMany(RegistroAcceso::class);
    }

    public function registrosVehiculo(): HasMany
    {
        return $this->hasMany(RegistroVehiculo::class);
    }
}
