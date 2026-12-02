<?php

namespace App\Models;

use Features\Comunicados\Domain\Entities\CategoriaComunicado;
use Features\Comunicados\Domain\Entities\DestinatariosComunicado;
use Features\Comunicados\Domain\Entities\EstadoComunicado;
use Features\Comunicados\Domain\Entities\TipoComunicado;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Comunicado extends Model
{
    use HasFactory;

    protected $table = 'comunicados';

    protected $fillable = [
        'proyecto_id',
        'tipo',
        'titulo',
        'mensaje',
        'categoria',
        'destinatarios',
        'estado',
        'archivo_ruta',
        'archivo_nombre',
        'archivo_mime',
        'requiere_confirmacion',
        'autor_id',
        'resuelto_por',
        'resuelto_en',
    ];

    protected function casts(): array
    {
        return [
            'tipo' => TipoComunicado::class,
            'categoria' => CategoriaComunicado::class,
            'destinatarios' => DestinatariosComunicado::class,
            'estado' => EstadoComunicado::class,
            'requiere_confirmacion' => 'boolean',
            'resuelto_en' => 'datetime',
        ];
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class);
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autor_id');
    }

    public function resueltoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resuelto_por');
    }

    public function lecturas(): HasMany
    {
        return $this->hasMany(ComunicadoLectura::class);
    }
}
