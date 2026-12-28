<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Para ver una contraseña guardada hay que confirmar la contraseña propia.
 * La confirmacion dura config('gestor.confirmacion_minutos').
 */
class ConfirmarGestor
{
    public const SESION = 'gestor.confirmado_en';

    public function handle(Request $request, Closure $next): Response
    {
        $confirmado = (int) $request->session()->get(self::SESION, 0);
        if ($confirmado && now()->timestamp - $confirmado < config('gestor.confirmacion_minutos', 15) * 60) {
            return $next($request);
        }

        $url = route('admin.credenciales.confirmar', ['volver' => url()->previous()]);
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Confirma tu contraseña para ver contraseñas guardadas.', 'confirmar' => $url], 423);
        }

        return redirect($url);
    }
}
