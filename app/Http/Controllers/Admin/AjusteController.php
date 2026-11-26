<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AjusteRequest;
use App\Models\Ajuste;
use App\Models\Unidad;
use App\Services\BitacoraService;
use App\Support\Catalogos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AjusteController extends Controller
{
    public function index(Request $request)
    {
        $ajustes = Ajuste::with(['operador', 'unidad', 'zona'])
            ->filtrar($request->only(['search', 'desde', 'hasta', 'firmado']))
            ->latest('fecha')->latest('id')
            ->paginate(20)->withQueryString();

        $totales = Ajuste::filtrar($request->only(['search', 'desde', 'hasta', 'firmado']))
            ->selectRaw('COUNT(*) as cantidad, COALESCE(SUM(monto_total),0) as monto')->first();

        return view('admin.ajustes.index', compact('ajustes', 'totales'));
    }

    public function create()
    {
        return view('admin.ajustes.form', $this->datosFormulario(new Ajuste(['fecha' => today(), 'hora' => now()->format('H:i')])));
    }

    public function store(AjusteRequest $request)
    {
        $datos = $request->safe()->except('documento_pdf');
        // Si no se indica zona se toma la de la unidad
        $datos['zona_id'] ??= Unidad::find($datos['unidad_id'])?->zona_id;
        $datos['created_by'] = $request->user()->id;
        $ajuste = Ajuste::create($datos);
        $this->guardarPdf($request, $ajuste);
        BitacoraService::registrar('ajuste.creado', $ajuste);

        return redirect()->route('admin.ajustes.show', $ajuste)->with('success', "Ajuste {$ajuste->folio_visible} registrado.");
    }

    public function show(Ajuste $ajuste)
    {
        $ajuste->load(['operador', 'unidad', 'zona', 'creador']);

        return view('admin.ajustes.show', compact('ajuste'));
    }

    public function edit(Ajuste $ajuste)
    {
        return view('admin.ajustes.form', $this->datosFormulario($ajuste));
    }

    public function update(AjusteRequest $request, Ajuste $ajuste)
    {
        $datos = $request->safe()->except('documento_pdf');
        $datos['zona_id'] ??= Unidad::find($datos['unidad_id'])?->zona_id;
        $ajuste->update($datos);
        $this->guardarPdf($request, $ajuste);
        BitacoraService::registrar('ajuste.actualizado', $ajuste);

        return redirect()->route('admin.ajustes.show', $ajuste)->with('success', "Ajuste {$ajuste->folio_visible} actualizado.");
    }

    public function destroy(Ajuste $ajuste)
    {
        BitacoraService::registrar('ajuste.eliminado', $ajuste, ['folio' => $ajuste->folio]);
        if ($ajuste->documento) {
            Storage::disk('local')->delete($ajuste->documento);
        }
        $ajuste->delete();

        return redirect()->route('admin.ajustes.index')->with('success', 'Ajuste eliminado.');
    }

    /** Descarga el PDF firmado; el archivo vive en el disco privado, nunca en /public. */
    public function pdf(Ajuste $ajuste)
    {
        abort_unless($ajuste->documento && Storage::disk('local')->exists($ajuste->documento), 404, 'Este ajuste no tiene PDF.');

        return Storage::disk('local')->response($ajuste->documento, 'Ajuste ' . $ajuste->folio_visible . '.pdf', [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function guardarPdf(AjusteRequest $request, Ajuste $ajuste): void
    {
        if (! $request->hasFile('documento_pdf')) {
            return;
        }
        if ($ajuste->documento) {
            Storage::disk('local')->delete($ajuste->documento);
        }
        $ajuste->update(['documento' => $request->file('documento_pdf')->store('ajustes', 'local')]);
    }

    private function datosFormulario(Ajuste $ajuste): array
    {
        return ['ajuste' => $ajuste, 'operadores' => Catalogos::operadores(), 'unidades' => Catalogos::unidades(), 'zonas' => Catalogos::zonas()];
    }
}
