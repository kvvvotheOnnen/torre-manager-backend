<?php

namespace App\Http\Requests\ControlAcceso;

use Illuminate\Foundation\Http\FormRequest;

final class StoreVisitaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'unidad_principal_id' => ['required', 'integer', 'min:1'],
            'nombre_visitante' => ['required', 'string', 'max:120'],
            'documento' => ['nullable', 'string', 'max:40'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'cantidad_personas' => ['required', 'integer', 'min:1', 'max:50'],
            'fecha' => ['required', 'date_format:Y-m-d'],
            'hora_desde' => ['required', 'date_format:H:i'],
            'hora_hasta' => ['required', 'date_format:H:i', 'after:hora_desde'],
            'requiere_estacionamiento' => ['boolean'],
            'patente' => ['nullable', 'string', 'max:12'],
            'notas' => ['nullable', 'string', 'max:300'],
        ];
    }
}
