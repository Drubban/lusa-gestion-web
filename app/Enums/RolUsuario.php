<?php

namespace App\Enums;

/**
 * Perfiles de acceso (panel web y app):
 * - Admin: todo, incluido borrar registros y administrar usuarios.
 * - Sistemas: todo excepto borrar registros y la vista de usuarios.
 * - Departamento (taller, lavado, diesel...): solo entradas y salidas de su departamento.
 */
enum RolUsuario: string
{
    case Admin = 'admin';
    case Sistemas = 'sistemas';
    case Departamento = 'departamento';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Sistemas => 'Sistemas',
            self::Departamento => 'Departamento',
        };
    }

    public function descripcion(): string
    {
        return match ($this) {
            self::Admin => 'Acceso total, incluye borrar registros y administrar usuarios.',
            self::Sistemas => 'Todo el panel y la app, sin borrar registros ni ver usuarios.',
            self::Departamento => 'Solo entradas y salidas de su departamento (web y app).',
        };
    }

    public function tono(): string
    {
        return match ($this) {
            self::Admin => 'purple',
            self::Sistemas => 'primary',
            self::Departamento => 'muted',
        };
    }

    public static function opciones(): array
    {
        $out = [];
        foreach (self::cases() as $rol) {
            $out[$rol->value] = $rol->etiqueta() . ' - ' . $rol->descripcion();
        }

        return $out;
    }
}
