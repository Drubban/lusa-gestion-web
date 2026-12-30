<?php

namespace App\Enums;

enum TipoTecnologia: string
{
    case Barras = 'barras';
    case Telpo = 'telpo';
    case Gps = 'gps';
    case Mdvr = 'mdvr';
    case Radio = 'radio';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Barras => 'Barras',
            self::Telpo => 'Telpo',
            self::Gps => 'GPS',
            self::Mdvr => 'MDVR',
            self::Radio => 'Radio',
        };
    }

    /** Campos propios de cada subtipo: [campo_formulario => columna_tabla]. */
    public function campos(): array
    {
        return match ($this) {
            self::Barras => ['id_barra' => 'Id barra', 'barras' => 'Barras', 'telefono' => 'Telefono', 'plan' => 'Plan'],
            self::Telpo => ['telpo' => 'Telpo', 'imei_telpo' => 'IMEI / ID de la app', 'imei_fisico' => 'IMEI del equipo (15 digitos)', 'imei_antes' => 'ID anterior', 'v_apk' => 'Version APK', 'telefono' => 'Telefono', 'plan' => 'Plan', 'costo_plan' => 'Costo del plan'],
            self::Gps => ['imei_gps' => 'IMEI GPS', 'telefono' => 'Telefono', 'plan' => 'Plan'],
            self::Mdvr => ['dvr' => 'DVR', 'modelo' => 'Modelo', 'camaras' => 'Camaras', 'memoria' => 'Memoria'],
            self::Radio => ['imei_radio' => 'IMEI / codigo', 'telefono' => 'Telefono'],
        };
    }

    /** Icono (Bootstrap Icons) para los indicadores de tecnologia. */
    public function icono(): string
    {
        return match ($this) {
            self::Barras => 'bi-upc-scan',
            self::Telpo => 'bi-credit-card-2-front',
            self::Gps => 'bi-geo-alt',
            self::Mdvr => 'bi-camera-video',
            self::Radio => 'bi-broadcast-pin',
        };
    }

    public function relacion(): string
    {
        return $this->value;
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
