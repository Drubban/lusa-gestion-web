<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EstadoActividad;
use App\Http\Controllers\Controller;
use App\Http\Requests\ActividadGeneralRequest;
use App\Models\ActividadGeneral;
use App\Services\BitacoraService;
use Illuminate\Http\Request;

/**
 * Bitacora de actividades del departamento que no son de una unidad
 * (soporte a areas, entregas, compras, etc.). Antes vivia en la Hoja3 del Excel.
 */
class ActividadGeneralController extends Controller
{
    public function index(Request $request)
    {
        $filtros = $request->only(['search', 'status', 'area', 'desde', 'hasta']);
        $actividades = ActividadGeneral::filtrar($filtros)
            ->latest('fecha')->latest('id')
            ->paginate(25)->withQueryString();
        $areas = ActividadGeneral::query()->distinct()->orderBy('area')->pluck('area');
        $porEstado = ActividadGeneral::filtrar($filtros)
            ->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.actividades.index', [
            'actividades' => $actividades,
            'areas' => $areas,
            'estados' => EstadoActividad::opciones(),
            'porEstado' => $porEstado,
        ]);
    }

    public function create()
    {
        return view('admin.actividades.form', $this->datosFormulario(new ActividadGeneral([
            'fecha' => today(), 'status' => EstadoActividad::Pendiente,
        ])));
    }

    public function store(ActividadGeneralRequest $request)
    {
        $actividad = ActividadGeneral::create($request->validated() + ['created_by' => $request->user()->id]);
        BitacoraService::registrar('actividad.creada', $actividad);

        return redirect()->route('admin.actividades-generales.show', $actividad)->with('success', 'Actividad registrada.');
    }

    public function show(ActividadGeneral $actividad)
    {
        $actividad->load('creador');

        return view('admin.actividades.show', compact('actividad'));
    }

    public function edit(ActividadGeneral $actividad)
    {
        return view('admin.actividades.form', $this->datosFormulario($actividad));
    }

    public function update(ActividadGeneralRequest $request, ActividadGeneral $actividad)
    {
        $actividad->update($request->validated());
        BitacoraService::registrar('actividad.actualizada', $actividad);

        return redirect()->route('admin.actividades-generales.show', $actividad)->with('success', 'Actividad actualizada.');
    }

    public function destroy(ActividadGeneral $actividad)
    {
        BitacoraService::registrar('actividad.eliminada', $actividad);
        $actividad->delete();

        return redirect()->route('admin.actividades-generales.index')->with('success', 'Actividad eliminada.');
    }

    private function datosFormulario(ActividadGeneral $actividad): array
    {
        return [
            'actividad' => $actividad,
            'estados' => EstadoActividad::opciones(),
            'areas' => ActividadGeneral::query()->distinct()->orderBy('area')->pluck('area'),
        ];
    }
}
