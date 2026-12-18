<?php

use App\Http\Controllers\DocumentoController;
use App\Http\Controllers\SesionController;
use App\Http\Controllers\VersionController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'inicio')->name('inicio');

Route::middleware('guest')->group(function () {
    Route::get('/login', [SesionController::class, 'create'])->name('login');
    Route::post('/login', [SesionController::class, 'store'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [SesionController::class, 'destroy'])->name('logout');

    Route::controller(DocumentoController::class)->prefix('/documentos')->name('documentos.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/nuevo', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{documento}', 'show')->name('show');
        Route::patch('/{documento}/retirar', 'retirar')->name('retirar');
    });

    Route::post('/documentos/{documento}/versiones', [VersionController::class, 'store'])->name('versiones.store');

    Route::controller(VersionController::class)->prefix('/versiones/{version}')->name('versiones.')->group(function () {
        Route::put('/', 'update')->name('update');
        Route::patch('/enviar', 'enviar')->name('enviar');
        Route::patch('/aprobar', 'aprobar')->name('aprobar');
        Route::patch('/devolver', 'devolver')->name('devolver');
        Route::get('/archivo', 'descargar')->name('archivo');
    });
});
