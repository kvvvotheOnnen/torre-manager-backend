<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class VotacionOpcion extends Model
{
    protected $table = 'votacion_opciones';

    protected $fillable = [
        'votacion_id',
        'etiqueta',
        'orden',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
        ];
    }

    public function votacion(): BelongsTo
    {
        return $this->belongsTo(Votacion::class);
    }

    public function votos(): HasMany
    {
        return $this->hasMany(VotacionVoto::class, 'opcion_id');
    }
}
