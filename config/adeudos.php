<?php

return [
    /*
    | Texto que se imprime en el documento de revision de adeudo, debajo de los
    | datos y antes de las firmas. Se puede dejar vacio. Para cambiarlo sin tocar
    | codigo, define ADEUDOS_TEXTO_DOCUMENTO en el .env (usa \n para saltos de linea).
    */
    'texto_documento' => str_replace('\n', "\n", (string) env('ADEUDOS_TEXTO_DOCUMENTO', '')),

    // Porcentaje de efectivo que el operador debe dejar para que proceda la revision
    'porcentaje_efectivo' => 80,
];
