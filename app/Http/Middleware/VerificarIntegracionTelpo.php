<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protege la integracion con telpo-admin: llave de API + firma HMAC + nonce de un solo uso + IP opcional.
 *
 * Cabeceras que manda telpo-admin:
 *   X-Integration-Key:       llave de API (se compara por hash)
 *   X-Integration-Timestamp: segundos unix
 *   X-Integration-Nonce:     aleatorio unico por peticion (16 a 64 caracteres)
 *   X-Integration-Signature: hex(HMAC_SHA256(claveFirma, METODO\nRUTA\nTIMESTAMP\nNONCE\nSHA256(cuerpo)))
 *
 * Los rechazos no dicen cual de las comprobaciones fallo (solo se anota en el log) para no ayudar a un atacante.
 */
class VerificarIntegracionTelpo
{
    public const REQUEST_NONCE_ATTR = 'integracion_nonce';

    public function handle(Request $request, Closure $next): Response
    {
        $hashLlave = (string) config('integraciones.telpo.api_key_hash');
        $secreto = base64_decode((string) config('integraciones.telpo.secret'), true);

        // Sin configurar: la ruta ni siquiera "existe" para quien pregunte.
        if ($hashLlave === '' || $secreto === false || strlen($secreto) < 32) {
            abort(404);
        }

        $ips = config('integraciones.telpo.allowed_ips', []);
        if ($ips !== [] && ! in_array($request->ip(), $ips, true)) {
            return $this->rechazar($request, 'ip_no_permitida');
        }

        $llave = (string) $request->header('X-Integration-Key', '');
        $timestamp = (string) $request->header('X-Integration-Timestamp', '');
        $nonce = (string) $request->header('X-Integration-Nonce', '');
        $firma = (string) $request->header('X-Integration-Signature', '');

        if ($llave === '' || ! ctype_digit($timestamp) || ! preg_match('/^[A-Za-z0-9\-]{16,64}$/', $nonce) || ! preg_match('/^[a-f0-9]{64}$/', $firma)) {
            return $this->rechazar($request, 'cabeceras_mal_formadas');
        }
        if (! hash_equals($hashLlave, hash('sha256', $llave))) {
            return $this->rechazar($request, 'llave_invalida');
        }

        $ventana = max(30, (int) config('integraciones.telpo.window', 120));
        if (abs(time() - (int) $timestamp) > $ventana) {
            return $this->rechazar($request, 'fuera_de_ventana');
        }

        $mensaje = implode("\n", [
            strtoupper($request->method()),
            '/'.ltrim($request->path(), '/'),
            $timestamp,
            $nonce,
            hash('sha256', $request->getContent()),
        ]);
        if (! hash_equals(hash_hmac('sha256', $mensaje, self::signingKey($secreto)), $firma)) {
            return $this->rechazar($request, 'firma_invalida');
        }

        // Cada nonce se acepta una sola vez dentro de la ventana (el reenvio de una peticion capturada falla).
        if (! Cache::add('integracion_telpo_nonce:'.$nonce, 1, $ventana * 2)) {
            return $this->rechazar($request, 'nonce_repetido');
        }

        $request->attributes->set(self::REQUEST_NONCE_ATTR, $nonce);

        return $next($request);
    }

    public static function signingKey(string $secret): string
    {
        return hash_hkdf('sha256', $secret, 32, 'telpo-integracion-firma');
    }

    public static function encryptionKey(string $secret): string
    {
        return hash_hkdf('sha256', $secret, 32, 'telpo-integracion-cifrado');
    }

    private function rechazar(Request $request, string $motivo): Response
    {
        Log::warning('Integracion telpo rechazada', ['motivo' => $motivo, 'ip' => $request->ip()]);

        return response()->json(['message' => 'No autorizado.'], 401);
    }
}
