<?php

return [
    // Zonas que incluye el reporte general si no se eligen otras (nombres como estan en el catalogo de zonas)
    'zonas_por_defecto' => array_values(array_filter(array_map('trim', explode(',', (string) env('REPORTE_ZONAS', 'citrus,reyes,central norte,apaxco'))))),
];
