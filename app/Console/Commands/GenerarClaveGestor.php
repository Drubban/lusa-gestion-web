<?php

namespace App\Console\Commands;

use App\Support\Boveda;
use Illuminate\Console\Command;

/** Genera la llave del gestor de contraseñas. No la escribe en .env: se copia a mano. */
class GenerarClaveGestor extends Command
{
    protected $signature = 'lusa:gestor-clave';

    protected $description = 'Genera una llave nueva para cifrar el gestor de contraseñas (GESTOR_CLAVE)';

    public function handle(): int
    {
        if (config('gestor.clave')) {
            $this->warn('Ya hay una GESTOR_CLAVE configurada. Si la cambias, las contraseñas guardadas ya no se podran leer.');
            if (! $this->confirm('¿Generar otra de todos modos?', false)) {
                return self::SUCCESS;
            }
        }
        $this->line('Agrega esta linea a tu archivo .env y guarda una copia en un lugar seguro:');
        $this->newLine();
        $this->info('GESTOR_CLAVE=' . Boveda::generarClave());
        $this->newLine();
        $this->line('Despues ejecuta: php artisan config:clear');

        return self::SUCCESS;
    }
}
