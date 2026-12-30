<?php

/*
| Integracion con telpo-admin (panel de las validadoras Telpo).
|
| telpo-admin consulta aqui el codigo QR (token) de una unidad para mostrarlo en la Telpo de esa unidad.
| Seguridad (todo se exige a la vez):
|   1. Llave de API: telpo-admin la manda en X-Integration-Key; aqui solo se guarda su hash SHA-256.
|   2. Firma HMAC-SHA256 de cada peticion (metodo, ruta, fecha, nonce y hash del cuerpo), con ventana
|      de tiempo y nonce de un solo uso (evita reenvios).
|   3. La respuesta va cifrada con AES-256-GCM (clave derivada del secreto compartido) y atada al nonce
|      de la peticion, ademas del cifrado del transporte (Tailscale / HTTPS).
|   4. Lista de IPs permitidas (opcional) y limite de peticiones.
| Si no hay llave ni secreto configurados, la integracion queda apagada (responde 404).
| Genera los valores con: php artisan integracion:telpo-credenciales
*/
return [
    'telpo' => [
        // SHA-256 (hex) de la llave de API. La llave en claro solo vive en el .env de telpo-admin.
        'api_key_hash' => env('TELPO_INTEGRACION_API_KEY_HASH'),

        // Secreto compartido (32 bytes en base64). De aqui se derivan la clave de firma y la de cifrado.
        'secret' => env('TELPO_INTEGRACION_SECRET'),

        // IPs desde las que se acepta la integracion, separadas por coma (vacio = cualquiera con llave y firma).
        'allowed_ips' => array_values(array_filter(array_map('trim', explode(',', (string) env('TELPO_INTEGRACION_IPS', ''))))),

        // Segundos de tolerancia entre el reloj de telpo-admin y el de este servidor.
        'window' => (int) env('TELPO_INTEGRACION_VENTANA', 120),
    ],
];
