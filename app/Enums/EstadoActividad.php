<?php

namespace App\Enums;

enum EstadoActividad: string
{
    case Pendiente = 'pendiente';
    case EnProceso = 'en_proceso';
    case Concluido = 'concluido';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::EnProceso => 'En proceso',
            self::Concluido => 'Concluido',
        };
    }

    public function tono(): string
    {
        return match ($this) {
            self::Pendiente => 'warning',
            self::EnProceso => 'info',
            self::Concluido => 'success',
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
