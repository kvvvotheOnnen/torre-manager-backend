<?php

namespace App\Http\Requests\Empleados;

use App\Rules\RutChileno;
use Illuminate\Foundation\Http\FormRequest;

final class StoreEmpleadoRequest extends FormRequest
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
            'nombre_completo' => ['required', 'string', 'max:255'],
            'ocupacion' => ['required', 'string', 'max:150'],
            'rut' => ['required', 'string', 'max:12', new RutChileno],
            'telefono' => ['required', 'string', 'max:30'],
            'telefono_emergencia' => ['required', 'string', 'max:30'],
        ];
    }
}
