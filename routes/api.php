<?php

use App\Http\Controllers\Api;
use Illuminate\Support\Facades\Route;

/*
| API de la app movil. Todas las rutas:
| - responden JSON,
| - verifican la firma HMAC de la app (si APP_SIGNATURE_SECRET esta definido),
| - tienen limite de peticiones,
| - revisan el permiso con el rol actual del usuario (permiso.app).
| Los ids viajan ofuscados (hashids).
*/

// Integracion servidor a servidor con telpo-admin (llave de API + firma + respuesta cifrada; ver config/integraciones.php).
// No usa la firma de la app movil ni Sanctum: no la llama ningun usuario.
Route::middleware(['json', 'throttle:20,1', 'integracion.telpo'])->prefix('integraciones/telpo')->group(function () {
    Route::post('unidad-qr', [Api\IntegracionTelpoController::class, 'unidadQr']);
});

Route::middleware(['json', 'firma.app'])->group(function () {
    Route::get('health', fn () => response()->json(['ok' => true, 'hora' => now()->toIso8601String()]))->middleware('throttle:30,1');
    Route::post('login', [Api\AuthController::class, 'login'])->middleware('throttle:login-app');

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        Route::post('logout', [Api\AuthController::class, 'logout']);
        Route::get('perfil', [Api\AuthController::class, 'perfil']);
        Route::get('resumen', Api\ResumenController::class);

        Route::middleware('permiso.app:catalogos:leer')->group(function () {
            Route::get('departamentos', [Api\CatalogoController::class, 'departamentos']);
            Route::get('unidades', [Api\CatalogoController::class, 'unidades']);
            Route::get('operadores', [Api\CatalogoController::class, 'operadores']);
            Route::get('catalogos/documentos', [Api\CatalogoController::class, 'catalogosDocumento']);
            Route::post('unidades/qr', [Api\CatalogoController::class, 'porQr']);
        });

        Route::middleware('permiso.app:movimientos:escribir')->group(function () {
            Route::get('movimientos', [Api\MovimientoController::class, 'index']);
            Route::get('movimientos/dentro', [Api\MovimientoController::class, 'dentro']);
            Route::post('movimientos', [Api\MovimientoController::class, 'store']);
            Route::post('movimientos/sincronizar', [Api\MovimientoController::class, 'sincronizar']);
        });

        Route::middleware('permiso.app:documentos:escribir')->group(function () {
            Route::get('operadores/{operador}/historial', [Api\CatalogoController::class, 'historialOperador']);
            Route::post('documentos/mantenimiento', [Api\DocumentoController::class, 'mantenimiento']);
            Route::post('documentos/capacitacion', [Api\DocumentoController::class, 'capacitacion']);
        });

        Route::middleware('permiso.app:agendamientos:leer')->group(function () {
            Route::get('agendamientos', [Api\AgendamientoController::class, 'index']);
            Route::get('agendamientos/motivos', [Api\AgendamientoController::class, 'motivos']);
        });
        Route::middleware('permiso.app:agendamientos:escribir')->group(function () {
            Route::post('agendamientos/{agendamiento}/cumplir', [Api\AgendamientoController::class, 'cumplir']);
            Route::post('agendamientos/{agendamiento}/no-presentado', [Api\AgendamientoController::class, 'noPresentado']);
        });

        Route::middleware('permiso.app:revisiones:escribir')->group(function () {
            Route::get('revisiones', [Api\RevisionController::class, 'index']);
            Route::get('revisiones/catalogos', [Api\RevisionController::class, 'catalogos']);
            Route::post('revisiones', [Api\RevisionController::class, 'store']);
            Route::patch('revisiones/{revision}', [Api\RevisionController::class, 'update']);
        });

        // Consulta de una unidad por QR o desde la lista: operador, tecnologia, mantenimiento...
        Route::post('unidades/consulta', [Api\CatalogoController::class, 'consulta'])->middleware('permiso.app:unidades:consultar');

        Route::get('inventario', [Api\InventarioController::class, 'index'])->middleware('permiso.app:inventario:leer');

        Route::middleware('permiso.app:rondines:escribir')->group(function () {
            Route::get('rondines', [Api\RondinController::class, 'index']);
            Route::get('rondines/catalogos', [Api\RondinController::class, 'catalogos']);
            Route::get('rondines/pdf', [Api\RondinController::class, 'pdf']);
            Route::post('rondines', [Api\RondinController::class, 'store']);
        });
    });
});
