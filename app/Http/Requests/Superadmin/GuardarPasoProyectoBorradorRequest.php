<?php

namespace App\Http\Requests\Superadmin;

use Features\Dashboard\Domain\Entities\ModuloGeneral;
use Features\Superadmin\Domain\Entities\TipoCondominio;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarPasoProyectoBorradorRequest extends FormRequest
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
            'nombre' => ['sometimes', 'string', 'max:255'],
            'descripcion' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'tipo_condominio' => [
                'sometimes',
                'string',
                Rule::in(self::tiposCreables()),
            ],

            'agrupaciones' => ['sometimes', 'array', 'min:1'],
            'agrupaciones.*.nombre' => ['required_with:agrupaciones', 'string', 'max:255'],
            'agrupaciones.*.tipo' => ['required_with:agrupaciones', 'string', 'in:edificio,torre,bloque,manzana'],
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

            'clasificaciones' => ['sometimes', 'array'],
            'clasificaciones.*.nombre' => ['required', 'string', 'max:100'],
            'clasificaciones.*.unidades' => ['sometimes', 'array'],
            'clasificaciones.*.unidades.*.agrupacion' => ['required', 'string', 'max:255'],
            'clasificaciones.*.unidades.*.identificador' => ['required', 'string', 'max:255'],

            'instalaciones' => ['sometimes', 'array'],
            'instalaciones.*.nombre' => ['required_with:instalaciones', 'string', 'max:255'],
            'instalaciones.*.capacidad' => ['required_with:instalaciones', 'integer', 'min:1', 'max:500'],
            'instalaciones.*.descripcion' => ['nullable', 'string', 'max:100'],
            'instalaciones.*.atributos' => ['nullable', 'array'],

            'modulos' => ['sometimes', 'array'],
            'modulos.*' => ['string', 'in:infraestructura'],

            'modulos_deshabilitados' => ['sometimes', 'array'],
            'modulos_deshabilitados.*' => [
                'string',
                Rule::in(array_map(
                    static fn (ModuloGeneral $modulo) => $modulo->value,
                    ModuloGeneral::cases(),
                )),
            ],

            'admin_ids' => ['sometimes', 'array', 'max:8'],
            'admin_ids.*' => ['integer'],

            'administradores_nuevos' => ['sometimes', 'array', 'max:8'],
            'administradores_nuevos.*.nombre' => [
                'required_with:administradores_nuevos',
                'string',
                'max:255',
            ],
            'administradores_nuevos.*.correo' => [
                'required_with:administradores_nuevos',
                'string',
                'email',
                'max:255',
                'distinct',
                'unique:usuarios,email',
            ],
            'administradores_nuevos.*.password' => [
                'required_with:administradores_nuevos',
                'string',
                'min:8',
            ],

            'reset_estructura' => ['sometimes', 'boolean'],
            'finalizar' => ['sometimes', 'boolean'],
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
