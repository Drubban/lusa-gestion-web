<?php

namespace App\Enums;

use App\Enums\CategoriaInventario;

enum TipoCredencial: string
{
    case EquipoComputo = 'equipo_computo';
    case Dvr = 'dvr';
    case Mdvr = 'mdvr';
    case Red = 'red';
    case Correo = 'correo';
    case Plataforma = 'plataforma';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::EquipoComputo => 'Equipo de computo',
            self::Dvr => 'DVR',
            self::Mdvr => 'MDVR',
            self::Red => 'Red / modem / WiFi',
            self::Correo => 'Correo',
            self::Plataforma => 'Plataforma / acceso remoto',
            self::Otro => 'Otro',
        };
    }

    public function icono(): string
    {
        return match ($this) {
            self::EquipoComputo => 'bi-pc-display',
            self::Dvr, self::Mdvr => 'bi-camera-video',
            self::Red => 'bi-router',
            self::Correo => 'bi-envelope',
            self::Plataforma => 'bi-globe2',
            self::Otro => 'bi-key',
        };
    }

    /** Categoria al dar de alta el equipo en inventario desde el gestor. */
    public function categoriaInventario(): CategoriaInventario
    {
        return match ($this) {
            self::EquipoComputo => CategoriaInventario::EquiposComputo,
            self::Dvr => CategoriaInventario::Cctv,
            self::Mdvr => CategoriaInventario::EquipoUnidades,
            self::Red => CategoriaInventario::RoutersSwitches,
            default => CategoriaInventario::Otros,
        };
    }

    public static function opciones(): array
    {
        $out = [];
        foreach (self::cases() as $t) {
            $out[$t->value] = $t->etiqueta();
        }

        return $out;
    }
}
