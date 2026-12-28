<?php

namespace App\Support;

use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Cifrado reversible (AES-256-GCM) para el gestor de contraseñas.
 * Un hash (bcrypt) no sirve aqui: es de una sola via y la contraseña ya no se podria consultar.
 * La llave vive solo en .env (GESTOR_CLAVE); en la base solo queda el texto cifrado.
 */
class Boveda
{
    private const CIFRADO = 'aes-256-gcm';

    private static ?Encrypter $encrypter = null;

    public static function disponible(): bool
    {
        return self::encrypter() !== null;
    }

    public static function cifrar(?string $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        $encrypter = self::encrypter() ?? throw new RuntimeException('Falta GESTOR_CLAVE en el archivo .env.');

        return $encrypter->encryptString($valor);
    }

    /** Devuelve null si no hay llave o el texto no se puede descifrar (llave equivocada o dato alterado). */
    public static function descifrar(?string $cifrado): ?string
    {
        if ($cifrado === null || $cifrado === '') {
            return null;
        }
        $encrypter = self::encrypter();
        if (! $encrypter) {
            return null;
        }
        try {
            return $encrypter->decryptString($cifrado);
        } catch (\Throwable $e) {
            Log::warning('Gestor de contraseñas: no se pudo descifrar un registro', ['error' => $e->getMessage()]);

            return null;
        }
    }

    public static function generarClave(): string
    {
        return 'base64:' . base64_encode(Encrypter::generateKey(self::CIFRADO));
    }

    /** Para pruebas: olvida la llave cargada. */
    public static function reiniciar(): void
    {
        self::$encrypter = null;
    }

    private static function encrypter(): ?Encrypter
    {
        if (self::$encrypter) {
            return self::$encrypter;
        }
        $clave = (string) config('gestor.clave');
        if ($clave === '') {
            return null;
        }
        $bytes = str_starts_with($clave, 'base64:') ? base64_decode(substr($clave, 7), true) : $clave;
        if (! is_string($bytes) || ! Encrypter::supported($bytes, self::CIFRADO)) {
            Log::error('GESTOR_CLAVE invalida: debe ser de 32 bytes (usa php artisan lusa:gestor-clave).');

            return null;
        }

        return self::$encrypter = new Encrypter($bytes, self::CIFRADO);
    }
}
