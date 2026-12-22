<?php

namespace App\Enums;

enum DictamenAdeudo: string
{
    case Pendiente = 'pendiente';
    case Procede = 'procede';
    case NoProcede = 'no_procede';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Procede => 'Procede',
            self::NoProcede => 'No procede',
        };
    }

    public function tono(): string
    {
        return match ($this) {
            self::Pendiente => 'accent',
            self::Procede => 'success',
            self::NoProcede => 'danger',
        };
    }

    public static function opciones(): array
    {
        $out = [];
        foreach (self::cases() as $d) {
            $out[$d->value] = $d->etiqueta();
        }

        return $out;
    }
}
