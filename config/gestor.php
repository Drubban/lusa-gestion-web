<?php

return [
    /*
    | Llave propia del gestor de contraseñas (AES-256). Es independiente de APP_KEY:
    | si se rota APP_KEY las contraseñas guardadas siguen legibles.
    | Generala con: php artisan lusa:gestor-clave  y pegala en .env como GESTOR_CLAVE.
    | Si se pierde, las contraseñas guardadas NO se pueden recuperar: respaldala aparte.
    */
    'clave' => env('GESTOR_CLAVE'),

    // Minutos que dura la confirmacion de tu contraseña para ver contraseñas guardadas
    'confirmacion_minutos' => (int) env('GESTOR_CONFIRMACION_MINUTOS', 15),

    // Segundos que la contraseña se queda visible en pantalla
    'segundos_visible' => 30,
];
