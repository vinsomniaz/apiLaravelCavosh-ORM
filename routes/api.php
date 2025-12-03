<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ClienteController;

Route::prefix('v1')->group(function () {
    Route::post('cliente/login',           [ClienteController::class, 'login']);
    Route::post('cliente',                 [ClienteController::class, 'store']);
    Route::post('cliente/codigo',          [ClienteController::class, 'generarCodigo']);
    Route::post('cliente/codigo/validar',  [ClienteController::class, 'validarCodigo']);
});
