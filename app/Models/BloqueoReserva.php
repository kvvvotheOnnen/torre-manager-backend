<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class BloqueoReserva extends Model
{
    protected $table = 'reservas_bloqueos';

    protected $fillable = [
        'proyecto_id',
        'instalacion_extra_id',
        'fecha',
        'motivo',
        'activo',
        'creado_por',
        'desbloqueado_por',
        'desbloqueado_en',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'activo' => 'boolean',
            'desbloqueado_en' => 'datetime',
        ];
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class);
    }

    public function instalacionExtra(): BelongsTo
    {
        return $this->belongsTo(InstalacionExtra::class, 'instalacion_extra_id');
    }

    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    public function desbloqueadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'desbloqueado_por');
    }
}
