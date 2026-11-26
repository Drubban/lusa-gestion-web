<?php

namespace App\Enums;

enum EstadoRevision: string
{
    case Pendiente = 'pendiente';
    case EnProceso = 'en_proceso';
    case Resuelto = 'resuelto';
    case Cancelado = 'cancelado';
    case NoAsignada = 'no_asignada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::EnProceso => 'En proceso',
            self::Resuelto => 'Resuelto',
            self::Cancelado => 'Cancelado',
            self::NoAsignada => 'No asignada a sistemas',
        };
    }

    public function tono(): string
    {
        return match ($this) {
            self::Pendiente => 'warning',
            self::EnProceso => 'info',
            self::Resuelto => 'success',
            self::Cancelado => 'danger',
            self::NoAsignada => 'muted',
        };
    }

    public static function opciones(): array
    {
        $out = [];
        foreach (self::cases() as $c) {
            $out[$c->value] = $c->etiqueta();
        }

        return $out;
    }
}
