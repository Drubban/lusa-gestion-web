<?php

namespace App\Http\Middleware;

use App\Support\Permisos;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * La app necesita la habilidad en su token y que el rol actual la conserve
 * (si a un usuario se le quita un permiso, deja de funcionarle sin reinstalar).
 */
class PermisoApp
{
    public function handle(Request $request, Closure $next, string ...$habilidades): Response
    {
        $usuario = $request->user();
        foreach ($habilidades as $habilidad) {
            if (! $usuario || ! $usuario->tokenCan($habilidad) || ! in_array($habilidad, Permisos::habilidadesApp($usuario), true)) {
                return response()->json([
                    'message' => 'Tu perfil no tiene acceso a esta opcion.',
                    'codigo' => 'sin_permiso',
                ], 403);
            }
        }

        return $next($request);
    }
}
