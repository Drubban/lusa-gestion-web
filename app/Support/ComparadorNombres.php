<?php

namespace App\Support;

/**
 * Compara nombres de personas escritos de forma distinta:
 * orden diferente ("Galicia Castillo Eder" / "Eder Galicia Castillo"),
 * acentos, mayusculas y errores de captura ("Hernesto" / "Ernesto").
 */
class ComparadorNombres
{
    private const IGNORAR = ['de', 'del', 'la', 'las', 'los', 'y', 'no'];

    /** @return string[] palabras normalizadas */
    public static function tokens(?string $nombre): array
    {
        $texto = mb_strtolower(trim((string) $nombre));
        $texto = strtr($texto, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
        $texto = preg_replace('/[^a-z ]+/', ' ', $texto);
        $palabras = array_filter(explode(' ', $texto), fn ($p) => strlen($p) > 1 && ! in_array($p, self::IGNORAR, true));

        return array_values(array_unique($palabras));
    }

    /**
     * Similitud entre 0 y 1: proporcion de palabras del nombre mas corto que
     * aparecen (exactas o con 1-2 letras de diferencia) en el otro.
     */
    public static function similitud(?string $a, ?string $b): float
    {
        $ta = self::tokens($a);
        $tb = self::tokens($b);
        if (! $ta || ! $tb) {
            return 0.0;
        }
        [$corto, $largo] = count($ta) <= count($tb) ? [$ta, $tb] : [$tb, $ta];
        $coinciden = 0;
        foreach ($corto as $palabra) {
            foreach ($largo as $i => $otra) {
                $tolerancia = strlen($palabra) >= 7 ? 2 : (strlen($palabra) >= 4 ? 1 : 0);
                if ($palabra === $otra || levenshtein($palabra, $otra) <= $tolerancia) {
                    $coinciden++;
                    unset($largo[$i]);
                    break;
                }
            }
        }
        // Se exigen al menos 2 palabras en comun para no confundir homonimos de un solo apellido
        if ($coinciden < min(2, count($corto))) {
            return 0.0;
        }

        return $coinciden / count($corto);
    }
}
