<?php

namespace App\Models;

use App\Models\Concerns\HasHashid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Ingeniero del departamento de Sistemas (firma revisiones de adeudo). */
class Ingeniero extends Model
{
    use HasHashid;

    protected $table = 'ingenieros';

    protected $fillable = ['nombres', 'apellidos', 'clave', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    public function revisionesAdeudo(): HasMany
    {
        return $this->hasMany(RevisionAdeudo::class);
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim($this->nombres . ' ' . $this->apellidos);
    }

    public function getEtiquetaAttribute(): string
    {
        return "{$this->clave} - {$this->nombre_completo}";
    }

    public function scopeActivos($query)
    {
        return $query->where('activo', true)->orderBy('nombres')->orderBy('apellidos');
    }

    /** Opciones para select: activos, y el actual aunque ya no este activo. */
    public static function opciones(?int $incluir = null): array
    {
        return static::query()
            ->where(fn ($q) => $q->where('activo', true)->when($incluir, fn ($w) => $w->orWhere('id', $incluir)))
            ->orderBy('nombres')->orderBy('apellidos')->get()
            ->mapWithKeys(fn ($i) => [$i->hashid => $i->etiqueta])->all();
    }
}
