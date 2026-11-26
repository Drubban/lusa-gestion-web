<?php

namespace App\Console\Commands;

use App\Models\Ajuste;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Asocia los PDF firmados de una carpeta a los ajustes importados.
 * La relacion se hace con la columna archivo_origen que llena la importacion
 * (lista de nombres de archivo separada por comas).
 *
 * Uso: php artisan lusa:adjuntar-pdf-ajustes "C:\ruta\Ajustes"
 */
class AdjuntarPdfAjustes extends Command
{
    protected $signature = 'lusa:adjuntar-pdf-ajustes {carpeta : Carpeta con los PDF de ajustes} {--forzar : Reemplaza el PDF si el ajuste ya tenia uno}';

    protected $description = 'Copia los PDF de ajustes al almacenamiento privado y los liga a cada ajuste';

    public function handle(): int
    {
        $carpeta = rtrim($this->argument('carpeta'), '\\/');
        if (! is_dir($carpeta)) {
            $this->error("La carpeta no existe: {$carpeta}");

            return self::FAILURE;
        }

        // nombre de archivo en minusculas => ruta completa (se busca tambien en subcarpetas)
        $pdfs = [];
        $iterador = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($carpeta, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterador as $archivo) {
            if (strtolower($archivo->getExtension()) === 'pdf') {
                $pdfs[mb_strtolower($archivo->getFilename())] ??= $archivo->getPathname();
            }
        }
        $this->info(count($pdfs) . ' PDF encontrados.');

        $ligados = 0;
        $sinPdf = [];
        Ajuste::whereNotNull('archivo_origen')->orderBy('id')->each(function (Ajuste $ajuste) use ($pdfs, &$ligados, &$sinPdf) {
            if ($ajuste->documento && ! $this->option('forzar')) {
                return;
            }
            $candidatos = array_map(fn ($n) => mb_strtolower(trim($n)), explode(',', $ajuste->archivo_origen));
            $ruta = null;
            foreach ($candidatos as $nombre) {
                if (str_ends_with($nombre, '.pdf') && isset($pdfs[$nombre])) {
                    $ruta = $pdfs[$nombre];
                    break;
                }
            }
            if (! $ruta) {
                $sinPdf[] = $ajuste->folio_visible . ' (' . $ajuste->archivo_origen . ')';

                return;
            }
            if ($ajuste->documento) {
                Storage::disk('local')->delete($ajuste->documento);
            }
            $destino = 'ajustes/' . $ajuste->hashid . '.pdf';
            $flujo = fopen($ruta, 'rb');
            try {
                Storage::disk('local')->put($destino, $flujo);
            } finally {
                is_resource($flujo) && fclose($flujo);
            }
            $ajuste->update(['documento' => $destino]);
            $ligados++;
        });

        $this->info("PDF ligados: {$ligados}.");
        if ($sinPdf) {
            $this->warn(count($sinPdf) . ' ajustes sin PDF en la carpeta:');
            foreach ($sinPdf as $linea) {
                $this->line("  - {$linea}");
            }
        }

        return self::SUCCESS;
    }
}
