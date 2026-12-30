<?php

namespace App\Console\Commands;

use App\Models\Inventario;
use App\Services\BitacoraService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Pasa a "entregado" todo el stock de las categorias indicadas (por defecto camaras/CCTV,
 * equipo de unidades y equipos de computo). Las pilas y baterias se conservan en stock.
 * Muestra lo que va a cambiar y pide confirmacion antes de guardar.
 */
class MarcarInventarioEntregado extends Command
{
    protected $signature = 'lusa:inventario-entregado
        {--categorias=cctv,equipo_unidades,equipos_computo : Categorias separadas por coma}
        {--conservar=pila,bateria,bater : Palabras del nombre que NO se tocan}
        {--sin-preguntar : Aplica sin pedir confirmacion}';

    protected $description = 'Marca como entregado el stock de camaras, MDVR, barras, GPS y equipos de computo (conserva pilas)';

    public function handle(): int
    {
        $categorias = array_filter(array_map('trim', explode(',', (string) $this->option('categorias'))));
        $conservar = array_filter(array_map('trim', explode(',', (string) $this->option('conservar'))));

        $consulta = Inventario::query()
            ->whereIn('categoria', $categorias)
            ->where('stock', '>', 0)
            ->whereNotIn('estado', ['baja', 'desecho'])
            ->where(function ($q) use ($conservar) {
                foreach ($conservar as $palabra) {
                    $q->where('nombre', 'NOT ILIKE', "%{$palabra}%");
                }
            })
            ->orderBy('categoria')->orderBy('nombre');

        $articulos = $consulta->get();
        if ($articulos->isEmpty()) {
            $this->info('No hay articulos con stock en esas categorias. No se cambio nada.');

            return self::SUCCESS;
        }

        $this->table(['Clave', 'Categoria', 'Articulo', 'Stock', 'Entregado ahora', 'Entregado despues'],
            $articulos->map(fn ($a) => [
                $a->clave_inventario ?: $a->id,
                $a->categoria?->etiqueta(),
                mb_strimwidth($a->nombre, 0, 45, '...'),
                $a->stock,
                $a->entregado,
                $a->entregado + $a->stock,
            ])->all());
        $this->line("Articulos: {$articulos->count()} · Piezas que pasan a entregado: {$articulos->sum('stock')}");
        $this->line('Se conservan sin cambio los articulos cuyo nombre tenga: ' . implode(', ', $conservar));

        if (! $this->option('sin-preguntar') && ! $this->confirm('¿Aplicar estos cambios?', false)) {
            $this->warn('Cancelado. No se cambio nada.');

            return self::SUCCESS;
        }

        $nota = 'Stock marcado como entregado el ' . now()->format('d/m/Y') . ' (ajuste de inventario).';
        DB::transaction(function () use ($articulos, $nota) {
            foreach ($articulos as $a) {
                $piezas = (int) $a->stock;
                $a->update([
                    'entregado' => (int) $a->entregado + $piezas,
                    'stock' => 0,
                    'observaciones' => trim(($a->observaciones ? $a->observaciones . "\n" : '') . $nota),
                ]);
                BitacoraService::registrar('inventario.stock_entregado', $a, ['piezas' => $piezas]);
            }
        });
        $this->info("Listo: {$articulos->count()} articulos quedaron con stock 0.");

        return self::SUCCESS;
    }
}
