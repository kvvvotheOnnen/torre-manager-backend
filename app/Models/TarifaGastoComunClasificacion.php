<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class TarifaGastoComunClasificacion extends Model
{
    protected $table = 'gastos_comunes_tarifas_clasificacion';

    protected $fillable = [
        'configuracion_id',
        'clasificacion_id',
        'alicuota',
    ];

    protected function casts(): array
    {
        return [
            'alicuota' => 'decimal:8',
        ];
    }

    public function configuracion(): BelongsTo
    {
        return $this->belongsTo(ConfiguracionGastoComun::class, 'configuracion_id');
    }

    public function clasificacion(): BelongsTo
    {
        return $this->belongsTo(ClasificacionUnidad::class, 'clasificacion_id');
    }
}
