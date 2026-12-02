<?php

namespace App\Http\Requests\Comunicados;

use Features\Comunicados\Domain\Entities\CategoriaComunicado;
use Features\Comunicados\Domain\Entities\DestinatariosComunicado;
use Features\Comunicados\Domain\Entities\TipoComunicado;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreComunicadoRequest extends FormRequest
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
            'tipo' => ['required', Rule::enum(TipoComunicado::class)],
            'titulo' => ['required', 'string', 'max:150'],
            'mensaje' => ['required', 'string', 'max:5000'],
            'categoria' => ['required', Rule::enum(CategoriaComunicado::class)],
            'destinatarios' => ['required', Rule::enum(DestinatariosComunicado::class)],
            'archivo' => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:'.config('archivos.max_kb'),
            ],
        ];
    }
}
