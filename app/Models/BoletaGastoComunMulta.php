<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class BoletaGastoComunMulta extends Model
{
    protected $table = 'gastos_comunes_boletas_multas';

    protected $fillable = [
        'boleta_id',
        'multa_id',
        'monto',
        'orden_presentacion',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'integer',
            'orden_presentacion' => 'integer',
        ];
    }

    public function boleta(): BelongsTo
    {
        return $this->belongsTo(BoletaGastoComun::class, 'boleta_id');
    }

    public function multa(): BelongsTo
    {
        return $this->belongsTo(MultaGastoComun::class, 'multa_id');
    }
}
