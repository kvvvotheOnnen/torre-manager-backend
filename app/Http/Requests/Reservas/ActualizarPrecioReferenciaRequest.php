<?php

namespace App\Http\Requests\Reservas;

use Illuminate\Foundation\Http\FormRequest;

final class ActualizarPrecioReferenciaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('precio_referencia')) {
            return;
        }

        $valor = $this->input('precio_referencia');

        if (is_int($valor)) {
            return;
        }

        $digitos = preg_replace('/\D/', '', (string) $valor);
        $this->merge([
            'precio_referencia' => $digitos === '' ? null : (int) $digitos,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'precio_referencia' => ['required', 'integer', 'min:0', 'max:100000000'],
        ];
    }
}
