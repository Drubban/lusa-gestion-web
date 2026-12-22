<?php

namespace App\Models\Concerns;

use App\Enums\TipoPersonaDocumento;

/**
 * Documentos donde la unidad y la persona se eligen por separado: puede ser un
 * operador del catalogo o alguien que aun no lo es (posturero, prospecto).
 */
trait TienePersona
{
    public function initializeTienePersona(): void
    {
        $this->mergeFillable(['persona_tipo', 'persona_nombre', 'persona_clave']);
        $this->mergeCasts(['persona_tipo' => TipoPersonaDocumento::class]);
    }

    /** Nombre para mostrar en vistas y PDF. */
    public function getPersonaVisibleAttribute(): ?string
    {
        if ($this->operador) {
            return $this->operador->nombre_completo . ' (' . $this->operador->clave_operador . ')';
        }
        if (! $this->persona_nombre) {
            return null;
        }

        return $this->persona_nombre . ($this->persona_clave ? " ({$this->persona_clave})" : '');
    }

    public function getPersonaTipoEtiquetaAttribute(): string
    {
        return ($this->persona_tipo ?? TipoPersonaDocumento::Operador)->etiqueta();
    }
}
