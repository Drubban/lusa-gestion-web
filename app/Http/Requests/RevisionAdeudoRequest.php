<?php

namespace App\Http\Requests;

use App\Enums\DictamenAdeudo;
use App\Models\Ingeniero;
use App\Models\Operador;
use App\Models\Unidad;
use App\Rules\FirmaPng;
use Illuminate\Validation\Rule;

class RevisionAdeudoRequest extends FormularioBase
{
    protected function hashids(): array
    {
        return ['operador_id' => Operador::class, 'unidad_id' => Unidad::class, 'ingeniero_id' => Ingeniero::class];
    }

    protected function booleanos(): array
    {
        return ['revision_opto', 'revision_videos'];
    }

    public function rules(): array
    {
        return [
            'operador_id' => ['required', 'integer', 'exists:operadores,id'],
            'unidad_id' => ['required', 'integer', 'exists:unidades,id'],
            'ingeniero_id' => ['required', 'integer', 'exists:ingenieros,id'],
            'fecha_adeudo' => ['required', 'date', 'before_or_equal:today'],
            'fecha_revision' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:fecha_adeudo'],
            'hora_revision' => ['required', 'date_format:H:i'],
            'monto_reclamado' => ['required', 'numeric', 'min:0', 'max:9999999'],
            // Lo que realmente se ajusto; puede quedar vacio mientras la revision esta pendiente
            'monto_ajustado' => ['nullable', 'numeric', 'min:0', 'lte:monto_reclamado'],
            'dejo_80_efectivo' => ['required', 'in:0,1'],
            'tiene_tarea' => ['required', 'in:0,1'],
            'revision_opto' => ['boolean'],
            'revision_videos' => ['boolean', function ($attribute, $value, $fail) {
                if (! $value && ! $this->boolean('revision_opto')) {
                    $fail('Marca al menos un tipo de revision (optocontrol o videos).');
                }
            }],
            'dictamen' => ['required', Rule::enum(DictamenAdeudo::class)],
            'observaciones' => ['nullable', 'string', 'max:3000'],
            'firmas' => ['nullable', 'array'],
            'firmas.operador' => ['nullable', new FirmaPng],
            'firmas.ingeniero' => ['nullable', new FirmaPng],
        ];
    }

    public function messages(): array
    {
        return ['monto_ajustado.lte' => 'El total ajustado no puede ser mayor que el monto que reclama.'];
    }

    public function attributes(): array
    {
        return parent::attributes() + [
            'ingeniero_id' => 'ingeniero',
            'fecha_adeudo' => 'fecha del adeudo',
            'fecha_revision' => 'fecha de revision',
            'monto_reclamado' => 'monto que reclama',
            'monto_ajustado' => 'total ajustado',
            'dejo_80_efectivo' => 'dejo el 80% en efectivo',
            'tiene_tarea' => 'tiene tarea',
        ];
    }
}
