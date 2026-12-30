<?php

namespace App\Services;

use App\Enums\SemaforoMantenimiento;
use App\Enums\TipoTecnologia;
use App\Models\Ajuste;
use App\Models\MovimientoDepartamento;
use App\Models\RevisionOptocontrol;
use App\Models\Tecnologia;
use App\Models\Unidad;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Ficha completa de una unidad: operador, tecnologia instalada con sus datos
 * (id de barras, IMEI de Telpo, etc.), mantenimiento, revisiones y movimientos.
 * La usan la pagina de la unidad y la consulta por QR de la app.
 */
class FichaUnidadService
{
    /**
     * Tecnologia de la unidad agrupada por tipo (los 5 tipos, instalados o no).
     *
     * @return Collection<int, array{tipo: TipoTecnologia, equipos: Collection}>
     */
    public function tecnologias(Unidad $unidad): Collection
    {
        $equipos = Tecnologia::with(['barras', 'telpo', 'gps', 'mdvr', 'radio'])
            ->where('unidad_id', $unidad->id)->where('activo', true)
            ->orderBy('tipo')->orderByDesc('fecha_instalacion')->get();

        return collect(TipoTecnologia::cases())->map(fn (TipoTecnologia $tipo) => [
            'tipo' => $tipo,
            'equipos' => $equipos->filter(fn ($t) => $t->tipo === $tipo)->values()->map(fn (Tecnologia $t) => [
                'id' => $t->hashid,
                'codigo' => $t->codigo,
                'numero_serie' => $t->numero_serie,
                'modelo' => $t->modelo,
                'fecha_instalacion' => $t->fecha_instalacion?->format('d/m/Y'),
                'observaciones' => $t->observaciones,
                // Solo los datos capturados (sin campos vacios)
                'datos' => array_filter($t->datos, fn ($v) => $v !== null && $v !== ''),
            ]),
        ]);
    }

    /** Ficha para la app (JSON). */
    public function ficha(Unidad $unidad): array
    {
        $unidad->loadMissing(['zona', 'asignacionVigente.operador', 'agendamientoPendiente']);
        $ultimo = $unidad->documentosMantenimiento()->latest('fecha')->first(['id', 'fecha']);
        $dias = $ultimo?->fecha ? (int) $ultimo->fecha->copy()->startOfDay()->diffInDays(today()) : null;
        $semaforo = SemaforoMantenimiento::desdeDias($dias);
        $dentro = MovimientoDepartamento::estanciasAbiertas()->where('unidad_id', $unidad->id)->with('departamento')->latest('fecha_hora')->first();
        $operador = $unidad->asignacionVigente?->operador;

        return [
            'unidad' => [
                'id' => $unidad->hashid,
                'numero_economico' => $unidad->numero_economico,
                'nombre' => $unidad->nombre_unidad,
                'zona' => $unidad->zona?->nombre ? ucwords($unidad->zona->nombre) : null,
                'activo' => (bool) $unidad->activo,
            ],
            'operador' => $operador ? [
                'id' => $operador->hashid,
                'nombre' => $operador->nombre_completo,
                'clave' => $operador->clave_operador,
                'desde' => $unidad->asignacionVigente->fecha_inicio?->format('d/m/Y'),
            ] : null,
            'tecnologias' => $this->tecnologias($unidad)->map(fn ($g) => [
                'tipo' => $g['tipo']->value,
                'etiqueta' => $g['tipo']->etiqueta(),
                'instalado' => $g['equipos']->isNotEmpty(),
                'equipos' => $g['equipos']->values(),
            ])->values(),
            'mantenimiento' => [
                'ultimo' => $ultimo?->fecha?->format('d/m/Y'),
                'dias' => $dias,
                'semaforo' => $semaforo->value,
                'semaforo_etiqueta' => $semaforo->etiqueta(),
                'semaforo_tono' => $semaforo->tono(),
                'proximo_agendado' => $unidad->agendamientoPendiente?->fecha_agendada?->format('d/m/Y'),
            ],
            'dentro_de' => $dentro ? [
                'departamento' => ucfirst($dentro->departamento?->nombre ?? ''),
                'desde' => $dentro->fecha_hora->format('d/m/Y H:i'),
            ] : null,
            'revisiones_abiertas' => RevisionOptocontrol::where('unidad_id', $unidad->id)->whereIn('status', ['pendiente', 'en_proceso'])
                ->latest('fecha_reporte')->limit(5)->get()
                ->map(fn ($r) => [
                    'fecha' => $r->fecha_reporte?->format('d/m/Y'),
                    'dispositivo' => $r->disp?->etiqueta() ?? (string) $r->getRawOriginal('disp'),
                    'problema' => $r->problema,
                    'estado' => $r->status?->etiqueta(),
                ]),
            'ajustes' => [
                'total' => Ajuste::where('unidad_id', $unidad->id)->count(),
                'ultimos_90' => Ajuste::where('unidad_id', $unidad->id)->where('fecha', '>=', today()->subDays(90))->count(),
            ],
            'ultimo_rondin' => $this->ultimoRondin($unidad),
            'movimientos' => $unidad->movimientos()->with('departamento')->latest('fecha_hora')->limit(5)->get()
                ->map(fn ($m) => [
                    'fecha' => $m->fecha_hora->format('d/m/Y H:i'),
                    'tipo' => $m->tipo->etiqueta(),
                    'departamento' => ucfirst($m->departamento?->nombre ?? ''),
                ]),
        ];
    }

    private function ultimoRondin(Unidad $unidad): ?array
    {
        if (! Schema::hasTable('checklist_rondines')) {
            return null;
        }
        $r = \App\Models\ChecklistRondin::where('unidad_id', $unidad->id)->latest('fecha')->latest('hora')->first();
        if (! $r) {
            return null;
        }
        $estado = fn ($v) => $v?->etiqueta();

        return [
            'fecha' => $r->fecha?->format('d/m/Y'),
            'sin_bateria' => (bool) $r->sin_bateria,
            'barras' => $estado($r->barras),
            'telpo' => $estado($r->telpo),
            'mdvr' => $estado($r->mdvr),
        ];
    }
}
