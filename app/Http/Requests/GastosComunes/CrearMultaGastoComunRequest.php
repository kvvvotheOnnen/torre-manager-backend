<?php

namespace App\Http\Requests\GastosComunes;

use Illuminate\Foundation\Http\FormRequest;

final class CrearMultaGastoComunRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'unidad_principal_id' => ['required', 'integer', 'exists:unidades_principales,id'],
            'monto' => ['required', 'integer', 'min:100', 'max:10000000'],
            'motivo' => ['required', 'string', 'max:255'],
        ];
    }
}
