<?php

namespace App\Enums;

/** Condicion del articulo: permite conservar bajas y desechos sin mezclarlos con lo disponible. */
enum EstadoInventario: string
{
    case Activo = 'activo';
    case Usado = 'usado';
    case Danado = 'danado';
    case Baja = 'baja';
    case Desecho = 'desecho';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Activo => 'Activo',
            self::Usado => 'Usado',
            self::Danado => 'Dañado',
            self::Baja => 'Baja',
            self::Desecho => 'Desecho',
        };
    }

    public function tono(): string
    {
        return match ($this) {
            self::Activo => 'success',
            self::Usado => 'info',
            self::Danado => 'warning',
            self::Baja => 'danger',
            self::Desecho => 'muted',
        };
    }

    /** Estados que ya no cuentan como equipo disponible. */
    public function fueraDeServicio(): bool
    {
        return in_array($this, [self::Baja, self::Desecho], true);
    }

    public static function opciones(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->etiqueta();
        }

        return $out;
    }
}
