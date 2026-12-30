<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

// Autenticacion del panel
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
});
Route::post('logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// El panel requiere sesion; cada ruta se habilita segun el rol (ver App\Support\Permisos)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'panel', 'permiso'])->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    Route::resource('unidades', Admin\UnidadController::class)->parameters(['unidades' => 'unidad']);
    Route::post('unidades/{unidad}/regenerar-token', [Admin\UnidadController::class, 'regenerarToken'])->name('unidades.regenerar-token');

    Route::get('operadores/{operador}/historial', [Admin\OperadorController::class, 'historial'])->name('operadores.historial');
    Route::resource('operadores', Admin\OperadorController::class)->parameters(['operadores' => 'operador']);
    Route::resource('movimientos', Admin\MovimientoController::class)->parameters(['movimientos' => 'movimiento']);

    Route::resource('documentos-mantenimiento', Admin\DocumentoMantenimientoController::class)->parameters(['documentos-mantenimiento' => 'documento']);
    Route::get('documentos-mantenimiento/{documento}/pdf', [Admin\DocumentoMantenimientoController::class, 'pdf'])->name('documentos-mantenimiento.pdf');
    Route::get('documentos-mantenimiento/{documento}/word', [Admin\DocumentoMantenimientoController::class, 'word'])->name('documentos-mantenimiento.word');

    Route::resource('documentos-capacitacion', Admin\DocumentoCapacitacionController::class)->parameters(['documentos-capacitacion' => 'documento']);
    Route::get('documentos-capacitacion/{documento}/pdf', [Admin\DocumentoCapacitacionController::class, 'pdf'])->name('documentos-capacitacion.pdf');

    Route::resource('inventario', Admin\InventarioController::class)->parameters(['inventario' => 'inventario']);
    Route::get('reportes/general', [Admin\ReporteController::class, 'general'])->name('reportes.general');
    Route::get('ajustes/tablero', Admin\AjusteTableroController::class)->name('ajustes.tablero');
    Route::resource('ajustes', Admin\AjusteController::class)->parameters(['ajustes' => 'ajuste']);
    Route::get('ajustes/{ajuste}/pdf', [Admin\AjusteController::class, 'pdf'])->name('ajustes.pdf');
    Route::resource('actividades-generales', Admin\ActividadGeneralController::class)->parameters(['actividades-generales' => 'actividad']);
    Route::resource('tecnologias', Admin\TecnologiaController::class)->parameters(['tecnologias' => 'tecnologia']);

    // Gestor de contraseñas: ver una contraseña pide confirmar la propia
    Route::prefix('gestor-contrasenas')->name('credenciales.')->controller(Admin\CredencialController::class)->group(function () {
        Route::get('confirmar', 'confirmar')->name('confirmar');
        Route::post('confirmar', 'confirmarGuardar')->middleware('throttle:10,1')->name('confirmar.guardar');
        Route::get('serie', 'serie')->name('serie');
        Route::post('importar', 'importar')->name('importar');
        Route::post('{credencial}/revelar', 'revelar')->middleware(['gestor.confirmado', 'throttle:30,1'])->name('revelar');
    });
    Route::resource('gestor-contrasenas', Admin\CredencialController::class)->names('credenciales')->parameters(['gestor-contrasenas' => 'credencial']);

    // Revision de adeudos de operadores y catalogo de ingenieros de sistemas
    Route::get('revisiones-adeudo/{revision}/pdf', [Admin\RevisionAdeudoController::class, 'pdf'])->name('revisiones-adeudo.pdf');
    Route::resource('revisiones-adeudo', Admin\RevisionAdeudoController::class)->parameters(['revisiones-adeudo' => 'revision']);
    Route::resource('ingenieros', Admin\IngenieroController::class)->except('show')->parameters(['ingenieros' => 'ingeniero']);

    Route::resource('agendamientos', Admin\AgendamientoController::class)->except('show')->parameters(['agendamientos' => 'agendamiento']);
    Route::post('agendamientos/{agendamiento}/cumplir', [Admin\AgendamientoController::class, 'cumplir'])->name('agendamientos.cumplir');
    Route::post('agendamientos/{agendamiento}/no-presentado', [Admin\AgendamientoController::class, 'noPresentado'])->name('agendamientos.no-presentado');
    Route::post('agendamientos/{agendamiento}/reagendar', [Admin\AgendamientoController::class, 'reagendar'])->name('agendamientos.reagendar');

    Route::prefix('mantenimiento')->name('mantenimiento.')->group(function () {
        Route::get('/', [Admin\MantenimientoController::class, 'index'])->name('index');
        Route::get('unidad/{unidad}', [Admin\MantenimientoController::class, 'show'])->name('detalle');
        Route::post('agendar-masivo', [Admin\MantenimientoController::class, 'agendarMasivo'])->name('agendar-masivo');
    });

    Route::get('revisiones-optocontrol/dashboard', [Admin\RevisionOptocontrolController::class, 'dashboard'])->name('revisiones-optocontrol.dashboard');
    Route::resource('revisiones-optocontrol', Admin\RevisionOptocontrolController::class)->parameters(['revisiones-optocontrol' => 'revision']);

    // Checklist de rondines nocturnos (las rutas fijas van antes del resource)
    Route::get('rondines/reporte', [Admin\ChecklistRondinController::class, 'reporte'])->name('rondines.reporte');
    Route::get('rondines/reporte/pdf', [Admin\ChecklistRondinController::class, 'pdf'])->name('rondines.pdf');
    Route::get('rondines/{rondin}/foto', [Admin\ChecklistRondinController::class, 'foto'])->name('rondines.foto');
    Route::resource('rondines', Admin\ChecklistRondinController::class)->parameters(['rondines' => 'rondin']);

    Route::prefix('qr')->name('qr.')->group(function () {
        Route::get('/', [Admin\QRController::class, 'index'])->name('index');
        Route::get('imprimir', [Admin\QRController::class, 'imprimir'])->name('imprimir');
    });

    Route::get('exportar/agendamientos', [Admin\ExportacionController::class, 'agendamientos'])->name('exportar.agendamientos');

    // Solo administradores
    Route::middleware('admin')->group(function () {
        Route::resource('usuarios-app', Admin\UsuarioController::class)->parameters(['usuarios-app' => 'usuario']);
    });

    Route::prefix('importar')->name('importar.')->group(function () {
        Route::get('/', [Admin\ImportacionController::class, 'index'])->name('index');
        Route::post('unidades', [Admin\ImportacionController::class, 'unidades'])->name('unidades');
        Route::post('operadores', [Admin\ImportacionController::class, 'operadores'])->name('operadores');
        Route::post('asignaciones', [Admin\ImportacionController::class, 'asignaciones'])->name('asignaciones');
        Route::post('tecnologias', [Admin\ImportacionController::class, 'tecnologias'])->name('tecnologias');
        Route::post('ajustes', [Admin\ImportacionController::class, 'ajustes'])->name('ajustes');
        Route::post('revisiones', [Admin\ImportacionController::class, 'revisiones'])->name('revisiones');
        Route::post('actividades', [Admin\ImportacionController::class, 'actividades'])->name('actividades');
        Route::post('inventario', [Admin\ImportacionController::class, 'inventario'])->name('inventario');
        Route::get('plantilla-tecnologias', [Admin\ImportacionController::class, 'plantillaTecnologias'])->name('plantilla.tecnologias');
    });
});
