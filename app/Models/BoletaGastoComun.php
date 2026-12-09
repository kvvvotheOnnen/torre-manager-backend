<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class BoletaGastoComun extends Model
{
    protected $table = 'gastos_comunes_boletas';

    protected $fillable = [
        'periodo_id',
        'unidad_principal_id',
        'clasificacion_id',
        'clasificacion_nombre',
        'alicuota',
        'cobro_ordinario',
        'cobro_extraordinario',
        'cobro_fondo_reserva',
        'consumo_m3',
        'cobro_consumo',
        'monto_uso_instalaciones',
        'monto_multas',
        'detalle_multas',
        'saldo_anterior',
        'interes_mora',
        'total_mes',
        'total_a_pagar',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'alicuota' => 'decimal:8',
            'cobro_ordinario' => 'integer',
            'cobro_extraordinario' => 'integer',
            'cobro_fondo_reserva' => 'integer',
            'consumo_m3' => 'decimal:2',
            'cobro_consumo' => 'integer',
            'monto_uso_instalaciones' => 'integer',
            'monto_multas' => 'integer',
            'detalle_multas' => 'array',
            'saldo_anterior' => 'integer',
            'interes_mora' => 'integer',
            'total_mes' => 'integer',
            'total_a_pagar' => 'integer',
        ];
    }

    public function periodo(): BelongsTo
    {
        return $this->belongsTo(PeriodoGastoComun::class, 'periodo_id');
    }

    public function unidadPrincipal(): BelongsTo
    {
        return $this->belongsTo(UnidadPrincipal::class, 'unidad_principal_id');
    }

    public function clasificacion(): BelongsTo
    {
        return $this->belongsTo(ClasificacionUnidad::class, 'clasificacion_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(PagoGastoComun::class, 'boleta_id');
    }

    public function multasPresentadas(): HasMany
    {
        return $this->hasMany(BoletaGastoComunMulta::class, 'boleta_id');
    }
}
