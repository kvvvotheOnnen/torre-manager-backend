<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class PeriodoGastoComun extends Model
{
    protected $table = 'gastos_comunes_periodos';

    protected $fillable = [
        'proyecto_id',
        'periodo',
        'total_gastos_ordinarios',
        'total_gastos_extraordinarios',
        'tasa_fondo_reserva',
        'tasa_interes_mora',
        'tarifa_m3_agua_caliente',
        'estado',
        'generado_at',
        'generado_por',
    ];

    protected function casts(): array
    {
        return [
            'total_gastos_ordinarios' => 'integer',
            'total_gastos_extraordinarios' => 'integer',
            'tasa_fondo_reserva' => 'decimal:4',
            'tasa_interes_mora' => 'decimal:4',
            'tarifa_m3_agua_caliente' => 'decimal:2',
            'generado_at' => 'datetime',
        ];
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class);
    }

    public function boletas(): HasMany
    {
        return $this->hasMany(BoletaGastoComun::class, 'periodo_id');
    }

    public function generador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generado_por');
    }
}
