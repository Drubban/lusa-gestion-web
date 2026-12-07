<?php

namespace App\Support;

use App\Exceptions\ReglaNegocioException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Guarda fotos tomadas con el celular: valida que realmente sean imagenes,
 * corrige la orientacion, reduce el tamano y elimina metadatos (EXIF/GPS)
 * volviendo a codificar en JPEG. Genera ademas una miniatura para listas y PDF.
 *
 * Si el servidor no tiene la extension GD se guarda el archivo original sin
 * miniatura (plan de degradacion): la funcion sigue operando.
 */
class FotoProcesador
{
    private const TIPOS = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    private const MAX_PIXELES = 40_000_000;

    /**
     * @return array{foto: string, miniatura: ?string}
     */
    public function guardar(UploadedFile|string $origen, string $carpeta, string $nombre): array
    {
        $binary = $origen instanceof UploadedFile ? (string) file_get_contents($origen->getRealPath()) : $origen;
        $info = @getimagesizefromstring($binary);
        if (! $info || ! in_array($info[2], self::TIPOS, true)) {
            throw new ReglaNegocioException('La foto debe ser JPG, PNG o WEBP.');
        }
        if ($info[0] * $info[1] > self::MAX_PIXELES) {
            throw new ReglaNegocioException('La foto tiene una resolución demasiado grande.');
        }

        $disk = Storage::disk('local');
        $base = trim($carpeta, '/') . '/' . $nombre;

        if (! function_exists('imagecreatefromstring')) {
            $extension = image_type_to_extension($info[2], false) ?: 'jpg';
            $disk->put("{$base}.{$extension}", $binary);

            return ['foto' => "{$base}.{$extension}", 'miniatura' => null];
        }

        $image = @imagecreatefromstring($binary);
        if (! $image) {
            throw new ReglaNegocioException('No se pudo leer la foto.');
        }
        $image = $this->orientar($image, $binary, $info[2]);

        $disk->put("{$base}.jpg", $this->jpeg($image, (int) config('rondines.foto_lado_max', 1600), 80));
        $disk->put("{$base}_min.jpg", $this->jpeg($image, (int) config('rondines.miniatura_lado_max', 420), 70));
        imagedestroy($image);

        return ['foto' => "{$base}.jpg", 'miniatura' => "{$base}_min.jpg"];
    }

    public function eliminar(?string ...$rutas): void
    {
        $rutas = array_filter($rutas);
        if ($rutas) {
            Storage::disk('local')->delete($rutas);
        }
    }

    /** Devuelve la imagen como data URI para incrustarla en PDF (sin descargas externas). */
    public static function dataUri(?string $ruta): ?string
    {
        if (! $ruta || ! Storage::disk('local')->exists($ruta)) {
            return null;
        }
        $mime = str_ends_with($ruta, '.png') ? 'image/png' : (str_ends_with($ruta, '.webp') ? 'image/webp' : 'image/jpeg');

        return "data:{$mime};base64," . base64_encode(Storage::disk('local')->get($ruta));
    }

    private function jpeg(\GdImage $image, int $maxSide, int $quality): string
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $maxSide / max($width, $height));
        $target = $image;
        if ($scale < 1) {
            $newWidth = max(1, (int) round($width * $scale));
            $newHeight = max(1, (int) round($height * $scale));
            $target = imagecreatetruecolor($newWidth, $newHeight);
            // Fondo blanco para PNG con transparencia
            imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
            imagecopyresampled($target, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        }
        ob_start();
        imagejpeg($target, null, $quality);
        $out = (string) ob_get_clean();
        if ($target !== $image) {
            imagedestroy($target);
        }

        return $out;
    }

    /** Las camaras guardan la rotacion en EXIF; se aplica antes de descartar los metadatos. */
    private function orientar(\GdImage $image, string $binary, int $type): \GdImage
    {
        if ($type !== IMAGETYPE_JPEG || ! function_exists('exif_read_data')) {
            return $image;
        }
        $exif = @exif_read_data('data://image/jpeg;base64,' . base64_encode($binary));
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
        if ($angle === 0) {
            return $image;
        }
        $rotated = imagerotate($image, $angle, 0);
        if ($rotated) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }
}
