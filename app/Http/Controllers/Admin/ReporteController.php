<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BitacoraService;
use App\Models\Zona;
use App\Services\ReporteGeneralService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Reporte general imprimible (o "Guardar como PDF" desde el navegador) para juntas. */
class ReporteController extends Controller
{
    private function lista(array $nombres): string
    {
        $ultimo = array_pop($nombres);

        return $nombres ? implode(', ', $nombres) . ' y ' . $ultimo : (string) $ultimo;
    }

    public function general(Request $request)
    {
        $datos = $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date'],
            'secciones' => ['nullable', 'array'],
            'secciones.*' => ['string'],
            'zonas' => ['nullable', 'array'],
            'zonas.*' => ['string', 'max:64'],
        ]);
        $hasta = isset($datos['hasta']) ? Carbon::parse($datos['hasta']) : today();
        $desde = isset($datos['desde']) ? Carbon::parse($datos['desde']) : today()->startOfYear();
        if ($desde->gt($hasta)) {
            [$desde, $hasta] = [$hasta, $desde];
        }
        $secciones = array_values(array_intersect($datos['secciones'] ?? array_keys(ReporteGeneralService::SECCIONES), array_keys(ReporteGeneralService::SECCIONES)));

        // Zonas: las elegidas en la pantalla o, si no se eligio ninguna, las configuradas por defecto
        $todasZonas = Zona::where('activo', true)->orderBy('nombre')->get();
        if (array_key_exists('zonas', $datos)) {
            $zonas = $todasZonas->filter(fn ($z) => in_array($z->hashid, $datos['zonas'] ?? [], true));
        } else {
            $porDefecto = array_map('mb_strtolower', config('reportes.zonas_por_defecto', []));
            $zonas = $todasZonas->filter(fn ($z) => in_array(mb_strtolower($z->nombre), $porDefecto, true));
        }
        if ($zonas->isEmpty() || $zonas->count() === $todasZonas->count()) {
            $zonas = collect();
        }

        $reporte = new ReporteGeneralService($desde->toDateString(), $hasta->toDateString(), $zonas->pluck('id')->all());
        BitacoraService::registrar('reporte.general', null, ['desde' => $desde->toDateString(), 'hasta' => $hasta->toDateString()]);

        return view('admin.reportes.general', [
            'desde' => $desde,
            'hasta' => $hasta,
            'resumen' => $reporte->resumen(),
            'datos' => $reporte->generar($secciones),
            'secciones' => $secciones,
            'todas' => ReporteGeneralService::SECCIONES,
            'elaboro' => config('rondines.responsable'),
            'todasZonas' => $todasZonas,
            'zonas' => $zonas,
            'zonasTexto' => $zonas->isEmpty() ? 'Todas las zonas' : $this->lista($zonas->map(fn ($z) => ucwords($z->nombre))->all()),
            'presets' => [
                'Este año' => [today()->startOfYear(), today()],
                'Este mes' => [today()->startOfMonth(), today()],
                'Mes anterior' => [today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()],
                'Ultimos 3 meses' => [today()->subMonths(2)->startOfMonth(), today()],
                'Ultimos 12 meses' => [today()->subMonths(11)->startOfMonth(), today()],
            ],
        ]);
    }
}
