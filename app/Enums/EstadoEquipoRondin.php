<?php

namespace App\Enums;

/** Estado de un equipo (barras, Telpo, MDVR) observado durante el rondin. */
enum EstadoEquipoRondin: string
{
    case Encendido = 'encendido';
    case Apagado = 'apagado';
    case Revision = 'revision';
    case NoInstalado = 'no_instalado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Encendido => 'Encendido',
            self::Apagado => 'Apagado',
            self::Revision => 'Programar revisión',
            self::NoInstalado => 'No instalado',
        };
    }

    /** Texto corto para tablas y PDF. */
    public function corto(): string
    {
        return match ($this) {
            self::Encendido => 'Encendido',
            self::Apagado => 'Apagado',
            self::Revision => 'Revisión',
            self::NoInstalado => 'N/A',
        };
    }

    public function tono(): string
    {
        return match ($this) {
            self::Encendido => 'success',
            self::Apagado => 'danger',
            self::Revision => 'warning',
            self::NoInstalado => 'muted',
        };
    }

    public function icono(): string
    {
        return match ($this) {
            self::Encendido => 'bi-check-circle-fill',
            self::Apagado => 'bi-x-circle-fill',
            self::Revision => 'bi-tools',
            self::NoInstalado => 'bi-dash-circle',
        };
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
