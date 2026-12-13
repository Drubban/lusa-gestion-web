<?php

namespace App\Models;

use App\Enums\CategoriaInventario;
use App\Enums\EstadoInventario;
use App\Models\Concerns\HasHashid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Inventario extends Model
{
    use HasFactory, HasHashid;

    protected $table = 'inventario';

    protected $fillable = [
        'fecha_entrega', 'departamento_id', 'area', 'nombre_recibe', 'clave_empleado',
        'categoria', 'nombre', 'marca', 'modelo', 'numero_serie', 'cantidad',
        'descripcion', 'imagen', 'created_by',
        'folio_inventario', 'imei', 'sim', 'telefono', 'stock', 'entregado', 'puesto', 'sede', 'observaciones',
        'clave_inventario', 'estado', 'unidad_medida', 'ubicacion', 'mac',
    ];

    protected $casts = [
        'fecha_entrega' => 'date',
        'cantidad' => 'integer',
        'stock' => 'integer',
        'entregado' => 'integer',
        'categoria' => CategoriaInventario::class,
        'estado' => EstadoInventario::class,
    ];

    public function departamento(): BelongsTo
    {
        return $this->belongsTo(Departamento::class);
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'created_by');
    }

    public function getImagenUrlAttribute(): ?string
    {
        return $this->imagen ? Storage::disk('public')->url($this->imagen) : null;
    }

    public function scopeFiltrar($query, array $filtros)
    {
        return $query
            ->when($filtros['categoria'] ?? null, fn ($q, $v) => $q->where('categoria', $v))
            ->when($filtros['sede'] ?? null, fn ($q, $v) => $q->where('sede', $v))
            // Sin filtro de estado no se mezclan bajas y desechos con el equipo disponible; "todos" muestra todo
            ->when(EstadoInventario::tryFrom((string) ($filtros['estado'] ?? '')), fn ($q, $v) => $q->where('estado', $v->value))
            ->when(empty($filtros['estado']), fn ($q) => $q->whereNotIn('estado', ['baja', 'desecho']))
            ->when(($filtros['existencia'] ?? null) === 'con_stock', fn ($q) => $q->where('stock', '>', 0))
            ->when(($filtros['desde'] ?? null) && ($filtros['hasta'] ?? null), fn ($q) => $q->whereBetween('fecha_entrega', [$filtros['desde'], $filtros['hasta']]))
            ->when($filtros['search'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w
                ->where('nombre_recibe', 'ILIKE', "%{$t}%")
                ->orWhere('clave_empleado', 'ILIKE', "%{$t}%")
                ->orWhere('nombre', 'ILIKE', "%{$t}%")
                ->orWhere('numero_serie', 'ILIKE', "%{$t}%")
                ->orWhere('area', 'ILIKE', "%{$t}%")
                ->orWhere('imei', 'ILIKE', "%{$t}%")
                ->orWhere('telefono', 'ILIKE', "%{$t}%")
                ->orWhere('puesto', 'ILIKE', "%{$t}%")
                ->orWhere('clave_inventario', 'ILIKE', "%{$t}%")
                ->orWhere('ubicacion', 'ILIKE', "%{$t}%")
                ->orWhere('mac', 'ILIKE', "%{$t}%")));
    }
}
