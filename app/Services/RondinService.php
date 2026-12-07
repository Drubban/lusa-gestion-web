<?php

namespace App\Services;

use App\Enums\DispositivoRevision;
use App\Enums\EstadoEquipoRondin;
use App\Enums\EstadoRevision;
use App\Models\ChecklistRondin;
use App\Models\RevisionOptocontrol;
use App\Models\Unidad;
use App\Models\Usuario;
use App\Support\FotoProcesador;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Logica del checklist de rondines, compartida por el panel y la app movil.
 */
class RondinService
{
    /** Equipo del rondin => dispositivo de optocontrol al que se manda la revision. */
    private const DISPOSITIVOS = [
        'barras' => DispositivoRevision::Barras,
        'telpo' => DispositivoRevision::Telpo,
        'mdvr' => DispositivoRevision::Camaras,
    ];

    public function __construct(private readonly FotoProcesador $photos) {}

    /**
     * Registra una unidad revisada. Si el uuid ya existe (reintento de la app)
     * devuelve el registro existente sin duplicarlo.
     *
     * @return array{0: ChecklistRondin, 1: bool} [registro, creado]
     */
    public function registrar(array $data, Usuario $user, UploadedFile|string|null $photo = null, string $origin = 'web'): array
    {
        $data['uuid'] ??= (string) Str::uuid();
        if ($existing = ChecklistRondin::where('uuid', $data['uuid'])->first()) {
            return [$existing, false];
        }

        $data = $this->normalizar($data);
        $stored = $photo ? $this->photos->guardar($photo, $this->carpeta($data['fecha']), $data['uuid']) : null;

        try {
            $record = DB::transaction(function () use ($data, $user, $stored, $origin) {
                $record = ChecklistRondin::create($data + [
                    'foto' => $stored['foto'] ?? null,
                    'foto_miniatura' => $stored['miniatura'] ?? null,
                    'origen' => $origin,
                    'created_by' => $user->id,
                ]);
                $this->abrirRevisiones($record, $user);

                return $record;
            });
        } catch (\Throwable $e) {
            // Si no se guardo el registro no debe quedar la foto huerfana
            $this->photos->eliminar($stored['foto'] ?? null, $stored['miniatura'] ?? null);
            throw $e;
        }

        BitacoraService::registrar('rondin.registrado', $record);

        return [$record, true];
    }

    public function actualizar(ChecklistRondin $record, array $data, Usuario $user, ?UploadedFile $photo = null, bool $removePhoto = false): ChecklistRondin
    {
        $data = $this->normalizar($data + ['fecha' => $record->fecha->toDateString()]);
        $old = [$record->foto, $record->foto_miniatura];

        if ($photo) {
            $stored = $this->photos->guardar($photo, $this->carpeta($data['fecha']), $record->uuid . '-' . Str::random(6));
            $data['foto'] = $stored['foto'];
            $data['foto_miniatura'] = $stored['miniatura'];
        } elseif ($removePhoto) {
            $data['foto'] = null;
            $data['foto_miniatura'] = null;
        }

        DB::transaction(function () use ($record, $data, $user) {
            $record->update($data);
            $this->abrirRevisiones($record, $user);
        });

        if ($photo || $removePhoto) {
            $this->photos->eliminar(...$old);
        }
        BitacoraService::registrar('rondin.actualizado', $record);

        return $record;
    }

    public function eliminar(ChecklistRondin $record): void
    {
        BitacoraService::registrar('rondin.eliminado', $record, ['unidad' => $record->unidad?->numero_economico, 'fecha' => $record->fecha?->toDateString()]);
        $files = [$record->foto, $record->foto_miniatura];
        $record->delete();
        $this->photos->eliminar(...$files);
    }

