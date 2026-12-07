<?php

namespace App\Http\Requests;

use App\Enums\EstadoEquipoRondin;
use App\Models\ChecklistRondin;
use App\Models\Unidad;
use Illuminate\Validation\Rule;

/** Registro del rondin desde el panel (con foto como archivo). */
class ChecklistRondinRequest extends FormularioBase
{
    protected function hashids(): array
    {
        return ['unidad_id' => Unidad::class];
    }

    protected function booleanos(): array
    {
        return ['sin_bateria', 'quitar_foto'];
    }

    public function rules(): array
    {
        return array_merge(self::reglasComunes($this->boolean('sin_bateria')), [
            'foto' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:' . (int) config('rondines.foto_max_kb', 12288)],
            'quitar_foto' => ['boolean'],
        ]);
    }

    /** Reglas que comparten panel y app. */
    public static function reglasComunes(bool $withoutBattery): array
    {
        $rules = [
            'unidad_id' => ['required', 'integer', 'exists:unidades,id'],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'hora' => ['required', 'date_format:H:i'],
            'sin_bateria' => ['boolean'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ];
        foreach (array_keys(ChecklistRondin::EQUIPOS) as $field) {
            // Sin batería no se exige el estado de los equipos
            $rules[$field] = [Rule::requiredIf(! $withoutBattery), 'nullable', Rule::enum(EstadoEquipoRondin::class)];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'barras.required' => 'Indica el estado de las barras o marca "Sin batería".',
            'telpo.required' => 'Indica el estado del Telpo o marca "Sin batería".',
            'mdvr.required' => 'Indica el estado del MDVR / camaras o marca "Sin batería".',
            'fecha.before_or_equal' => 'La fecha no puede ser futura.',
        ];
    }

    public function attributes(): array
    {
        return parent::attributes() + ['mdvr' => 'MDVR / camaras', 'foto' => 'foto de la unidad'];
    }
}
