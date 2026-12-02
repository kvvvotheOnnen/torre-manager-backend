<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reserva extends Model
{
    use HasFactory;

    protected $table = 'reservas';

    protected $fillable = [
        'proyecto_id',
        'instalacion_extra_id',
        'unidad_principal_id',
        'usuario_id',
        'fecha',
        'cantidad_personas',
        'motivo',
        'nombre_responsable',
        'acepta_terminos',
        'terminos_version',
        'estado',
        'motivo_rechazo',
        'decidido_por',
        'decidido_en',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'cantidad_personas' => 'integer',
            'acepta_terminos' => 'boolean',
            'decidido_en' => 'datetime',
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

    public function unidadPrincipal(): BelongsTo
    {
        return $this->belongsTo(UnidadPrincipal::class, 'unidad_principal_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function decididoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decidido_por');
    }
}
