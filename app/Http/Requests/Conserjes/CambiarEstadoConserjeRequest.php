<?php

namespace App\Http\Requests\Conserjes;

use Illuminate\Foundation\Http\FormRequest;

final class CambiarEstadoConserjeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'estado' => ['required', 'string', 'in:activo,inactivo'],
        ];
    }
}
