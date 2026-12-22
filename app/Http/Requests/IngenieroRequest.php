<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class IngenieroRequest extends FormularioBase
{
    protected function booleanos(): array
    {
        return ['activo'];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge([
            'nombres' => trim((string) $this->input('nombres')),
            'apellidos' => trim((string) $this->input('apellidos')),
            'clave' => trim((string) $this->input('clave')),
        ]);
    }

    public function rules(): array
    {
        return [
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'clave' => ['required', 'digits:4', Rule::unique('ingenieros', 'clave')->ignore($this->route('ingeniero'))],
            'activo' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'clave.digits' => 'La clave de trabajo debe tener exactamente 4 digitos.',
            'clave.unique' => 'Ya hay un ingeniero con esa clave.',
        ];
    }
}
