<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\ClientesController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EstacionamientosController;
use App\Http\Controllers\HistorialMovimientosController;
use App\Http\Controllers\InformesRecaudacionController;
use App\Http\Controllers\MovimientosController;
use App\Http\Controllers\OperadoresController;
use App\Http\Controllers\PagosController;
use App\Http\Controllers\ParquimetrosController;
use App\Http\Controllers\SectoresController;
use App\Http\Controllers\UbicacionesController;
use App\Http\Controllers\VehiculosController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/', [OperadoresController::class, 'index'])->name('home');
    Route::get('/operadores', [OperadoresController::class, 'index'])->name('operadores.index');
    Route::get('/operadores/datos', [OperadoresController::class, 'data'])->name('operadores.data');
    Route::post('/operadores', [OperadoresController::class, 'store'])->name('operadores.store');
    Route::put('/operadores/{operadores}', [OperadoresController::class, 'update'])->name('operadores.update');
    Route::patch('/operadores/{operadores}/estado', [OperadoresController::class, 'updateStatus'])
        ->name('operadores.update-status');

    Route::view('/maestros', 'welcome', ['title' => 'Gestión de maestros'])->name('maestros.index');
    Route::view('/clientes-vehiculos', 'welcome', ['title' => 'Gestión de clientes y vehículos'])
        ->name('clientes-vehiculos.index');
    Route::view('/movimientos', 'welcome', ['title' => 'Registro de movimientos'])
        ->name('movimientos.index');
    Route::view('/pagos', 'welcome', ['title' => 'Registro de pagos'])->name('pagos.index');
    Route::view('/dashboard', 'welcome', ['title' => 'Dashboard diario'])->name('dashboard.index');
    Route::get('/dashboard/datos', [DashboardController::class, 'data'])->name('dashboard.data');
    Route::view('/historial-movimientos', 'welcome', ['title' => 'Historial de movimientos'])
        ->name('historial-movimientos.index');
    Route::view('/informes-recaudacion', 'welcome', ['title' => 'Informes de recaudación'])
        ->name('informes-recaudacion.index');
    Route::get('/informes-recaudacion/datos', [InformesRecaudacionController::class, 'data'])
        ->name('informes-recaudacion.data');
    Route::get('/informes-recaudacion/opciones', [InformesRecaudacionController::class, 'options'])
        ->name('informes-recaudacion.options');

    Route::get('/clientes/datos', [ClientesController::class, 'data'])->name('clientes.data');
    Route::post('/clientes', [ClientesController::class, 'store'])->name('clientes.store');
    Route::put('/clientes/{clientes}', [ClientesController::class, 'update'])->name('clientes.update');
    Route::patch('/clientes/{clientes}/estado', [ClientesController::class, 'updateStatus'])
        ->name('clientes.update-status');

    Route::get('/vehiculos/datos', [VehiculosController::class, 'data'])->name('vehiculos.data');
    Route::post('/vehiculos', [VehiculosController::class, 'store'])->name('vehiculos.store');
    Route::put('/vehiculos/{vehiculos}', [VehiculosController::class, 'update'])->name('vehiculos.update');
    Route::patch('/vehiculos/{vehiculos}/estado', [VehiculosController::class, 'updateStatus'])
        ->name('vehiculos.update-status');

    Route::get('/movimientos/datos', [MovimientosController::class, 'data'])->name('movimientos.data');
    Route::get('/movimientos/opciones', [MovimientosController::class, 'options'])->name('movimientos.options');
    Route::post('/movimientos', [MovimientosController::class, 'store'])->name('movimientos.store');
    Route::patch('/movimientos/{movimientos}/cerrar', [MovimientosController::class, 'close'])
        ->name('movimientos.close');
    Route::get('/historial-movimientos/datos', [HistorialMovimientosController::class, 'data'])
        ->name('historial-movimientos.data');
    Route::get('/historial-movimientos/opciones', [HistorialMovimientosController::class, 'options'])
        ->name('historial-movimientos.options');

    Route::get('/pagos/datos', [PagosController::class, 'data'])->name('pagos.data');
    Route::post('/pagos', [PagosController::class, 'store'])->name('pagos.store');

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
});
