<?php

use App\Http\Controllers\EstacionamientosController;
use App\Http\Controllers\OperadoresController;
use App\Http\Controllers\ParquimetrosController;
use App\Http\Controllers\SectoresController;
use App\Http\Controllers\UbicacionesController;
use Illuminate\Support\Facades\Route;

Route::get('/', [OperadoresController::class, 'index'])->name('home');
Route::get('/operadores', [OperadoresController::class, 'index'])->name('operadores.index');
Route::get('/operadores/datos', [OperadoresController::class, 'data'])->name('operadores.data');
Route::post('/operadores', [OperadoresController::class, 'store'])->name('operadores.store');
Route::put('/operadores/{operadores}', [OperadoresController::class, 'update'])->name('operadores.update');
Route::patch('/operadores/{operadores}/estado', [OperadoresController::class, 'updateStatus'])
    ->name('operadores.update-status');

Route::view('/maestros', 'welcome', ['title' => 'Gestión de maestros'])->name('maestros.index');

Route::get('/sectores/datos', [SectoresController::class, 'data'])->name('sectores.data');
Route::post('/sectores', [SectoresController::class, 'store'])->name('sectores.store');
Route::put('/sectores/{sectores}', [SectoresController::class, 'update'])->name('sectores.update');
Route::patch('/sectores/{sectores}/disponibilidad', [SectoresController::class, 'updateAvailability'])
    ->name('sectores.update-availability');

Route::get('/ubicaciones/datos', [UbicacionesController::class, 'data'])->name('ubicaciones.data');
Route::post('/ubicaciones', [UbicacionesController::class, 'store'])->name('ubicaciones.store');
Route::put('/ubicaciones/{ubicaciones}', [UbicacionesController::class, 'update'])->name('ubicaciones.update');
Route::patch('/ubicaciones/{ubicaciones}/disponibilidad', [UbicacionesController::class, 'updateAvailability'])
    ->name('ubicaciones.update-availability');

Route::get('/parquimetros/datos', [ParquimetrosController::class, 'data'])->name('parquimetros.data');
Route::post('/parquimetros', [ParquimetrosController::class, 'store'])->name('parquimetros.store');
Route::put('/parquimetros/{parquimetros}', [ParquimetrosController::class, 'update'])
    ->name('parquimetros.update');
Route::patch('/parquimetros/{parquimetros}/disponibilidad', [ParquimetrosController::class, 'updateAvailability'])
    ->name('parquimetros.update-availability');

Route::get('/estacionamientos/datos', [EstacionamientosController::class, 'data'])
    ->name('estacionamientos.data');
Route::post('/estacionamientos', [EstacionamientosController::class, 'store'])
    ->name('estacionamientos.store');
Route::put('/estacionamientos/{estacionamientos}', [EstacionamientosController::class, 'update'])
    ->name('estacionamientos.update');
Route::patch('/estacionamientos/{estacionamientos}/estado', [EstacionamientosController::class, 'updateStatus'])
    ->name('estacionamientos.update-status');
