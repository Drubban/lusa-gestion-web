<?php

namespace App\Services;

use App\Models\Operador;
use App\Models\Zona;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Indicadores del tablero de ajustes. Todas las cifras salen de consultas
 * agregadas sobre la misma base filtrada, para que cada grafica responda
 * a los filtros (rango, zona, unidad, operador, ingeniero) y a los clics
 * en otras graficas (mes, dia de la semana, hora).
 */
class AjusteIndicadoresService
{
    public const DIAS = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miercoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sabado', 7 => 'Domingo'];

    private const MESES = [1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic'];

    /** Rangos de monto para el histograma. */
    private const RANGOS = [[0, 100], [100, 250], [250, 500], [500, 1000], [1000, 2500], [2500, null]];

    private array $filtros;

    public function __construct(array $filtros)
    {
        $this->filtros = $this->normalizar($filtros);
    }

    public function filtros(): array
    {
        return $this->filtros;
    }

    /** Consulta base: ajustes con su unidad, zona efectiva y operador. */
    private function base(bool $conCruzados = true): Builder
    {
        $f = $this->filtros;
        $q = DB::table('ajustes as a')
            ->join('unidades as u', 'u.id', '=', 'a.unidad_id')
            ->join('operadores as o', 'o.id', '=', 'a.operador_id')
            ->whereBetween('a.fecha', [$f['desde'], $f['hasta']])
            ->when($f['zona_id'], fn ($q, $z) => $q->whereRaw('COALESCE(a.zona_id, u.zona_id) = ?', [$z]))
            ->when($f['zona_ids'], fn ($q, $ids) => $q->whereIn(DB::raw('COALESCE(a.zona_id, u.zona_id)'), $ids))
            ->when($f['unidad'], fn ($q, $u) => $q->where('u.numero_economico', $u))
            ->when($f['operador_id'], fn ($q, $o) => $q->where('a.operador_id', $o))
            ->when($f['ingeniero'], fn ($q, $i) => $q->where('a.ingeniero', $i))
            ->when($f['firmado'] !== null, fn ($q) => $q->where('a.firmado', $f['firmado']));

        if ($conCruzados) {
            $q->when($f['mes'], fn ($q, $m) => $q->whereRaw("TO_CHAR(a.fecha, 'YYYY-MM') = ?", [$m]))
                ->when($f['dia'], fn ($q, $d) => $q->whereRaw('EXTRACT(ISODOW FROM a.fecha) = ?', [$d]))
                ->when($f['hora'] !== null, fn ($q) => $q->whereRaw('EXTRACT(HOUR FROM a.hora) = ?', [$f['hora']]));
        }

        return $q;
    }

    public function kpis(): array
    {
        $t = $this->base()->selectRaw('COUNT(*) as total, COALESCE(SUM(a.monto_total),0) as monto, COALESCE(AVG(a.monto_total),0) as promedio,
            COUNT(DISTINCT a.operador_id) as operadores, COUNT(DISTINCT a.unidad_id) as unidades,
            SUM(CASE WHEN a.firmado THEN 1 ELSE 0 END) as firmados')->first();

        // Periodo anterior de la misma duracion para comparar
        $desde = Carbon::parse($this->filtros['desde']);
        $hasta = Carbon::parse($this->filtros['hasta']);
        $dias = $desde->diffInDays($hasta) + 1;
        $anterior = (clone $this)->conRango($desde->copy()->subDays($dias)->toDateString(), $desde->copy()->subDay()->toDateString())
            ->base()->selectRaw('COUNT(*) as total, COALESCE(SUM(a.monto_total),0) as monto')->first();

        $dia = $this->porDiaSemana()->sortByDesc('total')->first();

        return [
            'total' => (int) $t->total,
            'monto' => (float) $t->monto,
            'promedio' => (float) $t->promedio,
            'operadores' => (int) $t->operadores,
            'unidades' => (int) $t->unidades,
            'firmados_pct' => $t->total ? round($t->firmados * 100 / $t->total) : 0,
            'variacion_pct' => $anterior->total ? round(($t->total - $anterior->total) * 100 / $anterior->total) : null,
            'anterior_total' => (int) $anterior->total,
            'dia_frecuente' => $dia && $dia['total'] ? $dia['etiqueta'] : null,
            'dia_frecuente_pct' => $dia && $t->total ? round($dia['total'] * 100 / $t->total) : 0,
            'por_operador' => $t->operadores ? round($t->total / $t->operadores, 1) : 0,
        ];
    }

    /** Serie mensual completa del rango (meses sin ajustes en cero). */
    public function porMes(): Collection
    {
        $datos = $this->base()->selectRaw("TO_CHAR(a.fecha, 'YYYY-MM') as mes, COUNT(*) as total, SUM(a.monto_total) as monto")
            ->groupBy('mes')->pluck('total', 'mes');
        $montos = $this->base()->selectRaw("TO_CHAR(a.fecha, 'YYYY-MM') as mes, SUM(a.monto_total) as monto")
            ->groupBy('mes')->pluck('monto', 'mes');

        $inicio = Carbon::parse($this->filtros['desde'])->startOfMonth();
        $fin = Carbon::parse($this->filtros['hasta'])->startOfMonth();
        $serie = collect();
        for ($m = $inicio->copy(); $m->lte($fin) && $serie->count() < 60; $m->addMonth()) {
            $clave = $m->format('Y-m');
            $serie->push([
                'clave' => $clave,
                'etiqueta' => self::MESES[$m->month] . ' ' . $m->format('y'),
                'total' => (int) ($datos[$clave] ?? 0),
                'monto' => round((float) ($montos[$clave] ?? 0), 2),
            ]);
        }

        return $serie;
    }

    public function porDiaSemana(): Collection
    {
        $datos = $this->base()->selectRaw('EXTRACT(ISODOW FROM a.fecha)::int as dia, COUNT(*) as total, SUM(a.monto_total) as monto')
            ->groupBy('dia')->get()->keyBy('dia');

        return collect(self::DIAS)->map(fn ($etiqueta, $dia) => [
            'clave' => $dia,
            'etiqueta' => $etiqueta,
            'total' => (int) ($datos[$dia]->total ?? 0),
            'monto' => round((float) ($datos[$dia]->monto ?? 0), 2),
        ])->values();
    }

    /** Matriz dia de la semana x hora para el mapa de calor. */
    public function mapaCalor(): array
    {
        $datos = $this->base()->selectRaw('EXTRACT(ISODOW FROM a.fecha)::int as dia, EXTRACT(HOUR FROM a.hora)::int as hora, COUNT(*) as total')
            ->groupBy('dia', 'hora')->get();
        $matriz = [];
        foreach (self::DIAS as $dia => $_) {
            $matriz[$dia] = array_fill(0, 24, 0);
        }
        foreach ($datos as $d) {
            $matriz[$d->dia][$d->hora] = (int) $d->total;
        }

        return ['matriz' => $matriz, 'maximo' => max(1, ...array_map('max', $matriz)), 'horas' => $this->horasConDatos($matriz)];
    }

    /** Solo se muestran las horas del dia que tienen al menos un ajuste (o 6 a 23 si no hay datos). */
    private function horasConDatos(array $matriz): array
    {
        $horas = [];
        for ($h = 0; $h < 24; $h++) {
            if (array_sum(array_column($matriz, $h))) {
                $horas[] = $h;
            }
        }
        if (! $horas) {
            return range(6, 23);
        }

        return range(min($horas), max($horas));
    }

    public function porZona(): Collection
    {
        return $this->base()->leftJoin('zonas as z', 'z.id', '=', DB::raw('COALESCE(a.zona_id, u.zona_id)'))
            ->selectRaw("z.id as zona_id, COALESCE(z.nombre, 'Sin zona') as zona, COUNT(*) as total, SUM(a.monto_total) as monto")
            ->groupBy('z.id', 'z.nombre')->orderByDesc('total')->get()
            ->map(fn ($r) => [
                'clave' => $r->zona_id ? Zona::encodeHashid($r->zona_id) : '',
                'etiqueta' => ucfirst($r->zona),
                'total' => (int) $r->total,
                'monto' => round((float) $r->monto, 2),
            ]);
    }

    /**
     * Ranking de operadores. $orden 'desc' = los que mas ajustes tienen;
     * 'asc' = los que menos tienen (entre quienes tuvieron al menos uno).
     */
    public function operadores(string $orden = 'desc', int $limite = 10): Collection
    {
        return $this->base()
            ->selectRaw('o.id, o.clave_operador, o.nombre_completo, COUNT(*) as total, SUM(a.monto_total) as monto, MAX(a.fecha) as ultimo, COUNT(DISTINCT a.unidad_id) as unidades')
            ->groupBy('o.id', 'o.clave_operador', 'o.nombre_completo')
            ->orderBy('total', $orden)->orderBy('monto', $orden)->orderBy('o.nombre_completo')
            ->limit($limite)->get()
            ->map(fn ($r) => [
                'clave' => Operador::encodeHashid($r->id),
                'etiqueta' => $r->nombre_completo,
                'clave_operador' => $r->clave_operador,
                'total' => (int) $r->total,
                'monto' => round((float) $r->monto, 2),
                'ultimo' => Carbon::parse($r->ultimo),
                'unidades' => (int) $r->unidades,
            ]);
    }

    public function unidades(string $orden = 'desc', int $limite = 10): Collection
    {
        return $this->base()
            ->selectRaw('u.numero_economico, u.nombre_unidad, COUNT(*) as total, SUM(a.monto_total) as monto, COUNT(DISTINCT a.operador_id) as operadores')
            ->groupBy('u.numero_economico', 'u.nombre_unidad')
            ->orderBy('total', $orden)->orderBy('monto', $orden)->orderBy('u.numero_economico')
            ->limit($limite)->get()
            ->map(fn ($r) => [
                'clave' => $r->numero_economico,
                'etiqueta' => trim($r->numero_economico . ' ' . ($r->nombre_unidad ?? '')),
                'total' => (int) $r->total,
                'monto' => round((float) $r->monto, 2),
                'operadores' => (int) $r->operadores,
            ]);
    }

    /** Ajustes individuales de mayor o menor monto. */
    public function porMonto(string $orden = 'desc', int $limite = 10): Collection
    {
        return $this->base()
            ->select('a.id', 'a.folio', 'a.fecha', 'a.hora', 'a.monto_total', 'u.numero_economico', 'o.nombre_completo', 'o.clave_operador')
            ->orderBy('a.monto_total', $orden)->orderByDesc('a.fecha')
            ->limit($limite)->get();
    }

    public function histogramaMontos(): Collection
    {
        $casos = [];
        foreach (self::RANGOS as $i => [$min, $max]) {
            $casos[] = $max === null ? "WHEN a.monto_total >= {$min} THEN {$i}" : "WHEN a.monto_total >= {$min} AND a.monto_total < {$max} THEN {$i}";
        }
        $datos = $this->base()->selectRaw('CASE ' . implode(' ', $casos) . ' END as rango, COUNT(*) as total')
            ->groupBy('rango')->pluck('total', 'rango');

        return collect(self::RANGOS)->map(fn ($r, $i) => [
            'etiqueta' => $r[1] === null ? '$' . number_format($r[0]) . ' o mas' : '$' . number_format($r[0]) . ' - $' . number_format($r[1]),
            'total' => (int) ($datos[$i] ?? 0),
        ]);
    }

    public function porIngeniero(): Collection
    {
        return $this->base()->selectRaw("COALESCE(NULLIF(a.ingeniero, ''), 'Sin registrar') as ingeniero, COUNT(*) as total")
            ->groupBy('ingeniero')->orderByDesc('total')->limit(8)->pluck('total', 'ingeniero');
    }

    /** Filas para exportar a CSV con los mismos filtros del tablero. */
    public function filas(): \Generator
    {
        $q = $this->base()->leftJoin('zonas as z', 'z.id', '=', DB::raw('COALESCE(a.zona_id, u.zona_id)'))
            ->select('a.folio', 'a.fecha', 'a.hora', 'a.monto_total', 'u.numero_economico', 'o.clave_operador', 'o.nombre_completo', 'z.nombre as zona', 'a.ingeniero', 'a.firmado')
            ->orderBy('a.fecha')->orderBy('a.hora');
        foreach ($q->cursor() as $r) {
            yield $r;
        }
    }

    /** Opciones de ingenieros que aparecen en ajustes (para el filtro). */
    public static function ingenieros(): array
    {
        return DB::table('ajustes')->whereNotNull('ingeniero')->where('ingeniero', '!=', '')
            ->distinct()->orderBy('ingeniero')->pluck('ingeniero', 'ingeniero')->all();
    }

    private function conRango(string $desde, string $hasta): self
    {
        $this->filtros['desde'] = $desde;
        $this->filtros['hasta'] = $hasta;

        return $this;
    }

    private function normalizar(array $f): array
    {
        $hasta = $this->fecha($f['hasta'] ?? null) ?? today()->toDateString();
        // Sin rango se muestran los ultimos 12 meses completos hasta hoy
        $desde = $this->fecha($f['desde'] ?? null) ?? Carbon::parse($hasta)->subMonths(11)->startOfMonth()->toDateString();
        if ($desde > $hasta) {
            [$desde, $hasta] = [$hasta, $desde];
        }
        $hora = isset($f['hora']) && $f['hora'] !== '' && ctype_digit((string) $f['hora']) && (int) $f['hora'] < 24 ? (int) $f['hora'] : null;

        return [
            'desde' => $desde,
            'hasta' => $hasta,
            'zona_id' => Zona::decodeHashid($f['zona'] ?? null),
            'zona' => $f['zona'] ?? null,
            // Varias zonas a la vez (lo usa el reporte general)
            'zona_ids' => array_values(array_filter(array_map('intval', (array) ($f['zona_ids'] ?? [])))),
            'unidad' => isset($f['unidad']) && $f['unidad'] !== '' ? mb_substr(trim((string) $f['unidad']), 0, 20) : null,
            'operador_id' => Operador::decodeHashid($f['operador'] ?? null),
            'operador' => $f['operador'] ?? null,
            'ingeniero' => isset($f['ingeniero']) && $f['ingeniero'] !== '' ? mb_substr((string) $f['ingeniero'], 0, 150) : null,
            'firmado' => isset($f['firmado']) && in_array($f['firmado'], ['0', '1'], true) ? $f['firmado'] === '1' : null,
            'mes' => isset($f['mes']) && preg_match('/^\d{4}-\d{2}$/', (string) $f['mes']) ? $f['mes'] : null,
            'dia' => isset($f['dia']) && isset(self::DIAS[(int) $f['dia']]) ? (int) $f['dia'] : null,
            'hora' => $hora,
        ];
    }

    private function fecha(?string $valor): ?string
    {
        if (! $valor || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor)) {
            return null;
        }
        try {
            return Carbon::parse($valor)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
