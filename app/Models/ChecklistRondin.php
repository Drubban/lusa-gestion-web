<?php

namespace App\Models;

use App\Enums\EstadoEquipoRondin;
use App\Models\Concerns\HasHashid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registro de una unidad revisada durante el rondin nocturno.
 */
class ChecklistRondin extends Model
{
    use HasHashid;

    /** Equipos que se revisan: columna => etiqueta. */
    public const EQUIPOS = ['barras' => 'Barras', 'telpo' => 'Telpo', 'mdvr' => 'MDVR / Cámaras'];

    protected $table = 'checklist_rondines';

    protected $fillable = [
        'uuid', 'unidad_id', 'fecha', 'hora', 'sin_bateria', 'barras', 'telpo', 'mdvr',
        'observaciones', 'foto', 'foto_miniatura', 'origen', 'created_by',
    ];

    protected $hidden = ['foto', 'foto_miniatura'];

    protected $casts = [
        'fecha' => 'date',
        'sin_bateria' => 'boolean',
        'barras' => EstadoEquipoRondin::class,
        'telpo' => EstadoEquipoRondin::class,
        'mdvr' => EstadoEquipoRondin::class,
    ];

    public function unidad(): BelongsTo
    {
        return $this->belongsTo(Unidad::class);
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'created_by');
    }

    public function getHoraCortaAttribute(): string
    {
        return substr((string) $this->hora, 0, 5);
    }

    /** True si algun equipo quedo apagado o para revision. */
    public function getTieneFallaAttribute(): bool
    {
        if ($this->sin_bateria) {
            return true;
        }
        foreach (array_keys(self::EQUIPOS) as $equipo) {
            if (in_array($this->{$equipo}, [EstadoEquipoRondin::Apagado, EstadoEquipoRondin::Revision], true)) {
                return true;
            }
        }

        return false;
    }

    public function scopeDelDia($query, string $fecha)
    {
        return $query->whereDate('fecha', $fecha)->orderBy('hora')->orderBy('id');
    }

    public function scopeFiltrar($query, array $filters)
    {
        return $query
            ->when($filters['unidad_id'] ?? null, fn ($q, $value) => $q->where('unidad_id', $value))
            ->when(($filters['estado'] ?? null) === 'sin_bateria', fn ($q) => $q->where('sin_bateria', true))
            ->when(($filters['estado'] ?? null) === 'con_falla', fn ($q) => $q->where(fn ($w) => $w
                ->where('sin_bateria', true)
                ->orWhereIn('barras', ['apagado', 'revision'])
                ->orWhereIn('telpo', ['apagado', 'revision'])
                ->orWhereIn('mdvr', ['apagado', 'revision'])))
            ->when(($filters['estado'] ?? null) === 'ok', fn ($q) => $q->where('sin_bateria', false)
                ->whereNotIn('barras', ['apagado', 'revision'])
                ->whereNotIn('telpo', ['apagado', 'revision'])
                ->whereNotIn('mdvr', ['apagado', 'revision']))
            ->when($filters['search'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('observaciones', 'ILIKE', "%{$term}%")
                ->orWhereHas('unidad', fn ($u) => $u->buscar($term))));
    }
}
