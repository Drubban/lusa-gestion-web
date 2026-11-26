<?php

namespace App\Http\Requests;

use App\Enums\EstadoActividad;
use Illuminate\Validation\Rule;

class ActividadGeneralRequest extends FormularioBase
{
    public function rules(): array
    {
        return [
            'fecha' => ['required', 'date'],
            'area' => ['required', 'string', 'max:150'],
            'problema' => ['nullable', 'required_without:solucion', 'string', 'max:3000'],
            'solucion' => ['nullable', 'string', 'max:3000'],
            'status' => ['required', Rule::enum(EstadoActividad::class)],
            'atendio' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return ['problema.required_without' => 'Describe el problema o la actividad realizada.'];
    }
}
