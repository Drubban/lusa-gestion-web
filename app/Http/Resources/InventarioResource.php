<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InventarioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->hashid,
            'fecha_entrega' => $this->fecha_entrega?->toDateString(),
            'categoria' => $this->categoria?->value,
            'categoria_etiqueta' => $this->categoria?->etiqueta(),
            'nombre' => $this->nombre,
            'marca' => $this->marca,
            'modelo' => $this->modelo,
            'numero_serie' => $this->numero_serie,
            'clave_inventario' => $this->clave_inventario,
            'estado' => $this->estado?->value,
            'estado_etiqueta' => $this->estado?->etiqueta(),
            'unidad_medida' => $this->unidad_medida,
            'ubicacion' => $this->ubicacion,
            'mac' => $this->mac,
            'folio_inventario' => $this->folio_inventario,
            'imei' => $this->imei,
            'sim' => $this->sim,
            'telefono' => $this->telefono,
            'cantidad' => $this->cantidad,
            'stock' => $this->stock,
            'entregado' => $this->entregado,
            'puesto' => $this->puesto,
            'sede' => $this->sede,
            'observaciones' => $this->observaciones,
            'nombre_recibe' => $this->nombre_recibe,
            'clave_empleado' => $this->clave_empleado,
            'area' => $this->area,
            'departamento' => $this->whenLoaded('departamento', fn () => $this->departamento?->nombre),
        ];
    }
}
