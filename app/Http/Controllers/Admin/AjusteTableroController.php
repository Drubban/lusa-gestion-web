<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Operador;
use App\Services\AjusteIndicadoresService;
use App\Support\Catalogos;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Tablero de ajustes estilo Power BI: indicadores, tendencias y rankings
 * que responden a filtros y a clics sobre las graficas.
 */
class AjusteTableroController extends Controller
{
    private const PARAMETROS = ['desde', 'hasta', 'zona', 'unidad', 'operador', 'ingeniero', 'firmado', 'mes', 'dia', 'hora'];

    public function __invoke(Request $request)
    {
        $indicadores = new AjusteIndicadoresService($request->only(self::PARAMETROS));
        $f = $indicadores->filtros();

        if ($request->query('formato') === 'csv') {
            return $this->csv($indicadores);
        }

        return view('admin.ajustes.tablero', [
            'f' => $f,
            'kpis' => $indicadores->kpis(),
            'porMes' => $indicadores->porMes(),
            'porDia' => $indicadores->porDiaSemana(),
            'mapa' => $indicadores->mapaCalor(),
            'porZona' => $indicadores->porZona(),
            'masOperadores' => $indicadores->operadores('desc'),
            'menosOperadores' => $indicadores->operadores('asc'),
            'masUnidades' => $indicadores->unidades('desc'),
            'menosUnidades' => $indicadores->unidades('asc'),
            'mayorMonto' => $indicadores->porMonto('desc'),
            'menorMonto' => $indicadores->porMonto('asc'),
            'histograma' => $indicadores->histogramaMontos(),
            'porIngeniero' => $indicadores->porIngeniero(),
            'zonas' => Catalogos::zonas(),
            'ingenieros' => AjusteIndicadoresService::ingenieros(),
            'operadorFiltro' => $f['operador_id'] ? Operador::find($f['operador_id']) : null,
            'chips' => $this->chips($f, $request),
            'presets' => $this->presets($request),
            'actual' => array_filter($request->only(self::PARAMETROS), fn ($v) => $v !== null && $v !== ''),
        ]);
    }

    /** Filtros activos que se pueden quitar con un clic (como en Power BI). */
    private function chips(array $f, Request $request): array
    {
        $chips = [];
        $quitar = fn (string ...$campos) => route('admin.ajustes.tablero', array_diff_key($request->only(self::PARAMETROS), array_flip($campos)));
        if ($f['mes']) {
            $chips[] = ['Mes: ' . Carbon::createFromFormat('Y-m', $f['mes'])->translatedFormat('F Y'), $quitar('mes')];
        }
        if ($f['dia']) {
            $chips[] = ['Dia: ' . AjusteIndicadoresService::DIAS[$f['dia']], $quitar('dia')];
        }
        if ($f['hora'] !== null) {
            $chips[] = ['Hora: ' . str_pad((string) $f['hora'], 2, '0', STR_PAD_LEFT) . ':00', $quitar('hora')];
        }
        if ($f['operador_id'] && $op = Operador::find($f['operador_id'])) {
            $chips[] = ['Operador: ' . $op->nombre_completo, $quitar('operador')];
        }
        if ($f['unidad']) {
            $chips[] = ['Unidad: ' . $f['unidad'], $quitar('unidad')];
        }
        if ($f['zona_id']) {
            $chips[] = ['Zona: ' . (Catalogos::zonas()[$f['zona']] ?? ''), $quitar('zona')];
        }
        if ($f['ingeniero']) {
            $chips[] = ['Ingeniero: ' . $f['ingeniero'], $quitar('ingeniero')];
        }
        if ($f['firmado'] !== null) {
            $chips[] = [$f['firmado'] ? 'Solo firmados' : 'Sin firma', $quitar('firmado')];
        }

        return $chips;
    }

    /** Rangos rapidos de fechas conservando los demas filtros. */
    private function presets(Request $request): array
    {
        $resto = $request->except(['desde', 'hasta', 'mes', 'formato', 'page']);
        $rango = fn (Carbon $d, Carbon $h) => route('admin.ajustes.tablero', $resto + ['desde' => $d->toDateString(), 'hasta' => $h->toDateString()]);

        return [
            'Este mes' => $rango(today()->startOfMonth(), today()),
            'Mes anterior' => $rango(today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()),
            'Ultimos 3 meses' => $rango(today()->subMonths(2)->startOfMonth(), today()),
            'Este año' => $rango(today()->startOfYear(), today()),
            '12 meses' => $rango(today()->subMonths(11)->startOfMonth(), today()),
        ];
    }

    private function csv(AjusteIndicadoresService $indicadores)
    {
        $nombre = 'ajustes_' . $indicadores->filtros()['desde'] . '_' . $indicadores->filtros()['hasta'] . '.csv';

        return response()->streamDownload(function () use ($indicadores) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['folio', 'fecha', 'hora', 'monto', 'unidad', 'clave_operador', 'operador', 'zona', 'ingeniero', 'firmado']);
            foreach ($indicadores->filas() as $r) {
                fputcsv($out, [$r->folio, $r->fecha, substr((string) $r->hora, 0, 5), $r->monto_total, $r->numero_economico, $r->clave_operador, $r->nombre_completo, $r->zona, $r->ingeniero, $r->firmado ? 'si' : 'no']);
            }
            fclose($out);
        }, $nombre, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
