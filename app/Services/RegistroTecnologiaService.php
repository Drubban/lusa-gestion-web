<?php

namespace App\Services;

use App\Enums\TipoTecnologia;
use App\Models\Tecnologia;
use App\Models\Unidad;

/**
 * Alta o actualizacion de un equipo fisico (Telpo, GPS, radio...) a partir de
 * los registros de Sistemas. Identifica el equipo por su codigo (T-01, A-07)
 * o por su IMEI, lo coloca en la unidad indicada y, si la unidad ya tenia otro
 * equipo del mismo tipo, retira el anterior conservando su historial.
 */
class RegistroTecnologiaService
{
    /** Columnas del detalle que identifican al equipo por tipo. */
    private const IMEI = ['telpo' => ['imei_fisico', 'imei_telpo'], 'gps' => ['imei_gps'], 'radio' => ['imei_radio'], 'barras' => ['id_barra']];

    /** @var string[] avisos del ultimo registrar() */
    public array $avisos = [];

    /**
     * @param array{codigo?: ?string, numero_serie?: ?string, modelo?: ?string, fecha_instalacion?: ?string,
     *              ubicacion?: ?string, observaciones?: ?string, nombre?: ?string, activo?: bool} $common
     * @param array<string, ?string> $detail campos propios del tipo
     * @return array{0: Tecnologia, 1: bool} [registro, creado]
     */
    public function registrar(TipoTecnologia $type, ?Unidad $unit, array $common, array $detail, ?int $userId): array
    {
        $this->avisos = [];
        $codigo = $common['codigo'] ?? null;
        $record = $codigo ? Tecnologia::where('tipo', $type->value)->where('codigo', $codigo)->first() : null;
        foreach (self::IMEI[$type->value] ?? [] as $column) {
            $value = $detail[$column] ?? null;
            if ($record || $value === null || $value === '') {
                continue;
            }
            $record = Tecnologia::where('tipo', $type->value)
                ->whereHas($type->relacion(), fn ($q) => $q->where($column, $value))->first();
        }
        if ($record && $unit && $record->unidad_id && $record->unidad_id !== $unit->id) {
            $from = $record->unidad?->numero_economico;
            $this->avisos[] = trim(($record->codigo ?? $type->etiqueta()) . " se movio de la unidad {$from}");
        }

        if ($unit) {
            $other = Tecnologia::where('unidad_id', $unit->id)->where('tipo', $type->value)
                ->when($record, fn ($q) => $q->where('id', '!=', $record->id))->first();
            if ($other && ! $record && ! $other->codigo) {
                // Registro anterior sin codigo (datos viejos): se actualiza con el equipo real
                $record = $other;
            } elseif ($other) {
                $this->retirar($other, $unit, $codigo);
            }
        }

        $attributes = array_filter([
            'codigo' => $codigo,
            'numero_serie' => $common['numero_serie'] ?? null,
            'modelo' => $common['modelo'] ?? null,
            'fecha_instalacion' => $common['fecha_instalacion'] ?? null,
            'nombre' => $common['nombre'] ?? null,
        ], fn ($v) => $v !== null && $v !== '') + [
            'unidad_id' => $unit?->id,
            'ubicacion' => $unit ? null : ($common['ubicacion'] ?? null),
            'activo' => $common['activo'] ?? true,
        ];
        if (($common['observaciones'] ?? '') !== '') {
            $attributes['observaciones'] = $this->unirNotas($record?->observaciones, $common['observaciones']);
        }

        $created = ! $record;
        if ($record) {
            $record->update($attributes);
        } else {
            $record = Tecnologia::create($attributes + ['tipo' => $type, 'created_by' => $userId]);
        }

        $this->guardarDetalle($record, $type, array_filter($detail, fn ($v) => $v !== null && $v !== ''));

        return [$record, $created];
    }

    private function guardarDetalle(Tecnologia $record, TipoTecnologia $type, array $detail): void
    {
        $relation = $record->{$type->relacion()}();
        $current = $relation->first();
        if ($current && $type === TipoTecnologia::Telpo && isset($detail['imei_telpo'])
            && $current->imei_telpo && $current->imei_telpo !== $detail['imei_telpo']) {
            // El identificador anterior se conserva (era el ID de la app en los datos viejos)
            $detail['imei_antes'] = $current->imei_telpo;
        }
        if ($current && $type === TipoTecnologia::Gps && isset($detail['imei_gps'])
            && $current->imei_gps && $current->imei_gps !== $detail['imei_gps']) {
            $record->update(['observaciones' => $this->unirNotas($record->observaciones, "IMEI GPS anterior: {$current->imei_gps}")]);
        }
        $current ? $current->update($detail) : $relation->create($detail);
    }

    private function retirar(Tecnologia $old, Unidad $unit, ?string $newCode): void
    {
        $note = 'Retirado de la unidad ' . $unit->numero_economico . ($newCode ? " al instalar {$newCode}" : '') . ' (' . now()->format('d/m/Y') . ')';
        $old->update([
            'unidad_id' => null,
            'activo' => false,
            'ubicacion' => 'Retirado de ' . $unit->numero_economico,
            'observaciones' => $this->unirNotas($old->observaciones, $note),
        ]);
        $this->avisos[] = ($old->codigo ? "{$old->codigo} " : 'el equipo anterior ') . "quedo retirado de la unidad {$unit->numero_economico}";
    }

    private function unirNotas(?string $current, string $add): string
    {
        if (! $current) {
            return $add;
        }

        return str_contains($current, $add) ? $current : $current . "\n" . $add;
    }
}
