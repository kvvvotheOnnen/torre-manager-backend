<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class MultaGastoComun extends Model
{
    protected $table = 'gastos_comunes_multas';

    protected $fillable = [
        'proyecto_id',
        'unidad_principal_id',
        'monto',
        'motivo',
        'estado',
        'created_by',
        'eliminada_por',
        'eliminada_at',
        'pagada_at',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'integer',
            'eliminada_at' => 'datetime',
            'pagada_at' => 'datetime',
        ];
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class);
    }

    public function unidadPrincipal(): BelongsTo
    {
        return $this->belongsTo(UnidadPrincipal::class, 'unidad_principal_id');
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function eliminador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'eliminada_por');
    }

    public function presentaciones(): HasMany
    {
        return $this->hasMany(BoletaGastoComunMulta::class, 'multa_id');
    }
}