    /**
     * Datos del reporte diario: periodo cubierto, registros y conteos por equipo.
     */
    public function reporte(string $date): array
    {
        /** @var Collection<int, ChecklistRondin> $records */
        $records = ChecklistRondin::with(['unidad.zona', 'creador'])->delDia($date)->get();

        $summary = [];
        foreach (ChecklistRondin::EQUIPOS as $field => $label) {
            $summary[$field] = ['etiqueta' => $label];
            foreach (EstadoEquipoRondin::cases() as $state) {
                $summary[$field][$state->value] = $records->filter(fn ($r) => $r->{$field} === $state)->count();
            }
        }

        return [
            'fecha' => $date,
            'registros' => $records,
            'total' => $records->count(),
            'unidades_distintas' => $records->pluck('unidad_id')->unique()->count(),
            'primera' => $records->first()?->hora_corta,
            'ultima' => $records->last()?->hora_corta,
            'sin_bateria' => $records->where('sin_bateria', true)->count(),
            'con_falla' => $records->filter(fn ($r) => $r->tiene_falla)->count(),
            'resumen' => $summary,
            'responsable' => config('rondines.responsable'),
        ];
    }

    /**
     * PDF del reporte diario. Las fotos se incrustan como data URI para que el
     * PDF no descargue nada externo (isRemoteEnabled desactivado).
     */
    public function pdf(string $date, bool $withPhotos = true): \Barryvdh\DomPDF\PDF
    {
        $report = $this->reporte($date);
        $photos = [];
        if ($withPhotos) {
            foreach ($report['registros'] as $record) {
                $photos[$record->id] = FotoProcesador::dataUri($record->foto_miniatura ?: $record->foto);
            }
        }

        return Pdf::loadView('admin.rondines.pdf', ['r' => $report, 'fotos' => $photos, 'conFotos' => $withPhotos])
            ->setPaper('letter', 'landscape')
            ->setOption(['isRemoteEnabled' => false, 'isFontSubsettingEnabled' => true, 'dpi' => 96]);
    }

    public function nombrePdf(string $date): string
    {
        return 'Reporte_rondin_' . $date . '.pdf';
    }

    /** Unidades ya revisadas en la fecha (para avisar si se repite una). */
    public function unidadesRevisadas(string $date): array
    {
        return ChecklistRondin::whereDate('fecha', $date)->pluck('unidad_id')->unique()->values()->all();
    }

    private function normalizar(array $data): array
    {
        $data['sin_bateria'] = (bool) ($data['sin_bateria'] ?? false);
        foreach (array_keys(ChecklistRondin::EQUIPOS) as $field) {
            // Sin batería no se puede saber el estado de los equipos
            $data[$field] = $data['sin_bateria'] ? null : ($data[$field] ?? null);
        }
        $data['hora'] = substr((string) $data['hora'], 0, 5);
        $data['observaciones'] = isset($data['observaciones']) && trim((string) $data['observaciones']) !== '' ? trim($data['observaciones']) : null;

        return array_intersect_key($data, array_flip(['uuid', 'unidad_id', 'fecha', 'hora', 'sin_bateria', 'barras', 'telpo', 'mdvr', 'observaciones']));
    }

    /**
     * "Programar revision" abre una revision pendiente en optocontrol, salvo que
     * la unidad ya tenga una abierta para ese dispositivo.
     */
    private function abrirRevisiones(ChecklistRondin $record, Usuario $user): void
    {
        if (! config('rondines.crear_revisiones') || $record->sin_bateria) {
            return;
        }
        $unit = $record->unidad ?? Unidad::with('zona')->find($record->unidad_id);

        foreach (self::DISPOSITIVOS as $field => $device) {
            if ($record->{$field} !== EstadoEquipoRondin::Revision) {
                continue;
            }
            $open = RevisionOptocontrol::where('unidad_id', $record->unidad_id)
                ->where('disp', $device->value)
                ->whereIn('status', [EstadoRevision::Pendiente->value, EstadoRevision::EnProceso->value])
                ->exists();
            if ($open) {
                continue;
            }
            RevisionOptocontrol::create([
                'disp' => $device,
                'unidad_id' => $record->unidad_id,
                'fecha_reporte' => $record->fecha,
                'ruta' => $unit?->zona?->nombre ? ucfirst($unit->zona->nombre) : null,
                'problema' => trim('Detectado en rondín ' . $record->fecha->format('d/m/Y') . ' ' . $record->hora_corta . ': '
                    . ChecklistRondin::EQUIPOS[$field] . ' requiere revisión. ' . ($record->observaciones ?? '')),
                'status' => EstadoRevision::Pendiente,
                'responsable' => $user->nombre_visible,
                'created_by' => $user->id,
            ]);
        }
    }

    private function carpeta(string $date): string
    {
        return 'rondines/' . substr($date, 0, 7);
    }
}
