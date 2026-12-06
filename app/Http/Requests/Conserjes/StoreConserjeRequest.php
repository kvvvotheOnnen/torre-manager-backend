<?php

namespace App\Http\Requests\Conserjes;

use App\Rules\RutChileno;
use Illuminate\Foundation\Http\FormRequest;

final class StoreConserjeRequest extends FormRequest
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
            'nombre' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:255'],
            'rut' => ['required', 'string', 'max:12', new RutChileno],
        ];
    }
}
