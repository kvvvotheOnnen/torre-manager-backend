<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class ConfiguracionGastoComun extends Model
{
    protected $table = 'gastos_comunes_configuraciones';

    protected $fillable = [
        'proyecto_id',
        'dia_generacion',
        'dia_corte',
        'tasa_fondo_reserva',
        'tasa_interes_mora',
        'tarifa_m3_agua_caliente',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'dia_generacion' => 'integer',
            'dia_corte' => 'integer',
            'tasa_fondo_reserva' => 'decimal:4',
            'tasa_interes_mora' => 'decimal:4',
            'tarifa_m3_agua_caliente' => 'decimal:2',
        ];
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class);
    }

    public function tarifas(): HasMany
    {
        return $this->hasMany(TarifaGastoComunClasificacion::class, 'configuracion_id');
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function actualizador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
