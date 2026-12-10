<?php

namespace App\Http\Requests\CambioUnidad;

use Features\Acceso\Domain\Entities\TipoVinculo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class AnexarResidenteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'usuario_id' => ['required', 'integer', 'min:1', 'exists:usuarios,id'],
            'unidad_principal_id' => ['required', 'integer', 'min:1'],
            'tipo_vinculo' => [
                'required',
                'string',
                Rule::in([
                    TipoVinculo::Propietario->value,
                    TipoVinculo::Arrendatario->value,
                ]),
            ],
        ];
    }
}
