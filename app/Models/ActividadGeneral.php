<?php

namespace App\Models;

use App\Enums\EstadoActividad;
use App\Models\Concerns\HasHashid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bitacora de actividades del area de sistemas que no estan ligadas a una unidad
 * (soporte a oficinas, configuraciones, entregas, capacitaciones).
 */
class ActividadGeneral extends Model
{
    use HasHashid;

    protected $table = 'actividades_generales';

    protected $fillable = ['fecha', 'area', 'problema', 'solucion', 'status', 'atendio', 'created_by'];

    protected $casts = [
        'fecha' => 'date',
        'status' => EstadoActividad::class,
    ];

    public function creador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'created_by');
    }

    public function scopeFiltrar($query, array $f)
    {
        return $query
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['area'] ?? null, fn ($q, $v) => $q->where('area', $v))
            ->when($f['desde'] ?? null, fn ($q, $v) => $q->whereDate('fecha', '>=', $v))
            ->when($f['hasta'] ?? null, fn ($q, $v) => $q->whereDate('fecha', '<=', $v))
            ->when($f['search'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w
                ->where('problema', 'ILIKE', "%{$t}%")
                ->orWhere('solucion', 'ILIKE', "%{$t}%")
                ->orWhere('area', 'ILIKE', "%{$t}%")
                ->orWhere('atendio', 'ILIKE', "%{$t}%")));
    }
}
