<?php

namespace App\Http\Requests;

use App\Enums\AreaCredencial;
use App\Enums\TipoCredencial;
use Illuminate\Validation\Rule;

class CredencialRequest extends FormularioBase
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $limpiar = fn ($v) => is_string($v) ? trim($v) : $v;
        $this->merge(array_map($limpiar, $this->only(['nombre_equipo', 'usuario', 'area_detalle', 'pertenece_a', 'direccion', 'numero_serie', 'responsable_clave', 'responsable_nombre'])));
    }

    public function rules(): array
    {
        $creando = ! $this->route('credencial');

        return [
            'tipo' => ['required', Rule::enum(TipoCredencial::class)],
            'nombre_equipo' => ['required', 'string', 'max:150'],
            'usuario' => ['required', 'string', 'max:190'],
            // Al editar, dejarla vacia conserva la contraseña actual
            'contrasena' => [$creando ? 'required' : 'nullable', 'string', 'max:500'],
            'area' => ['required', Rule::enum(AreaCredencial::class)],
            'area_detalle' => ['nullable', Rule::requiredIf($this->input('area') === AreaCredencial::Otra->value), 'string', 'max:100'],
            'pertenece_a' => ['nullable', 'string', 'max:150'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'numero_serie' => ['nullable', 'string', 'max:100'],
            'responsable_clave' => ['nullable', 'string', 'max:20'],
            'responsable_nombre' => ['nullable', 'string', 'max:150'],
            'notas' => ['nullable', 'string', 'max:3000'],
        ];
    }

    public function attributes(): array
    {
        return parent::attributes() + [
            'nombre_equipo' => 'nombre del equipo',
            'usuario' => 'usuario o correo',
            'contrasena' => 'contraseña',
            'area_detalle' => 'nombre del area',
            'pertenece_a' => 'a quien pertenece',
            'responsable_clave' => 'clave del responsable',
            'responsable_nombre' => 'nombre del responsable',
        ];
    }
}
