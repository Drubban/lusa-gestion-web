<?php

namespace App\Services;

use App\Models\Operador;
use App\Support\ComparadorNombres;
use Illuminate\Support\Collection;

/**
 * Encuentra (o crea) el operador de un documento importado.
 * Orden: 1) clave con nombre compatible, 2) nombre parecido, 3) clave sola,
 * 4) alta del operador si trae clave nueva.
 */
class ResolutorOperador
{
    private const UMBRAL = 0.75;

    private ?Collection $operadores = null;

    /** @var string[] avisos del ultimo resolver() */
    public array $avisos = [];

    public function resolver(?string $clave, ?string $nombre, bool $crear = true): ?Operador
    {
        $this->avisos = [];
        $clave = $clave !== null ? trim($clave) : null;
        $nombre = $nombre !== null ? trim(preg_replace('/\s+/', ' ', $nombre)) : null;
        $porClave = $clave ? $this->todos()->firstWhere('clave_operador', $clave) : null;

        if ($porClave && (! $nombre || ComparadorNombres::similitud($porClave->nombre_completo, $nombre) >= self::UMBRAL)) {
            return $porClave;
        }

        $porNombre = $nombre ? $this->buscarPorNombre($nombre) : null;
        if ($porNombre) {
            if ($clave && $porNombre->clave_operador !== $clave) {
                $this->avisos[] = "la clave {$clave} del documento no corresponde a {$nombre}; se uso la clave del catalogo ({$porNombre->clave_operador})";
            }

            return $porNombre;
        }

        if ($porClave) {
            $this->avisos[] = "la clave {$clave} es de {$porClave->nombre_completo} pero el documento dice {$nombre}; se uso la clave";

            return $porClave;
        }

        if ($clave && $nombre && $crear) {
            $nuevo = Operador::create(['clave_operador' => $clave, 'nombre_completo' => $nombre, 'activo' => true]);
            $this->todos()->push($nuevo);
            $this->avisos[] = "se dio de alta el operador {$clave} {$nombre}";

            return $nuevo;
        }

        return null;
    }

    private function buscarPorNombre(string $nombre): ?Operador
    {
        $mejor = null;
        $puntaje = 0;
        foreach ($this->todos() as $op) {
            $s = ComparadorNombres::similitud($op->nombre_completo, $nombre);
            if ($s > $puntaje) {
                [$mejor, $puntaje] = [$op, $s];
            }
        }

        return $puntaje >= self::UMBRAL ? $mejor : null;
    }

    private function todos(): Collection
    {
        return $this->operadores ??= Operador::query()->get(['id', 'clave_operador', 'nombre_completo']);
    }
}
