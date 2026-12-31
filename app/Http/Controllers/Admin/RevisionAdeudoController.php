<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DictamenAdeudo;
use App\Http\Controllers\Controller;
use App\Http\Requests\RevisionAdeudoRequest;
use App\Models\Ingeniero;
use App\Models\Operador;
use App\Models\RevisionAdeudo;
use App\Models\Unidad;
use App\Services\BitacoraService;
use App\Support\Catalogos;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Revision de adeudos que reclaman los operadores. */
class RevisionAdeudoController extends Controller
{
    public function index(Request $request)
    {
        $filtros = $request->only(['search', 'dictamen', 'desde', 'hasta']) + ['ingeniero_id' => Ingeniero::decodeHashid($request->ingeniero)];
        $base = RevisionAdeudo::filtrar($filtros);

        return view('admin.revisiones_adeudo.index', [
            'revisiones' => (clone $base)->with(['operador', 'unidad', 'ingeniero'])
                ->latest('fecha_revision')->latest('id')->paginate(20)->withQueryString(),
            'totales' => (clone $base)->selectRaw("COUNT(*) as cantidad, COALESCE(SUM(monto_reclamado),0) as monto, COALESCE(SUM(monto_ajustado),0) as ajustado,
                SUM(CASE WHEN dictamen = 'procede' THEN 1 ELSE 0 END) as procede,
                SUM(CASE WHEN dictamen = 'pendiente' THEN 1 ELSE 0 END) as pendiente")->first(),
            'ingenieros' => Ingeniero::opciones(),
            'dictamenes' => DictamenAdeudo::opciones(),
        ]);
    }

    public function create(Request $request)
    {
        $revision = new RevisionAdeudo([
            'fecha_revision' => today(),
            'fecha_adeudo' => today(),
            'hora_revision' => now()->format('H:i'),
            'dictamen' => DictamenAdeudo::Pendiente,
            'revision_opto' => true,
        ]);
        if ($operador = Operador::findByHashid($request->operador)) {
            $revision->setRelation('operador', $operador);
        }

        return view('admin.revisiones_adeudo.form', $this->datosFormulario($revision));
    }

    public function store(RevisionAdeudoRequest $request)
    {
        $revision = DB::transaction(function () use ($request) {
            $revision = RevisionAdeudo::create($request->safe()->except('firmas') + ['created_by' => $request->user()->id]);
            $this->guardarFirmas($revision, $request->validated('firmas') ?? []);

            return $revision;
        });
        BitacoraService::registrar('revision_adeudo.creada', $revision);

        return redirect()->route('admin.revisiones-adeudo.show', $revision)->with('success', "Revision {$revision->folio} registrada.");
    }

    public function show(RevisionAdeudo $revision)
    {
        $revision->load(['operador', 'unidad.zona', 'ingeniero', 'creador', 'firmas']);
        $otras = RevisionAdeudo::where('operador_id', $revision->operador_id)->whereKeyNot($revision->id)
            ->latest('fecha_revision')->limit(5)->get();

        return view('admin.revisiones_adeudo.show', compact('revision', 'otras'));
    }

    public function edit(RevisionAdeudo $revision)
    {
        return view('admin.revisiones_adeudo.form', $this->datosFormulario($revision->load(['operador', 'unidad', 'ingeniero', 'firmas'])));
    }

    public function update(RevisionAdeudoRequest $request, RevisionAdeudo $revision)
    {
        DB::transaction(function () use ($request, $revision) {
            $revision->update($request->safe()->except('firmas'));
            $this->guardarFirmas($revision, $request->validated('firmas') ?? []);
        });
        BitacoraService::registrar('revision_adeudo.actualizada', $revision);

        return redirect()->route('admin.revisiones-adeudo.show', $revision)->with('success', 'Revision actualizada.');
    }

    public function destroy(RevisionAdeudo $revision)
    {
        BitacoraService::registrar('revision_adeudo.eliminada', $revision);
        $revision->firmas()->delete();
        $revision->delete();

        return redirect()->route('admin.revisiones-adeudo.index')->with('success', 'Revision eliminada.');
    }

    public function pdf(RevisionAdeudo $revision)
    {
        $revision->load(['operador', 'unidad.zona', 'ingeniero', 'firmas']);

        return Pdf::loadView('admin.revisiones_adeudo.pdf', [
            'revision' => $revision,
            'texto' => config('adeudos.texto_documento'),
            'porcentaje' => config('adeudos.porcentaje_efectivo'),
        ])
            ->setPaper('letter')
            ->setOptions(['isRemoteEnabled' => false, 'defaultFont' => 'DejaVu Sans'])
            ->download("revision_adeudo_{$revision->folio}.pdf");
    }

    private function guardarFirmas(RevisionAdeudo $revision, array $firmas): void
    {
        foreach (array_keys(RevisionAdeudo::FIRMAS) as $tipo) {
            $revision->guardarFirma($tipo, $firmas[$tipo] ?? null);
        }
    }

    private function datosFormulario(RevisionAdeudo $revision): array
    {
        return [
            'revision' => $revision,
            'operadores' => Catalogos::operadores(),
            'unidades' => Catalogos::unidades(),
            'ingenieros' => Ingeniero::opciones($revision->ingeniero_id),
            'dictamenes' => DictamenAdeudo::opciones(),
        ];
    }
}
