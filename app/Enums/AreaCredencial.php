<?php

namespace App\Enums;

enum AreaCredencial: string
{
    case TabulacionZapata = 'tabulacion_zapata';
    case IndiosVerdes = 'indios_verdes';
    case ZonaCero = 'zona_cero';
    case Logistica = 'logistica';
    case Rh = 'rh';
    case Auditoria = 'auditoria';
    case Contabilidad = 'contabilidad';
    case GestionCambio = 'gestion_del_cambio';
    case Sistemas = 'sistemas';
    case Otra = 'otra';

    public function etiqueta(): string
    {
        return match ($this) {
            self::TabulacionZapata => 'Tabulacion Zapata',
            self::IndiosVerdes => 'Indios Verdes',
            self::ZonaCero => 'Zona Cero',
            self::Logistica => 'Logistica',
            self::Rh => 'Recursos Humanos',
            self::Auditoria => 'Auditoria',
            self::Contabilidad => 'Contabilidad',
            self::GestionCambio => 'Gestion del cambio',
            self::Sistemas => 'Sistemas',
            self::Otra => 'Otra',
        };
    }

    public static function opciones(): array
    {
        $out = [];
        foreach (self::cases() as $a) {
            $out[$a->value] = $a->etiqueta();
        }

        return $out;
    }
}
