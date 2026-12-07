<?php

namespace App\Http\Resources;

use App\Models\ChecklistRondin;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RondinResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $states = [];
        foreach (array_keys(ChecklistRondin::EQUIPOS) as $field) {
            $states[$field] = $this->{$field}?->value;
            $states[$field . '_etiqueta'] = $this->sin_bateria ? 'Sin batería' : $this->{$field}?->etiqueta();
        }

        return [
            'id' => $this->hashid,
            'uuid' => $this->uuid,
            'fecha' => $this->fecha?->toDateString(),
            'hora' => $this->hora_corta,
            'sin_bateria' => (bool) $this->sin_bateria,
            'observaciones' => $this->observaciones,
            'tiene_foto' => (bool) $this->foto,
            'tiene_falla' => $this->tiene_falla,
            'origen' => $this->origen,
            'unidad' => $this->whenLoaded('unidad', fn () => new UnidadResource($this->unidad)),
        ] + $states;
    }
}
