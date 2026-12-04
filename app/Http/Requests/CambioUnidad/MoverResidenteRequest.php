<?php

namespace App\Http\Requests\CambioUnidad;

use Illuminate\Foundation\Http\FormRequest;

final class MoverResidenteRequest extends FormRequest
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
        ];
    }
}
