<?php

namespace App\Services;

use App\Enums\CategoriaInventario;
use App\Enums\DispositivoRevision;
use App\Enums\EstadoActividad;
use App\Enums\EstadoAgendamiento;
use App\Enums\EstadoEquipoRondin;
use App\Enums\EstadoInventario;
use App\Enums\EstadoRevision;
use App\Enums\SemaforoMantenimiento;
use App\Enums\TipoTecnologia;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Reporte general para presentar en junta: concentra unidades, operadores, tecnologias,
 * inventario, ajustes, mantenimientos, revisiones, actividades y rondines.
 * Cada seccion se calcula por separado: si una falla (por ejemplo, falta una tabla porque
 * no se corrio una migracion) se marca como no disponible y el resto del reporte sale igual.
 */
class ReporteGeneralService
{
    public const SECCIONES = [
        'unidades' => 'Unidades y operadores',
        'tecnologias' => 'Tecnologia instalada',
        'mantenimiento' => 'Mantenimientos y capacitaciones',
        'revisiones' => 'Revisiones de optocontrol',
        'rondines' => 'Rondines nocturnos',
        'ajustes' => 'Ajustes',
        'adeudos' => 'Revisiones de adeudo',
        'inventario' => 'Inventario de sistemas',
        'actividades' => 'Actividades generales',
    ];

