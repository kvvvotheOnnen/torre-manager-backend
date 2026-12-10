<?php

namespace App\Http\Requests\GastosComunes;

use App\Models\ClasificacionUnidad;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class GuardarConfiguracionGastoComunRequest extends FormRequest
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
            'dia_generacion' => ['required', 'integer', 'between:1,28'],
            'dia_corte' => ['sometimes', 'integer', 'between:1,28'],
            'tasa_fondo_reserva' => ['required', 'numeric', 'between:0,1'],
            'tasa_interes_mora' => ['required', 'numeric', 'between:0,1'],
            'tarifa_m3_agua_caliente' => ['required', 'numeric', 'min:0'],
            'tarifas' => ['required', 'array', 'min:1'],
            'tarifas.*.clasificacion_id' => ['nullable', 'integer', 'exists:clasificaciones_unidad,id'],
            'tarifas.*.alicuota' => ['required', 'numeric', 'between:0,1'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $proyectoId = $this->header('X-Proyecto-Id') ?? $this->input('proyecto_id');

            if ($proyectoId === null || $proyectoId === '') {
                return;
            }

            $validas = ClasificacionUnidad::query()
                ->where('proyecto_id', (string) $proyectoId)
                ->pluck('id')
                ->map(fn ($id): string => (string) $id)
                ->all();

            foreach ((array) $this->input('tarifas', []) as $indice => $tarifa) {
                $clasificacionId = $tarifa['clasificacion_id'] ?? null;

                if ($clasificacionId !== null && ! in_array((string) $clasificacionId, $validas, true)) {
                    $validator->errors()->add(
                        "tarifas.{$indice}.clasificacion_id",
                        'La clasificación no pertenece al proyecto activo.',
                    );
                }
            }
        });
    }
}
