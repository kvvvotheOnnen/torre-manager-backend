<?php

namespace App\Http\Requests\GastosComunes;

use Illuminate\Foundation\Http\FormRequest;

final class GuardarPeriodoGastoComunRequest extends FormRequest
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
            'total_gastos_ordinarios' => ['required', 'integer', 'min:0'],
            'total_gastos_extraordinarios' => ['required', 'integer', 'min:0'],
        ];
    }
}