    private const MESES = [1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic'];

    /** @param  int[]  $zonaIds  zonas a incluir; vacio = todas */
    public function __construct(private string $desde, private string $hasta, private array $zonaIds = [])
    {
    }

    private function filtrado(): bool
    {
        return $this->zonaIds !== [];
    }

    /** Subconsulta con los ids de unidades de las zonas elegidas. */
    private function unidadesDeZonas()
    {
        return DB::table('unidades')->select('id')->whereIn('zona_id', $this->zonaIds);
    }

    private function unidadesActivas()
    {
        return DB::table('unidades')->where('activo', true)->when($this->filtrado(), fn ($q) => $q->whereIn('zona_id', $this->zonaIds));
    }

    public function periodo(): array
    {
        return [$this->desde, $this->hasta];
    }

    /** Genera las secciones pedidas; una seccion con error devuelve ['error' => mensaje]. */
    public function generar(array $secciones): array
    {
        $out = [];
        foreach ($secciones as $clave) {
            if (! isset(self::SECCIONES[$clave])) {
                continue;
            }
            try {
                $out[$clave] = $this->{$clave}();
            } catch (\Throwable $e) {
                Log::warning("Reporte general: fallo la seccion {$clave}", ['error' => $e->getMessage()]);
                $out[$clave] = ['error' => 'No se pudo calcular esta seccion (' . class_basename($e) . '). Revisa que las migraciones esten al dia.'];
            }
        }

        return $out;
    }

    /** Indicadores de portada. */
    public function resumen(): array
    {
        $seguro = function (callable $fn) {
            try {
                return $fn();
            } catch (\Throwable) {
                return null;
            }
        };
        $unidades = (int) $this->unidadesActivas()->count();

        return [
            'unidades' => $unidades,
            'operadores' => $seguro(fn () => $this->operadoresActivos()),
            'unidades_con_operador' => $seguro(fn () => $this->unidadesConOperador()),
            'tecnologias' => $seguro(fn () => DB::table('tecnologias')->where('activo', true)->whereNotNull('unidad_id')
                ->when($this->filtrado(), fn ($q) => $q->whereIn('unidad_id', $this->unidadesDeZonas()))->count()),
            'mantenimientos' => $seguro(fn () => $this->enPeriodo('documento_mantenimiento', 'fecha')->count()),
            'ajustes' => $seguro(fn () => $this->enPeriodo('ajustes', 'fecha')->count()),
            'ajustes_monto' => $seguro(fn () => (float) $this->enPeriodo('ajustes', 'fecha')->sum('monto_total')),
            'revisiones' => $seguro(fn () => $this->enPeriodo('revisiones_optocontrol', 'fecha_reporte')->count()),
            'revisiones_abiertas' => $seguro(fn () => DB::table('revisiones_optocontrol')->whereIn('status', ['pendiente', 'en_proceso'])->count()),
            'actividades' => $seguro(fn () => $this->enPeriodo('actividades_generales', 'fecha', false)->count()),
            'inventario' => $seguro(fn () => DB::table('inventario')->whereNotIn('estado', ['baja', 'desecho'])->count()),
        ];
    }

    private function unidades(): array
    {
        $porZona = DB::table('unidades as u')->leftJoin('zonas as z', 'z.id', '=', 'u.zona_id')
            ->where('u.activo', true)
            ->when($this->filtrado(), fn ($q) => $q->whereIn('u.zona_id', $this->zonaIds))
            // DISTINCT: una unidad con dos asignaciones vigentes no se cuenta doble
            ->selectRaw("COALESCE(z.nombre, 'Sin zona') as zona, COUNT(DISTINCT u.id) as total,
                COUNT(DISTINCT a.unidad_id) as con_operador")
            ->leftJoin('asignacion_operador_unidad as a', fn ($j) => $j->on('a.unidad_id', '=', 'u.id')->where('a.vigente', true))
            ->groupBy('zona')->orderByDesc('total')->get();
        $total = (int) $porZona->sum('total');
        $conOperador = $this->unidadesConOperador();
        $operadores = $this->operadoresActivos();
        $operadoresConUnidad = $this->filtrado() ? $operadores : (int) DB::table('asignacion_operador_unidad as a')->join('operadores as o', 'o.id', '=', 'a.operador_id')
            ->where('a.vigente', true)->where('o.activo', true)->distinct()->count('a.operador_id');

        return [
            'total' => $total,
            'inactivas' => (int) DB::table('unidades')->where('activo', false)->when($this->filtrado(), fn ($q) => $q->whereIn('zona_id', $this->zonaIds))->count(),
            'con_operador' => $conOperador,
            'sin_operador' => max(0, $total - $conOperador),
            'operadores' => $operadores,
            'operadores_con_unidad' => $operadoresConUnidad,
            // Con zonas elegidas no se sabe de que zona es un operador sin unidad
            'operadores_sin_unidad' => $this->filtrado() ? null : max(0, $operadores - $operadoresConUnidad),
            'por_zona' => $porZona->map(fn ($r) => ['zona' => ucfirst($r->zona), 'total' => (int) $r->total, 'con_operador' => (int) $r->con_operador]),
        ];
    }

    private function tecnologias(): array
    {
        $unidades = max(1, (int) $this->unidadesActivas()->count());
        $enZona = $this->filtrado() ? 'unidad_id IN (SELECT id FROM unidades WHERE zona_id IN (' . implode(',', array_map('intval', $this->zonaIds)) . '))' : 'unidad_id IS NOT NULL';
        $filas = DB::table('tecnologias')->selectRaw("tipo,
                SUM(CASE WHEN activo AND {$enZona} THEN 1 ELSE 0 END) as instaladas,
                SUM(CASE WHEN activo AND unidad_id IS NULL THEN 1 ELSE 0 END) as sin_unidad,
                SUM(CASE WHEN NOT activo THEN 1 ELSE 0 END) as retiradas")
            ->groupBy('tipo')->get()->keyBy('tipo');
        $cobertura = DB::table('tecnologias as t')->join('unidades as u', 'u.id', '=', 't.unidad_id')
            ->where('t.activo', true)->where('u.activo', true)
            ->when($this->filtrado(), fn ($q) => $q->whereIn('u.zona_id', $this->zonaIds))
            ->selectRaw('t.tipo, COUNT(DISTINCT t.unidad_id) as unidades')->groupBy('t.tipo')->pluck('unidades', 'tipo');

        $tipos = collect(TipoTecnologia::cases())->map(fn (TipoTecnologia $t) => [
            'tipo' => $t->etiqueta(),
            'instaladas' => (int) ($filas[$t->value]->instaladas ?? 0),
            'sin_unidad' => (int) ($filas[$t->value]->sin_unidad ?? 0),
            'retiradas' => (int) ($filas[$t->value]->retiradas ?? 0),
            'cobertura' => round(((int) ($cobertura[$t->value] ?? 0)) * 100 / $unidades),
        ])->filter(fn ($t) => $t['instaladas'] + $t['sin_unidad'] + $t['retiradas'] > 0)->values();

        // Unidades activas sin ningun equipo instalado
        $sinEquipo = (int) DB::table('unidades as u')->where('u.activo', true)
            ->when($this->filtrado(), fn ($q) => $q->whereIn('u.zona_id', $this->zonaIds))
            ->whereNotExists(fn ($q) => $q->from('tecnologias as t')->whereColumn('t.unidad_id', 'u.id')->where('t.activo', true))->count();

        return ['tipos' => $tipos, 'unidades' => $unidades, 'sin_equipo' => $sinEquipo];
    }

    private function mantenimiento(): array
    {
        $servicio = app(EstadoMantenimientoService::class);
        $tablero = $servicio->tablero();
        if ($this->filtrado()) {
            $tablero = $tablero->filter(fn ($f) => in_array($f['unidad']->zona_id, $this->zonaIds, true))->values();
        }
        $estado = $servicio->resumen($tablero);
        $semaforo = collect(SemaforoMantenimiento::cases())->map(fn ($s) => ['etiqueta' => $s->etiqueta(), 'tono' => $s->tono(), 'total' => $estado['por_semaforo'][$s->value] ?? 0]);
        $agendamientos = $this->enPeriodo('agendamientos_mantenimiento', 'fecha_agendada')
            ->selectRaw('estado, COUNT(*) as total')->groupBy('estado')->pluck('total', 'estado');

        return [
            'semaforo' => $semaforo,
            'unidades' => $estado['total'],
            'agendamientos_vencidos' => $estado['agendamientos_vencidos'],
            'documentos_mes' => $this->serieMensual('documento_mantenimiento', 'fecha'),
            'capacitaciones_mes' => $this->serieMensual('documento_capacitacion', 'fecha'),
            'agendamientos' => collect(EstadoAgendamiento::cases())->map(fn ($e) => ['etiqueta' => $e->etiqueta(), 'total' => (int) ($agendamientos[$e->value] ?? 0)]),
            'total_mantenimientos' => $this->enPeriodo('documento_mantenimiento', 'fecha')->count(),
            'total_capacitaciones' => $this->enPeriodo('documento_capacitacion', 'fecha')->count(),
        ];
    }

    private function revisiones(): array
    {
        $base = fn () => $this->enPeriodo('revisiones_optocontrol', 'fecha_reporte');
        $porEstado = $base()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $porDispositivo = $base()->selectRaw('disp, COUNT(*) as total')->groupBy('disp')->orderByDesc('total')->pluck('total', 'disp');
        $total = (int) $porEstado->sum();

        return [
            'total' => $total,
            'resueltas_pct' => $total ? round(($porEstado['resuelto'] ?? 0) * 100 / $total) : 0,
            'abiertas' => $this->revisionesAbiertas(),
            'horas_promedio' => round((float) $base()->whereNotNull('tiempo_estancia')->avg('tiempo_estancia'), 1),
            'por_estado' => collect(EstadoRevision::cases())->map(fn ($e) => ['etiqueta' => $e->etiqueta(), 'total' => (int) ($porEstado[$e->value] ?? 0)])->filter(fn ($e) => $e['total'])->values(),
            'por_dispositivo' => $porDispositivo->map(fn ($t, $d) => ['etiqueta' => DispositivoRevision::tryFrom($d)?->etiqueta() ?? $d, 'total' => (int) $t])->values(),
            'por_mes' => $this->serieMensual('revisiones_optocontrol', 'fecha_reporte'),
            'unidades_top' => $base()->join('unidades as u', 'u.id', '=', 'revisiones_optocontrol.unidad_id')
                ->selectRaw('u.numero_economico, COUNT(*) as total')->groupBy('u.numero_economico')->orderByDesc('total')->limit(10)->get(),
        ];
    }

    private function rondines(): array
    {
        if (! Schema::hasTable('checklist_rondines')) {
            return ['total' => 0];
        }
        $base = fn () => $this->enPeriodo('checklist_rondines', 'fecha');
        $equipos = [];
        foreach (['barras' => 'Barras', 'telpo' => 'Telpo', 'mdvr' => 'MDVR / camaras'] as $col => $nombre) {
            $conteo = $base()->whereNotNull($col)->selectRaw("{$col} as estado, COUNT(*) as total")->groupBy($col)->pluck('total', 'estado');
            $equipos[] = ['equipo' => $nombre] + collect(EstadoEquipoRondin::cases())->mapWithKeys(fn ($e) => [$e->value => (int) ($conteo[$e->value] ?? 0)])->all();
        }

        return [
            'total' => $base()->count(),
            'unidades' => $base()->distinct()->count('unidad_id'),
            'noches' => $base()->distinct()->count('fecha'),
            'sin_bateria' => $base()->where('sin_bateria', true)->count(),
            'equipos' => $equipos,
            'estados' => collect(EstadoEquipoRondin::cases())->mapWithKeys(fn ($e) => [$e->value => $e->etiqueta()])->all(),
        ];
    }

    private function ajustes(): array
    {
        $indicadores = $this->indicadoresAjustes();

        return [
            'kpis' => $indicadores->kpis(),
            'por_mes' => $indicadores->porMes(),
            'por_zona' => $indicadores->porZona(),
            'por_dia' => $indicadores->porDiaSemana(),
            'operadores' => $indicadores->operadores('desc', 10),
            'unidades' => $indicadores->unidades('desc', 10),
        ];
    }

    private function adeudos(): array
    {
        if (! Schema::hasTable('revisiones_adeudo')) {
            return ['total' => 0];
        }
        $base = fn () => $this->enPeriodo('revisiones_adeudo', 'fecha_revision');
        $dictamen = $base()->selectRaw('dictamen, COUNT(*) as total')->groupBy('dictamen')->pluck('total', 'dictamen');

        return [
            'total' => $base()->count(),
            'monto' => (float) $base()->sum('monto_reclamado'),
            'ajustado' => Schema::hasColumn('revisiones_adeudo', 'monto_ajustado') ? (float) $base()->sum('monto_ajustado') : 0,
            'dejo_80' => $base()->where('dejo_80_efectivo', true)->count(),
            'dictamen' => collect(\App\Enums\DictamenAdeudo::cases())->map(fn ($d) => ['etiqueta' => $d->etiqueta(), 'total' => (int) ($dictamen[$d->value] ?? 0)]),
        ];
    }

    private function inventario(): array
    {
        $vigente = fn () => DB::table('inventario')->whereNotIn('estado', ['baja', 'desecho']);
        $porCategoria = $vigente()->selectRaw('categoria, COUNT(*) as registros, COALESCE(SUM(cantidad),0) as piezas, COALESCE(SUM(stock),0) as stock, COALESCE(SUM(entregado),0) as entregado')
            ->groupBy('categoria')->orderByDesc('registros')->get();
        $porEstado = DB::table('inventario')->selectRaw('estado, COUNT(*) as total')->groupBy('estado')->pluck('total', 'estado');

        return [
            'registros' => (int) $porCategoria->sum('registros'),
            'piezas' => (int) $porCategoria->sum('piezas'),
            'stock' => (int) $porCategoria->sum('stock'),
            'entregado' => (int) $porCategoria->sum('entregado'),
            'por_categoria' => $porCategoria->map(fn ($r) => [
                'etiqueta' => CategoriaInventario::tryFrom($r->categoria)?->etiqueta() ?? $r->categoria,
                'registros' => (int) $r->registros, 'piezas' => (int) $r->piezas, 'stock' => (int) $r->stock, 'entregado' => (int) $r->entregado,
            ]),
            'por_estado' => collect(EstadoInventario::cases())->map(fn ($e) => ['etiqueta' => $e->etiqueta(), 'total' => (int) ($porEstado[$e->value] ?? 0)]),
            'entregas_periodo' => DB::table('inventario')->whereBetween('fecha_entrega', [$this->desde, $this->hasta])->count(),
            'por_area' => $vigente()->whereNotNull('area')->where('area', '!=', '')
                ->selectRaw('area, COUNT(*) as total')->groupBy('area')->orderByDesc('total')->limit(8)->pluck('total', 'area'),
        ];
    }

    private function actividades(): array
    {
        $base = fn () => $this->enPeriodo('actividades_generales', 'fecha', false);
        $porEstado = $base()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $total = (int) $porEstado->sum();

        return [
            'total' => $total,
            'concluidas_pct' => $total ? round(($porEstado['concluido'] ?? 0) * 100 / $total) : 0,
            'por_estado' => collect(EstadoActividad::cases())->map(fn ($e) => ['etiqueta' => $e->etiqueta(), 'total' => (int) ($porEstado[$e->value] ?? 0)]),
            'por_area' => $base()->selectRaw('area, COUNT(*) as total')->groupBy('area')->orderByDesc('total')->limit(10)->pluck('total', 'area'),
            'por_mes' => $this->serieMensual('actividades_generales', 'fecha'),
        ];
    }

    private ?AjusteIndicadoresService $ajustes = null;

    private function indicadoresAjustes(): AjusteIndicadoresService
    {
        return $this->ajustes ??= new AjusteIndicadoresService(['desde' => $this->desde, 'hasta' => $this->hasta, 'zona_ids' => $this->zonaIds]);
    }

    private function revisionesAbiertas(): int
    {
        return (int) DB::table('revisiones_optocontrol')->whereIn('status', ['pendiente', 'en_proceso'])
            ->when($this->filtrado(), fn ($q) => $q->whereIn('unidad_id', $this->unidadesDeZonas()))->count();
    }

    private function unidadesConOperador(): int
    {
        return (int) DB::table('asignacion_operador_unidad as a')->join('unidades as u', 'u.id', '=', 'a.unidad_id')
            ->where('a.vigente', true)->where('u.activo', true)
            ->when($this->filtrado(), fn ($q) => $q->whereIn('u.zona_id', $this->zonaIds))
            ->distinct()->count('a.unidad_id');
    }

    /** Operadores activos; con zonas elegidas, solo los que traen una unidad de esas zonas. */
    private function operadoresActivos(): int
    {
        if (! $this->filtrado()) {
            return (int) DB::table('operadores')->where('activo', true)->count();
        }

        return (int) DB::table('asignacion_operador_unidad as a')->join('unidades as u', 'u.id', '=', 'a.unidad_id')
            ->join('operadores as o', 'o.id', '=', 'a.operador_id')
            ->where('a.vigente', true)->where('o.activo', true)->whereIn('u.zona_id', $this->zonaIds)
            ->distinct()->count('a.operador_id');
    }

    /** Registros del periodo; si la tabla es de unidades se limita a las zonas elegidas. */
    private function enPeriodo(string $tabla, string $columna, bool $porUnidad = true)
    {
        $tieneUnidad = $porUnidad && in_array($tabla, ['documento_mantenimiento', 'documento_capacitacion', 'agendamientos_mantenimiento', 'revisiones_optocontrol', 'checklist_rondines', 'revisiones_adeudo'], true);

        return DB::table($tabla)->whereBetween("{$tabla}.{$columna}", [$this->desde, $this->hasta])
            ->when($tieneUnidad && $this->filtrado(), fn ($q) => $q->whereIn("{$tabla}.unidad_id", $this->unidadesDeZonas()));
    }

    /** Conteo por mes de todo el periodo (meses sin registros en cero). */
    private function serieMensual(string $tabla, string $columna): Collection
    {
        $datos = $this->enPeriodo($tabla, $columna)->selectRaw("TO_CHAR({$columna}, 'YYYY-MM') as mes, COUNT(*) as total")
            ->groupBy('mes')->pluck('total', 'mes');
        $serie = collect();
        $fin = Carbon::parse($this->hasta)->startOfMonth();
        for ($m = Carbon::parse($this->desde)->startOfMonth(); $m->lte($fin) && $serie->count() < 36; $m->addMonth()) {
            $serie->push(['etiqueta' => self::MESES[$m->month] . ' ' . $m->format('y'), 'total' => (int) ($datos[$m->format('Y-m')] ?? 0)]);
        }

        return $serie;
    }
}
