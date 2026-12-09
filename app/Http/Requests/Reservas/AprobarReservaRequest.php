<?php

namespace App\Http\Requests\Reservas;

use Illuminate\Foundation\Http\FormRequest;

final class AprobarReservaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('monto')) {
            return;
        }

        $valor = $this->input('monto');

        if (is_int($valor)) {
            return;
        }

        $digitos = preg_replace('/\D/', '', (string) $valor);
        $this->merge([
            'monto' => $digitos === '' ? null : (int) $digitos,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'monto' => ['required', 'integer', 'min:0', 'max:100000000'],
        ];
    }
}
