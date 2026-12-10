<?php

namespace App\Http\Requests\Superadmin;

use Features\Superadmin\Domain\Entities\TipoCondominio;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CrearProyectoRequest extends FormRequest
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
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'tipo_condominio' => [
                'required',
                'string',
                Rule::in(self::tiposCreables()),
            ],
            'modulos' => ['required', 'array', 'min:1'],
            'modulos.*' => ['string', 'in:infraestructura'],

            'agrupaciones' => ['required', 'array', 'min:1'],
            'agrupaciones.*.nombre' => ['required', 'string', 'max:255'],
            'agrupaciones.*.tipo' => ['required', 'string', 'in:edificio,torre,bloque,manzana'],
            'agrupaciones.*.prefijo' => ['nullable', 'string', 'max:100'],
            'agrupaciones.*.piso_desde' => ['nullable', 'integer', 'min:0'],
            'agrupaciones.*.piso_hasta' => ['nullable', 'integer', 'min:0'],
            'agrupaciones.*.unidades_por_piso' => ['nullable', 'integer', 'min:1', 'max:100'],
            'agrupaciones.*.cantidad' => ['nullable', 'integer', 'min:1', 'max:500'],
            'agrupaciones.*.pisos_excepcion' => ['sometimes', 'array'],
            'agrupaciones.*.pisos_excepcion.*.piso' => ['required', 'integer', 'min:0'],
            'agrupaciones.*.pisos_excepcion.*.sin_unidades' => ['sometimes', 'boolean'],
            'agrupaciones.*.pisos_excepcion.*.unidades' => ['sometimes', 'array'],
            'agrupaciones.*.pisos_excepcion.*.unidades.*.identificador' => ['nullable', 'string', 'max:255'],
            'agrupaciones.*.pisos_excepcion.*.unidades.*.tipo' => ['required', 'string', 'in:simple,instalacion'],

            'instalaciones' => ['nullable', 'array'],
            'instalaciones.*.nombre' => ['required_with:instalaciones', 'string', 'max:255'],
            'instalaciones.*.capacidad' => ['required_with:instalaciones', 'integer', 'min:1', 'max:500'],
            'instalaciones.*.descripcion' => ['nullable', 'string', 'max:100'],
            'instalaciones.*.atributos' => ['nullable', 'array'],

            'estacionamientos' => ['nullable', 'integer', 'min:0', 'max:999'],
            'bodegas' => ['nullable', 'integer', 'min:0', 'max:999'],

            'admin_ids' => ['required', 'array', 'min:1', 'max:8'],
            'admin_ids.*' => ['integer'],
        ];
    }

    /** @return string[] */
    private static function tiposCreables(): array
    {
        return array_map(
            static fn (TipoCondominio $tipo): string => $tipo->value,
            TipoCondominio::creables(),
        );
    }
}
