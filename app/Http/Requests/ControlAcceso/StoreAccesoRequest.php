<?php

namespace App\Http\Requests\ControlAcceso;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class StoreAccesoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'tipo_persona' => ['required', 'string', 'in:propietario,arrendatario,residente,familiar,visita,otro'],
            'visita_id' => ['nullable', 'integer', 'min:1'],
            'unidad_principal_id' => ['nullable', 'integer', 'min:1'],
            'usuario_residente_id' => ['nullable', 'integer', 'min:1'],
            'nombre' => ['nullable', 'string', 'max:120'],
            'documento' => ['nullable', 'string', 'max:40'],
            'patente' => ['nullable', 'string', 'max:12'],
            'usar_estacionamiento' => ['boolean'],
            'estacionamiento_id' => ['nullable', 'integer', 'min:1'],
            'observaciones' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $tipo = (string) $this->input('tipo_persona');
            $esVisita = $tipo === 'visita';

            if ($esVisita && $this->input('visita_id') === null) {
                if ($this->input('unidad_principal_id') === null) {
                    $validator->errors()->add('unidad_principal_id', 'La unidad es obligatoria para una visita espontánea.');
                }

                if (trim((string) $this->input('nombre')) === '') {
                    $validator->errors()->add('nombre', 'El nombre del visitante es obligatorio.');
                }
            }

            if (! $esVisita) {
                if ($this->input('unidad_principal_id') === null) {
                    $validator->errors()->add('unidad_principal_id', 'La unidad es obligatoria.');
                }

                if (trim((string) $this->input('nombre')) === '') {
                    $validator->errors()->add('nombre', 'El nombre de la persona es obligatorio.');
                }
            }

            if (! $esVisita && in_array($tipo, ['propietario', 'arrendatario', 'residente', 'familiar'], true)
                && $this->input('usuario_residente_id') === null) {
                $validator->errors()->add('usuario_residente_id', 'El residente es obligatorio.');
            }

            if ($this->boolean('usar_estacionamiento') && trim((string) $this->input('patente')) === '') {
                $validator->errors()->add('patente', 'La patente es obligatoria para usar estacionamiento.');
            }
        });
    }
}
