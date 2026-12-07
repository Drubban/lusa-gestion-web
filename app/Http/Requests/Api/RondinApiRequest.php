<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\ChecklistRondinRequest;
use App\Http\Requests\FormularioBase;
use App\Models\Unidad;

/**
 * Registro del rondin desde la app. La unidad llega por el token del QR o por
 * su id ofuscado; la foto viaja en base64 dentro del JSON para que la firma
 * HMAC cubra el cuerpo completo.
 */
class RondinApiRequest extends FormularioBase
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->tokenCan('rondines:escribir');
    }

    protected function hashids(): array
    {
        return ['unidad_id' => Unidad::class];
    }

    protected function booleanos(): array
    {
        return ['sin_bateria'];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        // Si llega el QR se resuelve la unidad antes de validar
        if (! $this->input('unidad_id') && $this->filled('token_qr')) {
            $this->merge(['unidad_id' => Unidad::where('token_qr', (string) $this->input('token_qr'))->value('id') ?? 0]);
        }
    }

    public function rules(): array
    {
        $rules = ChecklistRondinRequest::reglasComunes($this->boolean('sin_bateria'));
        // Tolerancia de un dia por diferencia de hora entre celular y servidor
        $rules['fecha'] = ['required', 'date', 'before_or_equal:tomorrow'];

        return $rules + [
            'uuid' => ['required', 'uuid'],
            'token_qr' => ['nullable', 'string', 'max:64'],
            // ~12 MB de imagen codificada en base64
            'foto_base64' => ['nullable', 'string', 'max:16800000'],
        ];
    }

    public function messages(): array
    {
        return (new ChecklistRondinRequest)->messages() + ['unidad_id.exists' => 'La unidad no está registrada.'];
    }
}
