<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class VotacionVoto extends Model
{
    protected $table = 'votacion_votos';

    protected $fillable = [
        'votacion_id',
        'opcion_id',
        'usuario_id',
    ];

    public function votacion(): BelongsTo
    {
        return $this->belongsTo(Votacion::class);
    }

    public function opcion(): BelongsTo
    {
        return $this->belongsTo(VotacionOpcion::class, 'opcion_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
