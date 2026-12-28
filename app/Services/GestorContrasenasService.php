<?php

namespace App\Services;

use App\Enums\EstadoInventario;
use App\Enums\TipoCredencial;
use App\Models\Credencial;
use App\Models\Inventario;

/** Guarda accesos del gestor y los liga con el inventario por numero de serie. */
class GestorContrasenasService
{
    /**
     * @param  array  $datos  campos validados; 'contrasena' y 'notas' en texto plano (null = no cambiar)
     * @return array{0: Credencial, 1: ?string} credencial y aviso sobre el inventario
     */
    public function guardar(Credencial $credencial, array $datos, ?int $userId, bool $cambiarNotas = true): array
    {
        $contrasena = $datos['contrasena'] ?? null;
        $notas = $datos['notas'] ?? null;
        unset($datos['contrasena'], $datos['notas']);

        $credencial->fill($datos);
        if ($contrasena !== null && $contrasena !== '') {
            $credencial->asignarContrasena($contrasena);
        }
        if ($cambiarNotas) {
            $credencial->asignarNotas($notas !== '' ? $notas : null);
        }
        $credencial->updated_by = $userId;
        $credencial->created_by ??= $userId;

        [$inventario, $aviso] = $this->ligarInventario($credencial);
        $credencial->inventario_id = $inventario?->id;
        $credencial->save();

        return [$credencial, $aviso];
    }

    /** Busca en inventario por numero de serie (exacto, sin importar mayusculas). */
    public function buscarSerie(?string $serie): ?Inventario
    {
        $serie = trim((string) $serie);
        if ($serie === '') {
            return null;
        }

        return Inventario::whereRaw('UPPER(TRIM(numero_serie)) = ?', [mb_strtoupper($serie)])->first();
    }

    /** Si el numero de serie no esta en inventario, se da de alta el equipo. */
    private function ligarInventario(Credencial $credencial): array
    {
        $serie = trim((string) $credencial->numero_serie);
        if ($serie === '') {
            return [null, null];
        }
        if ($existente = $this->buscarSerie($serie)) {
            return [$existente, "Equipo encontrado en inventario ({$this->etiqueta($existente)})."];
        }

        $tipo = $credencial->tipo instanceof TipoCredencial ? $credencial->tipo : TipoCredencial::from($credencial->tipo);
        $nuevo = Inventario::create([
            'nombre' => mb_substr($credencial->nombre_equipo, 0, 100),
            'categoria' => $tipo->categoriaInventario(),
            'estado' => EstadoInventario::Activo,
            'numero_serie' => $serie,
            'cantidad' => 1,
            'stock' => 0,
            'entregado' => 1,
            'area' => mb_substr($credencial->area_visible, 0, 100),
            'nombre_recibe' => $credencial->responsable_nombre,
            'clave_empleado' => $credencial->responsable_clave,
            'ubicacion' => $credencial->direccion ? mb_substr($credencial->direccion, 0, 150) : null,
            'observaciones' => 'Alta automatica desde el gestor de contraseñas.',
        ]);
        $nuevo->update(['clave_inventario' => 'GES-' . str_pad((string) $nuevo->id, 4, '0', STR_PAD_LEFT)]);
        BitacoraService::registrar('inventario.alta_desde_gestor', $nuevo);

        return [$nuevo, "El numero de serie no estaba en inventario: se dio de alta ({$this->etiqueta($nuevo)})."];
    }

    private function etiqueta(Inventario $item): string
    {
        return trim(($item->clave_inventario ?: 'Folio ' . ($item->folio_inventario ?? $item->id)) . ' - ' . $item->nombre);
    }
}
