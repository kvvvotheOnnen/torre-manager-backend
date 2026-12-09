<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class PagoGastoComun extends Model
{
    protected $table = 'gastos_comunes_pagos';

    protected $fillable = [
        'boleta_id',
        'proyecto_id',
        'unidad_principal_id',
        'usuario_id',
        'buy_order',
        'session_id',
        'token_ws',
        'url_webpay',
        'monto',
        'incluye_multas',
        'monto_multas',
        'multa_ids',
        'estado',
        'response_code',
        'estado_transbank',
        'authorization_code',
        'payment_type_code',
        'installments_number',
        'card_last4',
        'vci',
        'transaccion_en',
        'pagado_en',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'integer',
            'incluye_multas' => 'boolean',
            'monto_multas' => 'integer',
            'multa_ids' => 'array',
            'response_code' => 'integer',
            'installments_number' => 'integer',
            'transaccion_en' => 'datetime',
            'pagado_en' => 'datetime',
            'payload' => 'array',
        ];
    }

    public function boleta(): BelongsTo
    {
        return $this->belongsTo(BoletaGastoComun::class, 'boleta_id');
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class);
    }

    public function unidadPrincipal(): BelongsTo
    {
        return $this->belongsTo(UnidadPrincipal::class, 'unidad_principal_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
