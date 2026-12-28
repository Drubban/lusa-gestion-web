<?php

namespace App\Models;

use App\Enums\AreaCredencial;
use App\Enums\TipoCredencial;
use App\Models\Concerns\HasHashid;
use App\Support\Boveda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Acceso guardado en el gestor de contraseñas (contraseña y notas cifradas). */
class Credencial extends Model
{
    use HasHashid;

    protected $table = 'credenciales';

    protected $fillable = [
        'tipo', 'nombre_equipo', 'usuario', 'area', 'area_detalle', 'pertenece_a', 'direccion',
        'numero_serie', 'inventario_id', 'responsable_clave', 'responsable_nombre', 'created_by', 'updated_by',
    ];

    /** El texto cifrado nunca sale en arreglos ni JSON. */
    protected $hidden = ['contrasena_cifrada', 'notas_cifradas'];

    protected $casts = [
        'tipo' => TipoCredencial::class,
        'area' => AreaCredencial::class,
        'contrasena_cambiada_en' => 'datetime',
    ];

    public function inventario(): BelongsTo
    {
        return $this->belongsTo(Inventario::class);
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'updated_by');
    }

    public function asignarContrasena(?string $plano): void
    {
        $this->contrasena_cifrada = Boveda::cifrar($plano);
        $this->contrasena_cambiada_en = $plano ? now() : null;
    }

    public function asignarNotas(?string $plano): void
    {
        $this->notas_cifradas = Boveda::cifrar($plano);
    }

    public function contrasena(): ?string
    {
        return Boveda::descifrar($this->contrasena_cifrada);
    }

    public function notas(): ?string
    {
        return Boveda::descifrar($this->notas_cifradas);
    }

    public function getTieneContrasenaAttribute(): bool
    {
        return ! empty($this->contrasena_cifrada);
    }

    public function getAreaVisibleAttribute(): string
    {
        return $this->area === AreaCredencial::Otra && $this->area_detalle ? $this->area_detalle : $this->area->etiqueta();
    }

    /** Busqueda solo por campos en claro (la contraseña nunca se usa para buscar). */
    public function scopeFiltrar($query, array $f)
    {
        return $query
            ->when($f['search'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w
                ->where('nombre_equipo', 'ILIKE', "%{$t}%")
                ->orWhere('usuario', 'ILIKE', "%{$t}%")
                ->orWhere('pertenece_a', 'ILIKE', "%{$t}%")
                ->orWhere('responsable_nombre', 'ILIKE', "%{$t}%")
                ->orWhere('responsable_clave', 'ILIKE', "%{$t}%")
                ->orWhere('numero_serie', 'ILIKE', "%{$t}%")
                ->orWhere('direccion', 'ILIKE', "%{$t}%")
                ->orWhere('area_detalle', 'ILIKE', "%{$t}%")))
            ->when($f['area'] ?? null, fn ($q, $a) => $q->where('area', $a))
            ->when($f['tipo'] ?? null, fn ($q, $t) => $q->where('tipo', $t))
            ->when(($f['estado'] ?? null) === 'sin_contrasena', fn ($q) => $q->whereNull('contrasena_cifrada'))
            ->when(($f['estado'] ?? null) === 'sin_inventario', fn ($q) => $q->whereNull('inventario_id'));
    }
}
