<?php

namespace App\Enums;

/** Quien trae la unidad en un mantenimiento o recibe la capacitacion. */
enum TipoPersonaDocumento: string
{
    case Operador = 'operador';
    case NuevoIngreso = 'nuevo_ingreso';
    case Posturero = 'posturero';
    case Prospecto = 'prospecto';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Operador => 'Operador registrado',
            self::NuevoIngreso => 'Operador de nuevo ingreso',
            self::Posturero => 'Posturero',
            self::Prospecto => 'Prospecto',
        };
    }

    /** Las personas que no son operador del catalogo se capturan con nombre. */
    public function requiereNombre(): bool
    {
        return $this !== self::Operador;
    }

    public static function opciones(): array
    {
        $out = [];
        foreach (self::cases() as $tipo) {
            $out[$tipo->value] = $tipo->etiqueta();
        }

        return $out;
    }
}
