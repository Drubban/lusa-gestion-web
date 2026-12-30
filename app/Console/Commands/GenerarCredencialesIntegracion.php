<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/** Genera la llave de API y el secreto compartido de la integracion con telpo-admin (no escribe ningun archivo). */
class GenerarCredencialesIntegracion extends Command
{
    protected $signature = 'integracion:telpo-credenciales';

    protected $description = 'Genera la llave de API y el secreto compartido para telpo-admin';

    public function handle(): int
    {
        $llave = 'lg_'.bin2hex(random_bytes(24));
        $secreto = base64_encode(random_bytes(32));

        $this->line('');
        $this->info('Pega ESTAS dos lineas en el .env de lusa-gestion (este proyecto):');
        $this->line('TELPO_INTEGRACION_API_KEY_HASH='.hash('sha256', $llave));
        $this->line('TELPO_INTEGRACION_SECRET='.$secreto);
        $this->line('');
        $this->info('Y ESTAS en el .env de telpo-admin (la llave en claro solo vive ahi):');
        $this->line('LUSA_API_KEY='.$llave);
        $this->line('LUSA_SECRET='.$secreto);
        $this->line('');
        $this->warn('No las compartas por chat ni las guardes en el repositorio. Despues ejecuta: php artisan config:clear');

        return self::SUCCESS;
    }
}
