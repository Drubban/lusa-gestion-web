<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\VerificarIntegracionTelpo;
use App\Models\Unidad;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Entrega a telpo-admin el codigo QR (token) de una unidad, para mostrarlo en la Telpo de esa unidad y que
 * esta aplicacion lo escanee. Solo se entrega el token de UNA unidad por peticion y la respuesta va cifrada
 * (AES-256-GCM) y atada al nonce de la peticion.
 */
class IntegracionTelpoController extends Controller
{
    public function unidadQr(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'numero' => ['required', 'string', 'max:40'],
        ]);

        $resultado = $this->buscarUnidad(trim($datos['numero']));
        if ($resultado === 'ambigua') {
            return response()->json(['message' => 'Hay varias unidades que coinciden con ese número.', 'codigo' => 'ambigua'], 409);
        }
        if ($resultado === null) {
            return response()->json(['message' => 'No hay una unidad con ese número.', 'codigo' => 'no_encontrada'], 404);
        }

        /** @var Unidad $unidad */
        $unidad = $resultado;
        Log::info('Integracion telpo: QR entregado', ['unidad_id' => $unidad->id, 'ip' => $request->ip()]);

        return response()->json($this->cifrar([
            'token_qr' => $unidad->token_qr,
            'numero_economico' => $unidad->numero_economico,
            'nombre_unidad' => $unidad->nombre_unidad,
            'emitido' => now()->timestamp,
        ], (string) $request->attributes->get(VerificarIntegracionTelpo::REQUEST_NONCE_ATTR)));
    }

    /**
     * Busca la unidad por numero economico (sin distinguir mayusculas). Si en telpo-admin la unidad se llama
     * "132-citrus", tambien prueba con "132"; solo se acepta si coincide exactamente una unidad.
     *
     * @return Unidad|'ambigua'|null
     */
    private function buscarUnidad(string $numero): Unidad|string|null
    {
        $porNumero = fn (string $valor) => Unidad::query()->where('activo', true)
            ->whereRaw('LOWER(numero_economico) = ?', [mb_strtolower($valor)])->limit(2)->get();

        $exactas = $porNumero($numero);
        if ($exactas->count() === 1) {
            return $exactas->first();
        }
        if ($exactas->count() > 1) {
            return 'ambigua';
        }

        $primero = preg_split('/[\s\-_\/]+/', $numero, 2)[0] ?? '';
        if ($primero !== '' && mb_strtolower($primero) !== mb_strtolower($numero)) {
            $parciales = $porNumero($primero);
            if ($parciales->count() === 1) {
                return $parciales->first();
            }
            if ($parciales->count() > 1) {
                return 'ambigua';
            }
        }

        return null;
    }

    /** @return array{v: int, iv: string, ct: string, tag: string} */
    private function cifrar(array $payload, string $nonce): array
    {
        $secreto = (string) base64_decode((string) config('integraciones.telpo.secret'), true);
        $clave = VerificarIntegracionTelpo::encryptionKey($secreto);
        $iv = random_bytes(12);

        $ct = openssl_encrypt(json_encode($payload, JSON_UNESCAPED_UNICODE), 'aes-256-gcm', $clave, OPENSSL_RAW_DATA, $iv, $tag, $nonce, 16);
        if ($ct === false) {
            abort(500, 'No se pudo cifrar la respuesta.');
        }

        return ['v' => 1, 'iv' => base64_encode($iv), 'ct' => base64_encode($ct), 'tag' => base64_encode($tag)];
    }
}
