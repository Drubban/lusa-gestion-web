<?php

namespace App\Models;

use App\Enums\DictamenAdeudo;
use App\Models\Concerns\HasHashid;
use App\Models\Concerns\TieneFirmas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Revision de un adeudo que reclama un operador (se revisa optocontrol y/o videos). */
class RevisionAdeudo extends Model
{
    use HasHashid, TieneFirmas;

    public const FIRMAS = ['operador' => 'Firma del operador', 'ingeniero' => 'Firma del ingeniero a cargo'];

    protected $table = 'revisiones_adeudo';

    protected $fillable = [
        'operador_id', 'unidad_id', 'ingeniero_id', 'fecha_adeudo', 'fecha_revision', 'hora_revision',
        'monto_reclamado', 'monto_ajustado', 'dejo_80_efectivo', 'tiene_tarea', 'revision_opto', 'revision_videos',
        'dictamen', 'observaciones', 'created_by',
    ];

    protected $casts = [
        'fecha_adeudo' => 'date',
        'fecha_revision' => 'date',
        'monto_reclamado' => 'decimal:2',
        'monto_ajustado' => 'decimal:2',
        'dejo_80_efectivo' => 'boolean',
        'tiene_tarea' => 'boolean',
        'revision_opto' => 'boolean',
        'revision_videos' => 'boolean',
        'dictamen' => DictamenAdeudo::class,
    ];

    public function operador(): BelongsTo
    {
        return $this->belongsTo(Operador::class);
    }

    public function unidad(): BelongsTo
    {
        return $this->belongsTo(Unidad::class);
    }

    public function ingeniero(): BelongsTo
    {
        return $this->belongsTo(Ingeniero::class);
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'created_by');
    }

    public function getFolioAttribute(): string
    {
        return 'RAD-' . str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function getTiposRevisionAttribute(): array
    {
        return array_keys(array_filter(['Optocontrol' => $this->revision_opto, 'Videos' => $this->revision_videos]));
    }

    /** Diferencia entre lo reclamado y lo ajustado (null si aun no se captura lo ajustado). */
    public function getMontoNoAjustadoAttribute(): ?float
    {
        return $this->monto_ajustado === null ? null : round((float) $this->monto_reclamado - (float) $this->monto_ajustado, 2);
    }

    public function scopeFiltrar($query, array $f)
    {
        return $query
            ->when($f['search'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w
                ->whereHas('operador', fn ($o) => $o->buscar($t))
                ->orWhereHas('unidad', fn ($u) => $u->where('numero_economico', 'ILIKE', "%{$t}%"))))
            ->when($f['ingeniero_id'] ?? null, fn ($q, $i) => $q->where('ingeniero_id', $i))
            ->when($f['dictamen'] ?? null, fn ($q, $d) => $q->where('dictamen', $d))
            ->when($f['desde'] ?? null, fn ($q, $d) => $q->whereDate('fecha_revision', '>=', $d))
            ->when($f['hasta'] ?? null, fn ($q, $h) => $q->whereDate('fecha_revision', '<=', $h));
    }
}
