<?php

namespace App\Http\Requests\SolicitudesResidente;

use Illuminate\Foundation\Http\FormRequest;

class SolicitarUnidadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'proyecto_id' => ['required', 'integer'],
            'unidad_principal_id' => ['required', 'integer'],
            'tipo_vinculo' => ['required', 'string', 'in:propietario,arrendatario'],
        ];
    }
}
