<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ReporteDiario extends Model
{
    protected $table = 'reportes_diarios';

    protected $fillable = [
        'proyecto_id',
        'fecha',
        'estado',
        'origen',
        'ruta',
        'tamano',
        'generado_at',
        'error',
        'datos',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'tamano' => 'integer',
            'generado_at' => 'datetime',
            'datos' => 'array',
        ];
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class);
    }
}
