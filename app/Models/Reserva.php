<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
        'monto',
        'estado_pago',
        'pago_expira_en',
        'pagado_en',
        'precio_referencia',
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
            'monto' => 'integer',
            'pago_expira_en' => 'datetime',
            'pagado_en' => 'datetime',
            'precio_referencia' => 'integer',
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

    public function pagos(): HasMany
    {
        return $this->hasMany(PagoReserva::class, 'reserva_id');
    }
}
