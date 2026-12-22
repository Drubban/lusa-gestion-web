<?php

namespace App\Models;

use App\Enums\TipoTecnologia;
use App\Models\Concerns\HasHashid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Tecnologia instalada en una unidad. Los datos propios de cada tipo viven en
 * su tabla (barras, telpos, gps, mdvrs) con relacion 1 a 1.
 */
class Tecnologia extends Model
{
    use HasFactory, HasHashid;

    protected $table = 'tecnologias';

    protected $fillable = [
        'unidad_id', 'tipo', 'nombre', 'activo', 'created_by',
        'codigo', 'numero_serie', 'modelo', 'fecha_instalacion', 'ubicacion', 'observaciones',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'fecha_instalacion' => 'date',
        'tipo' => TipoTecnologia::class,
    ];

    public function unidad(): BelongsTo
    {
        return $this->belongsTo(Unidad::class);
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'created_by');
    }

    public function barras(): HasOne
    {
        return $this->hasOne(Barra::class);
    }

    public function telpo(): HasOne
    {
        return $this->hasOne(Telpo::class);
    }

    public function gps(): HasOne
    {
        return $this->hasOne(Gps::class);
    }

    public function mdvr(): HasOne
    {
        return $this->hasOne(Mdvr::class);
    }

    public function radio(): HasOne
    {
        return $this->hasOne(Radio::class);
    }

    /** Donde esta el equipo: la unidad si esta instalado, si no la ubicacion capturada. */
    public function getUbicacionVisibleAttribute(): string
    {
        return $this->unidad?->numero_economico ?? ($this->ubicacion ?: 'Sin asignar');
    }

    /** Registro del subtipo correspondiente (Barra, Telpo, Gps o Mdvr). */
    public function detalle(): ?Model
    {
        return $this->tipo ? $this->{$this->tipo->relacion()} : null;
    }

    public function getDatosAttribute(): array
    {
        if (! $this->tipo) {
            return [];
        }
        $detalle = $this->detalle();
        $out = [];
        foreach ($this->tipo->campos() as $campo => $etiqueta) {
            $out[$etiqueta] = $detalle?->{$campo};
        }

        return $out;
    }

    public function scopeFiltrar($query, array $f)
    {
        return $query
            ->when($f['tipo'] ?? null, fn ($q, $v) => $q->where('tipo', $v))
            ->when($f['unidad_id'] ?? null, fn ($q, $v) => $q->where('unidad_id', $v))
            ->when(($f['asignacion'] ?? null) === 'sin_unidad', fn ($q) => $q->whereNull('unidad_id'))
            ->when(($f['asignacion'] ?? null) === 'en_unidad', fn ($q) => $q->whereNotNull('unidad_id'))
            ->when(isset($f['activo']) && $f['activo'] !== '', fn ($q) => $q->where('activo', (bool) $f['activo']))
            ->when($f['search'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w
                ->whereHas('unidad', fn ($u) => $u->buscar($t))
                ->orWhere('codigo', 'ILIKE', "%{$t}%")
                ->orWhere('numero_serie', 'ILIKE', "%{$t}%")
                ->orWhere('ubicacion', 'ILIKE', "%{$t}%")
                ->orWhereHas('telpo', fn ($d) => $d->where('imei_telpo', 'ILIKE', "%{$t}%")->orWhere('imei_fisico', 'ILIKE', "%{$t}%")->orWhere('telefono', 'ILIKE', "%{$t}%"))
                ->orWhereHas('barras', fn ($d) => $d->where('id_barra', 'ILIKE', "%{$t}%")->orWhere('telefono', 'ILIKE', "%{$t}%"))
                ->orWhereHas('gps', fn ($d) => $d->where('imei_gps', 'ILIKE', "%{$t}%")->orWhere('telefono', 'ILIKE', "%{$t}%"))));
    }
}
