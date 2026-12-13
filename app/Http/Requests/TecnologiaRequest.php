<?php

namespace App\Http\Requests;

use App\Enums\TipoTecnologia;
use App\Models\Unidad;
use Illuminate\Validation\Rule;

class TecnologiaRequest extends FormularioBase
{
    protected function hashids(): array
    {
        return ['unidad_id' => Unidad::class];
    }

    protected function booleanos(): array
    {
        return ['activo'];
    }

    public function rules(): array
    {
        $tecnologia = $this->route('tecnologia');
        $reglas = [
            // Sin unidad = equipo en almacen, devuelto o fuera de una unidad (se indica la ubicacion)
            'unidad_id' => ['nullable', 'integer', 'exists:unidades,id'],
            'tipo' => array_filter([
                'required', Rule::enum(TipoTecnologia::class),
                $this->filled('unidad_id') ? Rule::unique('tecnologias')->where('unidad_id', $this->input('unidad_id'))->ignore($tecnologia) : null,
            ]),
            'codigo' => ['nullable', 'string', 'max:20', Rule::unique('tecnologias')->where('tipo', $this->input('tipo'))->ignore($tecnologia)],
            'numero_serie' => ['nullable', 'string', 'max:100'],
            'modelo' => ['nullable', 'string', 'max:100'],
            'fecha_instalacion' => ['nullable', 'date'],
            'ubicacion' => ['nullable', 'string', 'max:150'],
            'observaciones' => ['nullable', 'string', 'max:3000'],
            'nombre' => ['nullable', 'string', 'max:100'],
            'activo' => ['boolean'],
            'detalle' => ['nullable', 'array'],
        ];

        $tipo = TipoTecnologia::tryFrom((string) $this->input('tipo'));
        foreach ($tipo?->campos() ?? [] as $campo => $etiqueta) {
            $reglas["detalle.{$campo}"] = $campo === 'costo_plan' ? ['nullable', 'numeric', 'min:0'] : ['nullable', 'string', 'max:100'];
        }

        return $reglas;
    }

    public function messages(): array
    {
        return [
            'tipo.unique' => 'La unidad ya tiene registrada esa tecnologia. Retira la anterior (quitale la unidad) antes de asignar otra.',
            'codigo.unique' => 'Ya existe un equipo de ese tipo con ese codigo.',
        ];
    }

    /** Solo los campos del subtipo elegido. */
    public function detalle(): array
    {
        $tipo = TipoTecnologia::from($this->validated('tipo'));

        return array_intersect_key($this->validated('detalle') ?? [], $tipo->campos());
    }
}
