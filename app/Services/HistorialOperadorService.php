<?php

namespace App\Services;

use App\Models\Ajuste;
use App\Models\Operador;
use App\Models\RevisionAdeudo;

/** Resumen de ajustes y revisiones de adeudo de un operador (se muestra al elegirlo en un formulario). */
class HistorialOperadorService
{
    public function resumen(Operador $operador): array
    {
        $ajustes = Ajuste::where('operador_id', $operador->id);
        $ultimoAjuste = (clone $ajustes)->latest('fecha')->first(['fecha', 'monto_total']);
        $revisiones = RevisionAdeudo::where('operador_id', $operador->id);
        $ultimaRevision = (clone $revisiones)->latest('fecha_revision')->first(['fecha_revision', 'monto_reclamado']);

        return [
            'operador' => ['id' => $operador->hashid, 'nombre' => $operador->nombre_completo, 'clave' => $operador->clave_operador],
            'ajustes' => (clone $ajustes)->count(),
            'ajustes_monto' => round((float) (clone $ajustes)->sum('monto_total'), 2),
            'ajustes_ultimos_90' => (clone $ajustes)->where('fecha', '>=', today()->subDays(90))->count(),
            'ultimo_ajuste' => $ultimoAjuste?->fecha?->format('d/m/Y'),
            'revisiones_adeudo' => (clone $revisiones)->count(),
            'ultima_revision_adeudo' => $ultimaRevision?->fecha_revision?->format('d/m/Y'),
        ];
    }
}
