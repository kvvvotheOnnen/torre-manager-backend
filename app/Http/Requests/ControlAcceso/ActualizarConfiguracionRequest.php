<?php

namespace App\Http\Requests\ControlAcceso;

use Illuminate\Foundation\Http\FormRequest;

final class ActualizarConfiguracionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'hora_limite' => ['required', 'date_format:H:i'],
            'minutos_tolerancia' => ['required', 'integer', 'min:0', 'max:120'],
        ];
    }
}
