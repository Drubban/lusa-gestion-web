<?php

namespace App\Http\Requests\Concerns;

use App\Enums\TipoPersonaDocumento;
use Illuminate\Validation\Rule;

/** Validacion compartida de la persona en documentos de mantenimiento y capacitacion. */
trait ReglasPersona
{
    protected function reglasPersona(): array
    {
        $tipo = $this->input('persona_tipo', TipoPersonaDocumento::Operador->value);

        return [
            'persona_tipo' => ['nullable', Rule::enum(TipoPersonaDocumento::class)],
            'operador_id' => [Rule::requiredIf($tipo === TipoPersonaDocumento::Operador->value), 'nullable', 'integer', 'exists:operadores,id'],
            'persona_nombre' => [Rule::requiredIf($tipo !== TipoPersonaDocumento::Operador->value), 'nullable', 'string', 'max:150'],
            'persona_clave' => [Rule::requiredIf($tipo === TipoPersonaDocumento::NuevoIngreso->value), 'nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9-]+$/'],
        ];
    }

    /**
     * Compatibilidad con la version anterior de la app (no enviaba persona):
     * en la API, sin persona_tipo ni operador_id se usa el operador asignado a la unidad.
     */
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        if ($this->is('api/*') && ! $this->filled('persona_tipo') && ! $this->filled('operador_id') && $this->input('unidad_id')) {
            $asignado = \App\Models\Unidad::with('asignacionVigente')->find($this->input('unidad_id'))?->asignacionVigente?->operador_id;
            $this->merge(['operador_id' => $asignado]);
        }
    }

    protected function mensajesPersona(): array
    {
        return [
            'operador_id.required' => 'Selecciona al operador que trae la unidad.',
            'persona_nombre.required' => 'Escribe el nombre de la persona.',
            'persona_clave.required' => 'Escribe la clave del operador de nuevo ingreso.',
            'persona_clave.regex' => 'La clave solo puede tener letras, numeros y guion.',
        ];
    }
}
