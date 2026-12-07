<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EstadoEquipoRondin;
use App\Exceptions\ReglaNegocioException;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChecklistRondinRequest;
use App\Models\ChecklistRondin;
use App\Models\Unidad;
use App\Services\RondinService;
use App\Support\Catalogos;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Checklist de rondines nocturnos: registro por unidad y reporte diario en PDF.
 */
class ChecklistRondinController extends Controller
{
    public function __construct(private readonly RondinService $service) {}

    public function index(Request $request)
    {
        $date = $this->fecha($request);
        $filters = $request->only(['estado', 'search']);
        $records = ChecklistRondin::with('unidad.zona')->filtrar($filters)->delDia($date)->limit(1000)->get();
        $report = $this->service->reporte($date);
        $activeUnits = Unidad::where('activo', true)->count();

        return view('admin.rondines.index', [
            'fecha' => $date,
            'registros' => $records,
            'reporte' => $report,
            'unidadesActivas' => $activeUnits,
            'faltantes' => max(0, $activeUnits - $report['unidades_distintas']),
        ]);
    }

    public function create(Request $request)
    {
        $record = new ChecklistRondin([
            'fecha' => today(),
            'hora' => now()->format('H:i'),
            'unidad_id' => Unidad::decodeHashid($request->query('unidad')),
        ]);

        return view('admin.rondines.form', $this->datosFormulario($record));
    }

    public function store(ChecklistRondinRequest $request)
    {
        try {
            [$record] = $this->service->registrar($request->safe()->except(['foto', 'quitar_foto']), $request->user(), $request->file('foto'));
        } catch (ReglaNegocioException $e) {
            return back()->withInput()->withErrors(['foto' => $e->getMessage()]);
        }
        $message = 'Unidad ' . $record->unidad?->numero_economico . ' registrada en el rondín.';

        // "Guardar y siguiente" deja el formulario listo para la proxima unidad
        if ($request->input('accion') === 'siguiente') {
            return redirect()->route('admin.rondines.create')->with('success', $message);
        }

        return redirect()->route('admin.rondines.index', ['fecha' => $record->fecha->toDateString()])->with('success', $message);
    }

    public function show(ChecklistRondin $rondin)
    {
        $rondin->load(['unidad.zona', 'creador']);

        return view('admin.rondines.show', ['rondin' => $rondin]);
    }

    public function edit(ChecklistRondin $rondin)
    {
        return view('admin.rondines.form', $this->datosFormulario($rondin));
    }

    public function update(ChecklistRondinRequest $request, ChecklistRondin $rondin)
    {
        try {
            $this->service->actualizar($rondin, $request->safe()->except(['foto', 'quitar_foto']), $request->user(), $request->file('foto'), $request->boolean('quitar_foto'));
        } catch (ReglaNegocioException $e) {
            return back()->withInput()->withErrors(['foto' => $e->getMessage()]);
        }

        return redirect()->route('admin.rondines.show', $rondin)->with('success', 'Registro actualizado.');
    }

    public function destroy(ChecklistRondin $rondin)
    {
        $date = $rondin->fecha->toDateString();
        $this->service->eliminar($rondin);

        return redirect()->route('admin.rondines.index', ['fecha' => $date])->with('success', 'Registro eliminado.');
    }

    /** Foto (o miniatura con ?min=1) servida desde el disco privado. */
    public function foto(Request $request, ChecklistRondin $rondin)
    {
        $path = $request->boolean('min') ? ($rondin->foto_miniatura ?: $rondin->foto) : $rondin->foto;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Vista previa del reporte diario. */
    public function reporte(Request $request)
    {
        $date = $this->fecha($request);

        return view('admin.rondines.reporte', [
            'r' => $this->service->reporte($date),
            'conFotos' => $request->boolean('fotos', true),
        ]);
    }

    public function pdf(Request $request)
    {
        $date = $this->fecha($request);
        abort_if(! ChecklistRondin::whereDate('fecha', $date)->exists(), 404, 'No hay registros de rondín en esa fecha.');

        return $this->service->pdf($date, $request->boolean('fotos', true))->download($this->service->nombrePdf($date));
    }

    private function datosFormulario(ChecklistRondin $record): array
    {
        $date = $record->fecha?->toDateString() ?? today()->toDateString();

        return [
            'rondin' => $record,
            'unidades' => Catalogos::unidades(),
            'estados' => EstadoEquipoRondin::cases(),
            'equipos' => ChecklistRondin::EQUIPOS,
            // Hashids de unidades ya revisadas en la fecha, para avisar duplicados
            'revisadas' => Unidad::whereIn('id', $this->service->unidadesRevisadas($date))->get(['id'])->map->hashid->all(),
        ];
    }

    private function fecha(Request $request): string
    {
        $value = (string) $request->query('fecha', '');
        try {
            return $value !== '' ? Carbon::createFromFormat('Y-m-d', $value)->toDateString() : today()->toDateString();
        } catch (\Throwable) {
            return today()->toDateString();
        }
    }
}
