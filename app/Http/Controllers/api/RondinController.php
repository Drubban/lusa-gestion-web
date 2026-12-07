<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoEquipoRondin;
use App\Exceptions\ReglaNegocioException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\RondinApiRequest;
use App\Http\Resources\RondinResource;
use App\Models\ChecklistRondin;
use App\Services\RondinService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Checklist de rondines desde la app. */
class RondinController extends Controller
{
    public function __construct(private readonly RondinService $service) {}

    /** Registros del dia (por defecto hoy) con el resumen del reporte. */
    public function index(Request $request)
    {
        try {
            $date = Carbon::createFromFormat('Y-m-d', (string) $request->query('fecha', today()->toDateString()))->toDateString();
        } catch (\Throwable) {
            $date = today()->toDateString();
        }
        $report = $this->service->reporte($date);

        return RondinResource::collection($report['registros'])->additional([
            'resumen' => [
                'fecha' => $date,
                'total' => $report['total'],
                'unidades_distintas' => $report['unidades_distintas'],
                'primera' => $report['primera'],
                'ultima' => $report['ultima'],
                'sin_bateria' => $report['sin_bateria'],
                'con_falla' => $report['con_falla'],
                'equipos' => $report['resumen'],
            ],
        ]);
    }

    public function catalogos()
    {
        return response()->json([
            'estados' => EstadoEquipoRondin::opciones(),
            'equipos' => ChecklistRondin::EQUIPOS,
            'responsable' => config('rondines.responsable'),
        ]);
    }

    /** PDF del reporte diario para compartirlo desde el celular. */
    public function pdf(Request $request)
    {
        try {
            $date = Carbon::createFromFormat('Y-m-d', (string) $request->query('fecha', today()->toDateString()))->toDateString();
        } catch (\Throwable) {
            return response()->json(['message' => 'Fecha invalida.'], 422);
        }
        if (! ChecklistRondin::whereDate('fecha', $date)->exists()) {
            return response()->json(['message' => 'No hay registros de rondín en esa fecha.'], 404);
        }

        return $this->service->pdf($date, $request->boolean('fotos', true))->download($this->service->nombrePdf($date));
    }

    /** Alta idempotente: reenviar el mismo uuid devuelve el registro existente (200). */
    public function store(RondinApiRequest $request)
    {
        $photo = null;
        if ($request->filled('foto_base64')) {
            // Admite "data:image/jpeg;base64,..." o solo el base64
            $encoded = preg_replace('/^data:image\/[a-z]+;base64,/i', '', (string) $request->input('foto_base64'));
            $photo = base64_decode($encoded, true);
            if ($photo === false) {
                return response()->json(['message' => 'La foto no es válida.', 'errors' => ['foto_base64' => ['La foto no es válida.']]], 422);
            }
        }

        try {
            [$record, $created] = $this->service->registrar(
                $request->safe()->except(['foto_base64', 'token_qr']),
                $request->user(),
                $photo,
                'app',
            );
        } catch (ReglaNegocioException $e) {
            return response()->json(['message' => $e->getMessage(), 'codigo' => 'regla_negocio'], 422);
        }

        return (new RondinResource($record->load('unidad.zona')))->response()->setStatusCode($created ? 201 : 200);
    }
}
