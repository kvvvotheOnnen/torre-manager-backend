<?php

namespace App\Models;

use Database\Factories\InstalacionExtraFactory;
use Features\Superadmin\Domain\Entities\InstalacionExtra as InstalacionExtraEntity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InstalacionExtra extends Model
{
    /** @use HasFactory<InstalacionExtraFactory> */
    use HasFactory;

    protected $table = 'instalaciones_extra';

    protected $fillable = [
        'proyecto_id',
        'nombre',
        'capacidad',
        'descripcion',
        'precio_referencia',
        'imagen',
        'reservable',
        'requiere_aprobacion',
        'dias_anticipacion',
        'atributos',
    ];

    protected function casts(): array
    {
        return [
            'capacidad' => 'integer',
            'precio_referencia' => 'integer',
            'reservable' => 'boolean',
            'requiere_aprobacion' => 'boolean',
            'dias_anticipacion' => 'integer',
            'atributos' => 'array',
        ];
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class);
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class, 'instalacion_extra_id');
    }

    public function toEntity(): InstalacionExtraEntity
    {
        return new InstalacionExtraEntity(
            id: (string) $this->getKey(),
            proyectoId: (string) $this->proyecto_id,
            nombre: $this->nombre,
            capacidad: (int) $this->capacidad,
            precioReferencia: (int) ($this->precio_referencia ?? 0),
            descripcion: $this->descripcion,
            atributos: $this->atributos ?? [],
        );
    }
}
