<?php

namespace App\Http\Requests\Reservas;

use Illuminate\Foundation\Http\FormRequest;

final class StoreReservaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'instalacion_extra_id' => ['required', 'integer', 'min:1'],
            'unidad_principal_id' => ['required', 'integer', 'min:1'],
            'fecha' => ['required', 'date_format:Y-m-d'],
            'cantidad_personas' => ['required', 'integer', 'min:1', 'max:1000'],
            'motivo' => ['required', 'string', 'max:300'],
            'nombre_responsable' => ['required', 'string', 'max:120'],
            'acepta_terminos' => ['required', 'accepted'],
        ];
    }
}
