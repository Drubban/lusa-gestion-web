<?php

return [
    // Nombre que firma el reporte diario de rondines (se puede cambiar en el .env)
    'responsable' => env('RONDIN_RESPONSABLE', 'Ing. U. Yair Romero P.'),
    // Al marcar un equipo como "Programar revision" se abre una revision pendiente en optocontrol
    'crear_revisiones' => (bool) env('RONDIN_CREAR_REVISIONES', true),
    // Lado mayor en pixeles de la foto guardada y de la miniatura usada en listas y PDF
    'foto_lado_max' => 1600,
    'miniatura_lado_max' => 420,
    // Peso maximo de la foto que se acepta (KB)
    'foto_max_kb' => 12288,
];
