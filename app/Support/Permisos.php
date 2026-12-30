<?php

namespace App\Support;

use App\Enums\RolUsuario;
use App\Models\Usuario;

/**
 * Reglas de acceso centralizadas para panel y API. Se evalua con el rol
 * actual del usuario (no con lo que traiga el token), asi un cambio de rol
 * aplica de inmediato tambien en la app.
 */
class Permisos
{
    /** Rutas del panel que puede usar un usuario de departamento. */
    private const RUTAS_DEPARTAMENTO = [
        'admin.dashboard',
        'admin.movimientos.index',
        'admin.movimientos.create',
        'admin.movimientos.store',
        'admin.movimientos.show',
    ];

    /** Rutas exclusivas del administrador. */
    private const RUTAS_SOLO_ADMIN = ['admin.usuarios-app.*'];

    /** Habilidades de la app por rol. */
    private const HABILIDADES_DEPARTAMENTO = ['catalogos:leer', 'movimientos:escribir'];

    private const HABILIDADES_SISTEMAS = [
        'catalogos:leer', 'movimientos:escribir', 'agendamientos:leer', 'agendamientos:escribir',
        'revisiones:escribir', 'inventario:leer', 'rondines:escribir', 'documentos:escribir', 'resumen:leer', 'unidades:consultar',
    ];

    public static function permiteRuta(?Usuario $usuario, ?string $ruta): bool
    {
        if (! $usuario || ! $usuario->activo || ! $ruta) {
            return false;
        }

        return match ($usuario->rol) {
            RolUsuario::Admin => true,
            RolUsuario::Sistemas => ! self::coincide($ruta, self::RUTAS_SOLO_ADMIN) && ! self::esBorrado($ruta),
            default => in_array($ruta, self::RUTAS_DEPARTAMENTO, true),
        };
    }

    public static function puedeEliminar(?Usuario $usuario): bool
    {
        return $usuario?->rol === RolUsuario::Admin;
    }

    public static function habilidadesApp(Usuario $usuario): array
    {
        return $usuario->rol === RolUsuario::Departamento ? self::HABILIDADES_DEPARTAMENTO : self::HABILIDADES_SISTEMAS;
    }

    /** Solo opera con los movimientos de su propio departamento. */
    public static function limitadoADepartamento(?Usuario $usuario): bool
    {
        return $usuario?->rol === RolUsuario::Departamento;
    }

    private static function esBorrado(string $ruta): bool
    {
        return str_ends_with($ruta, '.destroy');
    }

    private static function coincide(string $ruta, array $patrones): bool
    {
        foreach ($patrones as $patron) {
            if (\Illuminate\Support\Str::is($patron, $ruta)) {
                return true;
            }
        }

        return false;
    }
}
