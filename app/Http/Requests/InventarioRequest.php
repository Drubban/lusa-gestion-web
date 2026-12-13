<?php

namespace App\Http\Requests;

use App\Enums\CategoriaInventario;
use App\Enums\EstadoInventario;
use App\Models\Departamento;
use Illuminate\Validation\Rule;

/**
 * Formulario unico de inventario. Las categorias de equipo exigen modelo y
 * numero de serie unico; las de consumo exigen cantidad.
 */
class InventarioRequest extends FormularioBase
{
    protected function hashids(): array
    {
        return ['departamento_id' => Departamento::class];
    }

    public function rules(): array
    {
        $esEquipo = in_array($this->input('categoria'), CategoriaInventario::valoresEquipo(), true);

        return [
            'folio_inventario' => ['nullable', 'integer', 'min:1', Rule::unique('inventario')->ignore($this->route('inventario'))],
            'fecha_entrega' => ['nullable', 'date', 'before_or_equal:today'],
            'departamento_id' => ['nullable', 'integer', 'exists:departamentos,id'],
            'area' => ['nullable', 'string', 'max:100'],
            'sede' => ['nullable', 'string', 'max:100'],
            'nombre_recibe' => ['nullable', 'string', 'max:100'],
            'clave_empleado' => ['nullable', 'string', 'max:50'],
            'puesto' => ['nullable', 'string', 'max:100'],
            'categoria' => ['required', Rule::enum(CategoriaInventario::class)],
            'nombre' => ['required', 'string', 'max:100'],
            'marca' => ['nullable', 'string', 'max:100'],
            'modelo' => [Rule::requiredIf($esEquipo), 'nullable', 'string', 'max:100'],
            // El numero de serie solo es unico entre equipos (los consumibles repiten modelo/lote)
            // En celulares/TPV el IMEI identifica al equipo, por eso basta serie o IMEI
            'numero_serie' => array_filter([Rule::requiredIf($esEquipo && ! $this->filled('imei')), 'nullable', 'string', 'max:100',
                $esEquipo ? Rule::unique('inventario')->ignore($this->route('inventario'))->where(fn ($q) => $q->whereIn('categoria', CategoriaInventario::valoresEquipo())) : null]),
            'imei' => ['nullable', 'string', 'max:100'],
            'sim' => ['nullable', 'string', 'max:100'],
            'telefono' => ['nullable', 'string', 'max:50'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:100000'],
            'stock' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'entregado' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'observaciones' => ['nullable', 'string', 'max:3000'],
            'clave_inventario' => ['nullable', 'string', 'max:30', Rule::unique('inventario')->ignore($this->route('inventario'))],
            'estado' => ['required', Rule::enum(EstadoInventario::class)],
            'unidad_medida' => ['nullable', 'string', 'max:15'],
            'ubicacion' => ['nullable', 'string', 'max:150'],
            'mac' => ['nullable', 'string', 'max:50'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'imagen' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ];
    }
}
