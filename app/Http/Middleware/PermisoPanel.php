<?php

namespace App\Http\Middleware;

use App\Support\Permisos;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Revisa que el rol del usuario permita la ruta del panel solicitada. */
class PermisoPanel
{
    public function handle(Request $request, Closure $next): Response
    {
        $ruta = $request->route()?->getName();
        if (! Permisos::permiteRuta($request->user(), $ruta)) {
            $mensaje = str_ends_with((string) $ruta, '.destroy')
                ? 'Solo un administrador puede borrar registros.'
                : 'Tu perfil no tiene acceso a esta seccion.';
            abort(403, $mensaje);
        }

        return $next($request);
    }
}
