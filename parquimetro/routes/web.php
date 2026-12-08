<?php

use App\Http\Controllers\OperadoresController;
use Illuminate\Support\Facades\Route;

Route::get('/', [OperadoresController::class, 'index'])->name('home');
Route::get('/operadores', [OperadoresController::class, 'index'])->name('operadores.index');
Route::get('/operadores/datos', [OperadoresController::class, 'data'])->name('operadores.data');
Route::post('/operadores', [OperadoresController::class, 'store'])->name('operadores.store');
Route::put('/operadores/{operadores}', [OperadoresController::class, 'update'])->name('operadores.update');
Route::patch('/operadores/{operadores}/estado', [OperadoresController::class, 'updateStatus'])
    ->name('operadores.update-status');
