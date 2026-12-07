<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Votacion extends Model
{
    protected $table = 'votaciones';

    protected $fillable = [
        'proyecto_id',
        'titulo',
        'descripcion',
        'fecha_inicio',
        'fecha_fin',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
        ];
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class);
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function opciones(): HasMany
    {
        return $this->hasMany(VotacionOpcion::class)->orderBy('orden');
    }

    public function votos(): HasMany
    {
        return $this->hasMany(VotacionVoto::class);
    }
}
