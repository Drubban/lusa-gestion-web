<?php

namespace App\Services;

use App\Enums\TipoPersonaDocumento;
use App\Models\DocumentoCapacitacion;
use App\Models\DocumentoMantenimiento;
use App\Models\Operador;
use App\Models\Unidad;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Alta y edicion de documentos (mantenimiento y capacitacion) para panel y app.
 * Los datos llegan ya validados por su FormRequest con los ids decodificados.
 */
class DocumentoService
{
    public function __construct(private readonly AgendamientoService $agendamientos) {}

    public function guardarMantenimiento(array $datos, ?DocumentoMantenimiento $documento = null): DocumentoMantenimiento
    {
        if (! $documento && ! empty($datos['uuid']) && $existente = DocumentoMantenimiento::where('uuid', $datos['uuid'])->first()) {
            return $existente;
        }

        return DB::transaction(function () use ($datos, $documento) {
            $unidad = Unidad::with('asignacionVigente')->findOrFail($datos['unidad_id']);

            $atributos = [
                'unidad_id' => $unidad->id,
                ...$this->persona($datos),
                'tecnologia_reportada' => implode(',', $datos['tecnologias'] ?? []),
                'estado_camaras' => $this->resumenCamaras($datos['camaras'] ?? []),
                'prueba_barras' => $datos['prueba_barras'] ?? null,
                'comentarios' => $datos['comentarios'] ?? null,
                'fecha' => $datos['fecha'],
                'hora' => $datos['hora'],
                'vigente' => $datos['vigente'] ?? true,
            ];

            if ($documento) {
                $documento->update($atributos);
            } else {
                $documento = DocumentoMantenimiento::create($atributos + [
                    'uuid' => $datos['uuid'] ?? null,
                    'usuario_id' => Auth::id(),
                ]);
                $this->agendamientos->cumplirPendientesDeUnidad($unidad->id);
            }

            foreach (array_keys(DocumentoMantenimiento::FIRMAS) as $tipo) {
                $documento->guardarFirma($tipo, $datos['firmas'][$tipo] ?? null);
            }

            BitacoraService::registrar('documento_mantenimiento.guardado', $documento);

            return $documento;
        });
    }

    public function guardarCapacitacion(array $datos, ?DocumentoCapacitacion $documento = null): DocumentoCapacitacion
    {
        if (! $documento && ! empty($datos['uuid']) && $existente = DocumentoCapacitacion::where('uuid', $datos['uuid'])->first()) {
            return $existente;
        }

        return DB::transaction(function () use ($datos, $documento) {
            $unidad = Unidad::with('asignacionVigente')->findOrFail($datos['unidad_id']);

            $atributos = [
                'unidad_id' => $unidad->id,
                ...$this->persona($datos),
                'tipo_capacitacion' => $datos['tipo_capacitacion'] ?? null,
                'fecha' => $datos['fecha'],
                'hora' => $datos['hora'],
                'fecha_vencimiento' => $datos['fecha_vencimiento'] ?? null,
                'instructor' => $datos['instructor'] ?? null,
                'duracion_horas' => $datos['duracion_horas'] ?? null,
                'observaciones' => $datos['observaciones'] ?? null,
                'vigente' => $datos['vigente'] ?? true,
            ];

            if ($documento) {
                $documento->update($atributos);
            } else {
                $documento = DocumentoCapacitacion::create($atributos + [
                    'uuid' => $datos['uuid'] ?? null,
                    'usuario_id' => Auth::id(),
                ]);
            }

            foreach (array_keys(DocumentoCapacitacion::FIRMAS) as $tipo) {
                $documento->guardarFirma($tipo, $datos['firmas'][$tipo] ?? null);
            }

            BitacoraService::registrar('documento_capacitacion.guardado', $documento);

            return $documento;
        });
    }

    /**
     * La persona se elige aparte de la unidad. Un operador de nuevo ingreso se da de
     * alta en el catalogo con su clave (o se liga si la clave ya existe).
     */
    private function persona(array $datos): array
    {
        $tipo = TipoPersonaDocumento::tryFrom($datos['persona_tipo'] ?? '') ?? TipoPersonaDocumento::Operador;
        if ($tipo === TipoPersonaDocumento::Operador) {
            return ['persona_tipo' => $tipo, 'operador_id' => $datos['operador_id'] ?? null, 'persona_nombre' => null, 'persona_clave' => null];
        }

        $nombre = trim((string) ($datos['persona_nombre'] ?? ''));
        $clave = trim((string) ($datos['persona_clave'] ?? '')) ?: null;
        $operadorId = null;
        if ($tipo === TipoPersonaDocumento::NuevoIngreso && $clave) {
            $operador = Operador::firstOrCreate(['clave_operador' => $clave], ['nombre_completo' => $nombre, 'activo' => true]);
            $operadorId = $operador->id;
            if ($operador->wasRecentlyCreated) {
                BitacoraService::registrar('operador.alta_por_documento', $operador);
            }
        }

        return ['persona_tipo' => $tipo, 'operador_id' => $operadorId, 'persona_nombre' => $nombre, 'persona_clave' => $clave];
    }

    private function resumenCamaras(array $camaras): ?string
    {
        if (empty($camaras)) {
            return null;
        }
        $ok = array_map(fn ($n) => "Camara {$n} OK", array_map('intval', $camaras));

        return implode(', ', $ok);
    }
}
